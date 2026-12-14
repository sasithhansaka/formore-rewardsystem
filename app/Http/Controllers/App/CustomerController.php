<?php

namespace App\Http\Controllers\App;

use App\Billing\PlanLimits;
use App\Crm\CustomerImport;
use App\Crm\CustomerService;
use App\Http\Controllers\Controller;
use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use App\Models\Purchase;
use App\Models\RewardRedemption;
use App\Support\Qr;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class CustomerController extends Controller
{
    public function importForm()
    {
        return view('app.customers.import', [
            'programs' => LoyaltyProgram::where('status', 'active')->orderBy('name')->pluck('name', 'id'),
            'result' => session('import'),
        ]);
    }

    /** Clientes desde un CSV o Excel: sin duplicar teléfono ni correo y, si se elige un programa, con su tarjeta. */
    public function import(Request $request, CustomerImport $import)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt,xlsx'],
            'loyalty_program_id' => ['nullable', 'integer'],
            'consent' => ['boolean'],
        ], [], ['file' => __('file')]);
        $program = isset($data['loyalty_program_id']) ? LoyaltyProgram::where('status', 'active')->findOrFail($data['loyalty_program_id']) : null;
        $file = $request->file('file');

        try {
            $result = $import->run(tenant(), $file->getRealPath(), strtolower($file->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv',
                $program, $request->boolean('consent'), Str::limit($file->getClientOriginalName(), 57, ''), $request->user()->id);
        } catch (\OpenSpout\Common\Exception\OpenSpoutException) {
            return back()->with('error', __('The file couldn’t be read. Save it as CSV or Excel (.xlsx) and try again.'));
        }

        return redirect()->route('app.customers.import')->with('import', $result);
    }

    public function index(Request $request)
    {
        // Las tarjetas alimentan el botón «QR» de cada fila (el código que se escanea en caja).
        $customers = $this->filtered($request)->with('cards.program')->paginate(25)->withQueryString();

        return view('app.customers.index', [
            'customers' => $customers,
            'programs' => LoyaltyProgram::orderBy('name')->pluck('name', 'id'),
            'segments' => config('loyalty.rfm_segments'),
            'tags' => Customer::whereNotNull('tags')->pluck('tags')->flatten()->unique()->sort()->values(),
        ]);
    }

    /** QR de la tarjeta (lleva el serial, igual que el pase de Wallet). Solo tarjetas de la empresa activa. */
    public function cardQr(LoyaltyCard $card)
    {
        return response(Qr::svg($card->serial, 280), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, max-age=3600']);
    }

    public function export(Request $request, PlanLimits $limits)
    {
        $limits->assertFeature(tenant(), 'export');
        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';
        $headers = array_map(fn ($h) => __($h), ['ID', 'Name', 'Phone', 'Email', 'Birthday', 'Signed up', 'Source', 'RFM segment', 'Purchases', 'Total spent', 'Last purchase', 'Email promos', 'WhatsApp promos', 'Tags']);
        [$yes, $no] = [__('yes'), __('no')];
        $row = fn (Customer $c) => [
            $c->id, $c->name, $c->phone, $c->email, $c->birthday?->toDateString(), $c->created_at->timezone(tenant()->timezone)->toDateTimeString(),
            $c->source, __(config('loyalty.rfm_segments.'.$c->rfm_segment)), (int) $c->purchases_count, ((int) $c->purchases_sum_amount) / 100,
            $c->purchases_max_purchased_at, $c->marketing_email ? $yes : $no, $c->marketing_whatsapp ? $yes : $no, implode(', ', $c->tags ?? []),
        ];
        $query = $this->filtered($request);
        $filename = 'clientes-'.now()->format('Ymd-His').'.'.$format;
        audit('customers.exported', null, ['format' => $format, 'filters' => $request->except('format')]);

        return response()->streamDownload(function () use ($format, $headers, $row, $query) {
            if ($format === 'xlsx') {
                $writer = new XlsxWriter;
                $writer->openToFile('php://output');
                // El texto va siempre como texto: OpenSpout escribiría como fórmula un nombre que empieza con =.
                $cells = fn (array $values) => new Row(array_map(fn ($v) => is_string($v) ? new StringCell($v, null) : Cell::fromValue($v), $values));
                $writer->addRow($cells($headers));
                $query->chunk(500, fn ($chunk) => $chunk->each(fn ($c) => $writer->addRow($cells($row($c)))));
                $writer->close();

                return;
            }
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel abra el CSV en UTF-8
            fputcsv($out, $headers);
            $query->chunk(500, fn ($chunk) => $chunk->each(fn ($c) => fputcsv($out, array_map(fn ($v) => $this->csvSafe($v), $row($c)))));
            fclose($out);
        }, $filename, ['Content-Type' => $format === 'xlsx' ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8']);
    }

    public function show(Customer $customer)
    {
        $customer->load(['cards.program.tiers', 'cards.tier', 'consents' => fn ($q) => $q->latest('id'), 'notes.user', 'branch']);
        $stats = Purchase::where('customer_id', $customer->id)->where('status', 'completed')
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(amount),0) as total, MIN(purchased_at) as first_at, MAX(purchased_at) as last_at')->first();
        $months = $stats->first_at ? max(1, now()->diffInMonths($stats->first_at, true)) : null;
        $cardIds = $customer->cards->pluck('id');

        $timeline = collect()
            ->merge(LoyaltyTransaction::with(['card.program', 'user:id,name', 'branch:id,name'])->whereIn('loyalty_card_id', $cardIds)->latest('id')->limit(50)->get()
                ->map(fn ($t) => ['at' => $t->created_at, 'icon' => 'ledger', 'title' => $t->description ?? $t->typeLabel(), 'detail' => $t->card->program->name.' · '.($t->amount > 0 ? '+' : '').$t->card->engine()->formatUnits((int) $t->amount).' · '.($t->user?->name ?? __('System')).($t->branch ? ' · '.$t->branch->name : '')]))
            ->merge(RewardRedemption::with('reward')->whereIn('loyalty_card_id', $cardIds)->latest('id')->limit(20)->get()
                ->map(fn ($r) => ['at' => $r->created_at, 'icon' => 'gift', 'title' => __('Redemption: :reward', ['reward' => $r->reward->name]),
                    'detail' => $r->status === 'reversed' ? __('Code :code · reversed', ['code' => $r->code]) : __('Code :code', ['code' => $r->code])]))
            ->merge($customer->consents->map(fn ($c) => ['at' => $c->created_at, 'icon' => 'shield',
                'title' => $c->granted ? __('Accepted: :type', ['type' => __(CustomerConsent::TYPES[$c->type])]) : __('Withdrew: :type', ['type' => __(CustomerConsent::TYPES[$c->type])]),
                'detail' => __('Source: :source', ['source' => $c->source])]))
            ->sortByDesc('at')->take(60)->values();

        return view('app.customers.show', [
            'customer' => $customer,
            'stats' => [
                'purchases' => (int) $stats->n,
                'total' => (int) $stats->total,
                'avg_ticket' => $stats->n ? (int) round($stats->total / $stats->n) : 0,
                'last_at' => $stats->last_at ? Carbon::parse($stats->last_at) : null,
                'frequency' => $months ? round($stats->n / $months, 1) : null,
            ],
            'timeline' => $timeline,
        ]);
    }

    public function update(Request $request, Customer $customer)
    {
        if ($error = self::saveProfile($request, $customer)) {
            return back()->withErrors(['phone' => $error])->withInput();
        }

        return back()->with('success', __('Customer updated.'));
    }

    /** Valida y guarda la ficha (panel y app móvil). @return string|null error del teléfono repetido */
    public static function saveProfile(Request $request, Customer $customer): ?string
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('customers')->where('tenant_id', tenant()->id)->ignore($customer->id)],
            'birthday' => ['nullable', 'date', 'before:today'],
            'tags' => ['nullable', 'string', 'max:300'],
        ]);
        $phone = Customer::normalizePhone($data['phone'] ?? null, tenant()->country);
        if ($phone && Customer::where('phone', $phone)->whereKeyNot($customer->id)->exists()) {
            return __('Another customer already uses that phone number.');
        }
        $customer->update([
            'name' => $data['name'], 'phone' => $phone, 'email' => $data['email'] ? Str::lower($data['email']) : null, 'birthday' => $data['birthday'] ?? null,
            'tags' => collect(explode(',', (string) ($data['tags'] ?? '')))->map(fn ($t) => Str::limit(trim($t), 30, ''))->filter()->unique()->values()->all() ?: null,
        ]);
        audit('customer.updated', $customer, ['changes' => array_keys($customer->getChanges())]);

        return null;
    }

    /** Nivel asignado a mano con el mismo servicio que la API (queda auditado). Si el programa sube por gasto, una compra posterior puede recalcularlo. */
    public function setTier(Request $request, LoyaltyCard $card, LoyaltyService $loyalty)
    {
        $tiers = $card->program->tiers;
        $tierId = $request->validate(['tier_id' => ['nullable', 'integer', Rule::in($tiers->pluck('id'))]], ['tier_id.in' => __("That tier does not belong to the card's program.")])['tier_id'] ?? null;
        $card = $loyalty->setTier($card, $tiers->firstWhere('id', $tierId));

        return back()->with('success', $card->tier ? __('Tier changed to :tier.', ['tier' => $card->tier->name]) : __('The card no longer has a tier.'));
    }

    /** Membresía: completa los usos del periodo hasta los incluidos en su nivel, sin cambiar la vigencia. */
    public function restoreUses(Request $request, LoyaltyCard $card, LoyaltyService $loyalty)
    {
        $result = $loyalty->restoreUses($card, new OperationContext('restore:'.Str::uuid(), 'staff', null, $request->user()->id));
        audit('card.uses_restored', $result->card, ['units' => $result->transaction->amount]);

        return back()->with('success', __('Uses restored. Available: :balance.', ['balance' => $result->card->engine()->formatUnits((int) $result->card->balance)]));
    }

    public function storeNote(Request $request, Customer $customer)
    {
        $note = $customer->notes()->make($request->validate(['body' => ['required', 'string', 'max:2000']]));
        $note->user_id = $request->user()->id;
        $note->save();

        return back()->with('success', __('Note added.'));
    }

    public function exportData(Customer $customer, CustomerService $service)
    {
        audit('customer.data_exported', $customer);

        return response()->json($service->exportData($customer), 200, [
            'Content-Disposition' => 'attachment; filename="datos-cliente-'.$customer->id.'.json"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function anonymize(Customer $customer, CustomerService $service)
    {
        $service->anonymize($customer);

        return redirect()->route('app.customers.index')->with('success', __('Personal data deleted. The accounting history is kept without identifiable data.'));
    }

    public static function filtered(Request $request): Builder
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'], 'segment' => ['nullable', 'string'], 'tag' => ['nullable', 'string', 'max:30'],
            'program_id' => ['nullable', 'integer'], 'consent' => ['nullable', Rule::in(['email', 'whatsapp'])],
            'sort' => ['nullable', Rule::in(['recent', 'name', 'spent', 'last_purchase'])],
        ]);

        return Customer::query()->whereNull('anonymized_at')
            ->withCount(['purchases' => fn ($q) => $q->where('status', 'completed')])
            ->withSum(['purchases' => fn ($q) => $q->where('status', 'completed')], 'amount')
            ->withMax(['purchases' => fn ($q) => $q->where('status', 'completed')], 'purchased_at')
            ->when($f['q'] ?? null, function ($q, $term) {
                $phone = Customer::normalizePhone($term, tenant()->country);
                $q->where(fn ($w) => $w->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%')
                    ->when(preg_match('/\d{4,}/', $term), fn ($w) => $w->orWhere('phone', 'like', '%'.substr((string) $phone, -8).'%')));
            })
            ->when($f['segment'] ?? null, fn ($q, $s) => $q->where('rfm_segment', $s))
            ->when($f['tag'] ?? null, fn ($q, $t) => $q->whereJsonContains('tags', $t))
            ->when($f['program_id'] ?? null, fn ($q, $id) => $q->whereHas('cards', fn ($c) => $c->where('loyalty_program_id', $id)))
            ->when(($f['consent'] ?? null) === 'email', fn ($q) => $q->where('marketing_email', true))
            ->when(($f['consent'] ?? null) === 'whatsapp', fn ($q) => $q->where('marketing_whatsapp', true))
            ->tap(fn ($q) => match ($f['sort'] ?? 'recent') {
                'name' => $q->orderBy('name'),
                'spent' => $q->orderByDesc('purchases_sum_amount'),
                'last_purchase' => $q->orderByDesc('purchases_max_purchased_at'),
                default => $q->latest('id'),
            });
    }

    /** Evita inyección de fórmulas al abrir el CSV en Excel. */
    private function csvSafe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
