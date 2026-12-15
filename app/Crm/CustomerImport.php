<?php

namespace App\Crm;

use App\Loyalty\LoyaltyException;
use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use Illuminate\Support\Str;
use OpenSpout\Reader\CSV\Options;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

/**
 * Importa clientes desde un CSV o Excel (la primera fila son los encabezados, en inglés o español).
 * Nunca duplica: si el teléfono o el correo ya existe, el cliente se deja como está. Con un programa elegido,
 * a cada uno se le da su tarjeta y, si es nueva, el saldo de la columna «saldo».
 */
class CustomerImport
{
    public const MAX_ROWS = 5000;

    /** Columna => encabezados aceptados (en minúsculas, sin tildes, con _ en lugar de espacios). */
    public const COLUMNS = [
        'name' => ['name', 'full_name', 'customer', 'nombre', 'nombre_completo', 'cliente'],
        'phone' => ['phone', 'mobile', 'whatsapp', 'tel', 'telefono', 'celular', 'movil'],
        'email' => ['email', 'e-mail', 'mail', 'correo', 'correo_electronico'],
        'birthday' => ['birthday', 'birthdate', 'date_of_birth', 'cumpleanos', 'fecha_de_nacimiento', 'fecha_nacimiento', 'nacimiento'],
        'tags' => ['tags', 'tag', 'etiquetas', 'etiqueta'],
        'balance' => ['balance', 'stamps', 'points', 'saldo', 'sellos', 'puntos'],
    ];

    /** Tipos de tarjeta que aceptan saldo inicial; los de dinero se escriben en moneda (12.50). */
    public const BALANCE_TYPES = ['stamps' => false, 'points' => false, 'visits' => false, 'cashback' => true, 'gift_card' => true];

    public function __construct(private CustomerService $customers, private LoyaltyService $loyalty) {}

    /**
     * @return array{created: int, existing: int, cards: int, notes: list<string>, stopped: ?string}
     */
    public function run(Tenant $tenant, string $path, string $extension, ?LoyaltyProgram $program, bool $consent, string $filename, ?int $userId = null): array
    {
        @set_time_limit(300); // ponytail: síncrono hasta MAX_ROWS; pasar a la cola si se suben listas más grandes
        $stats = ['created' => 0, 'existing' => 0, 'cards' => 0, 'notes' => [], 'stopped' => null];
        $map = null;
        $line = 0;

        foreach ($this->rows($path, $extension) as $cells) {
            $line++;
            $cells = array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : trim((string) $v), $cells);
            if ($map === null) {
                $map = $this->headers($cells);
                if (! isset($map['name']) || (! isset($map['phone']) && ! isset($map['email']))) {
                    $stats['stopped'] = __('The first row must have the column names: at least name and phone or email.');

                    return $stats;
                }

                continue;
            }
            if (implode('', $cells) === '') {
                continue;
            }
            if ($line - 1 > self::MAX_ROWS) {
                $stats['stopped'] = __('Only the first :max customers were imported. Split the file to import the rest.', ['max' => number_format(self::MAX_ROWS)]);
                break;
            }

            $row = array_map(fn ($i) => $cells[$i] ?? '', $map);
            try {
                $this->import($tenant, $row, $line, $program, $consent, $filename, $userId, $stats);
            } catch (LoyaltyException $e) {
                if ($e->errorCode === 'plan_limit') {
                    $stats['stopped'] = __('Row :row: :error', ['row' => $line, 'error' => $e->getMessage()]);
                    break;
                }
                $stats['notes'][] = __('Row :row: :error', ['row' => $line, 'error' => $e->getMessage()]);
            }
        }

        audit('customers.imported', null, ['file' => $filename, 'created' => $stats['created'], 'existing' => $stats['existing'], 'cards' => $stats['cards'], 'program_id' => $program?->id]);

        return $stats;
    }

    private function import(Tenant $tenant, array $row, int $line, ?LoyaltyProgram $program, bool $consent, string $filename, ?int $userId, array &$stats): void
    {
        $note = function (string $text) use (&$stats, $line) {
            $stats['notes'][] = __('Row :row: :error', ['row' => $line, 'error' => $text]);
        };
        $name = Str::limit($row['name'] ?? '', 120, '');
        $email = Str::lower($row['email'] ?? '');
        $phone = $row['phone'] ?? '';
        if (mb_strlen($name) < 2) {
            $note(__('the name is missing.'));

            return;
        }
        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $note(__('the email :email isn’t valid.', ['email' => $email]));
            $email = '';
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if ($phone !== '' && (strlen($digits) < 7 || strlen($digits) > 15)) {
            $note(__('the phone :phone isn’t valid.', ['phone' => $phone]));
            $phone = '';
        }
        if ($phone === '' && $email === '') {
            $note(__('it needs a phone or an email, so it was skipped.'));

            return;
        }
        $birthday = $this->date($row['birthday'] ?? '');
        if (($row['birthday'] ?? '') !== '' && ! $birthday) {
            $note(__('the birthday :date wasn’t understood (use 31/12/1990); imported without it.', ['date' => $row['birthday']]));
        }
        $tags = array_values(array_filter(array_map('trim', preg_split('/[,;|]/', $row['tags'] ?? '')))) ?: null;

        [$customer, $created] = $this->customers->findOrCreate($tenant, ['name' => $name, 'phone' => $phone ?: null, 'email' => $email ?: null, 'birthday' => $birthday, 'tags' => $tags], 'import', $filename);
        $created ? $stats['created']++ : $stats['existing']++;
        if ($created && $consent) {
            $customer->email && $this->customers->recordConsent($customer, 'marketing_email', true, 'import');
            $customer->phone && $this->customers->recordConsent($customer, 'marketing_whatsapp', true, 'import');
        }

        if (! $program || LoyaltyCard::where('loyalty_program_id', $program->id)->where('customer_id', $customer->id)->exists()) {
            return;
        }
        $this->loyalty->issueCard($program, $customer, new OperationContext("import:{$program->id}:{$customer->id}", 'staff', null, $userId), $this->balance($program, $row['balance'] ?? '', $note));
        $stats['cards']++;
    }

    /** Saldo inicial en unidades del programa (centavos en los de dinero). Vacío o no válido = 0. */
    private function balance(LoyaltyProgram $program, string $value, \Closure $note): int
    {
        $type = $program->engine()->key();
        if ($value === '' || ! array_key_exists($type, self::BALANCE_TYPES)) {
            return 0;
        }
        $number = (float) str_replace([',', ' '], ['.', ''], preg_replace('/[^\d.,\s-]/', '', $value));
        $units = (int) round(self::BALANCE_TYPES[$type] ? $number * 100 : $number);
        $max = $type === 'gift_card' ? (int) $program->cfg('max_balance') : 1000000;
        if ($units < 0 || $units > $max) {
            $note(__('the balance :value is out of range; the card was given without it.', ['value' => $value]));

            return 0;
        }

        return $units;
    }

    private function date(string $value): ?string
    {
        if (ctype_digit($value) && $value > 0 && $value < 60000) { // Excel sin formato de fecha: número de serie (días desde 1899-12-30)
            return (new \DateTimeImmutable('1899-12-30'))->modify("+{$value} days")->format('Y-m-d');
        }
        foreach ($value === '' ? [] : ['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'd/m/y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            $errors = \DateTimeImmutable::getLastErrors(); // 31/02 «se desborda» a marzo: eso cuenta como no válida
            if ($date && ! $errors && $date < now() && (int) $date->format('Y') > 1900) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    /** @return array<string, int> columna => posición */
    private function headers(array $cells): array
    {
        $map = [];
        foreach ($cells as $i => $cell) {
            $key = str_replace(' ', '_', Str::lower(Str::ascii(trim($cell, " \t\n\r\0\x0B\u{FEFF}"))));
            foreach (self::COLUMNS as $column => $names) {
                if (! isset($map[$column]) && in_array($key, $names, true)) {
                    $map[$column] = $i;
                }
            }
        }

        return $map;
    }

    /** Filas del archivo. En CSV se detecta el separador (coma, punto y coma o tabulador: Excel en español usa ;). */
    private function rows(string $path, string $extension): \Generator
    {
        if ($extension === 'xlsx') {
            $reader = new XlsxReader;
        } else {
            $options = new Options;
            $first = (string) fgets($handle = fopen($path, 'r'));
            fclose($handle);
            $options->FIELD_DELIMITER = collect([',', ';', "\t"])->sortByDesc(fn ($d) => substr_count($first, $d))->first();
            $reader = new CsvReader($options);
        }
        $reader->open($path);
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    yield $row->toArray();
                }
                break; // solo la primera hoja
            }
        } finally {
            $reader->close();
        }
    }
}
