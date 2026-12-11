<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Console\GeneratorCommand;
use Illuminate\Console\MigrationGeneratorCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\Console\Output\BufferedOutput;
use Throwable;

/**
 * Terminal del superadministrador para hosting sin SSH: se escribe un comando de Artisan (no de shell) y se ve la salida.
 * Bloquea los que borran la base, cambian la llave de cifrado, muestran secretos, escriben código o no terminan.
 * Pide la contraseña reciente, corre uno a la vez y cada ejecución se audita.
 */
class TerminalController extends Controller
{
    /** Salida máxima que se muestra (los últimos caracteres). */
    private const MAX_OUTPUT = 20000;

    /** Comandos prohibidos (admite comodines). */
    public const BLOCKED = [
        // Borran o reescriben la base entera.
        'migrate:fresh', 'migrate:refresh', 'migrate:reset', 'migrate:rollback', 'db:wipe', 'schema:dump',
        // Cambian la llave de cifrado (inutiliza el Secret de PayPal y las sesiones), reescriben el .env o muestran secretos.
        'key:generate', 'env:encrypt', 'env:decrypt', 'config:show',
        // Interactivos o que no terminan nunca por HTTP.
        'tinker', 'db', 'serve', 'queue:listen', 'schedule:work', 'pail', 'test',
        // Escriben código o instalan paquetes en el servidor.
        'make:*', 'install:*', '*:publish', 'sail:*', 'release:*',
    ];

    /** Atajos del desplegable: solo rellenan el campo; se ejecuta lo que quede escrito. Textos traducidos en index(). */
    public const PRESETS = [
        'Database' => [
            'migrate --force' => 'Applies pending migrations (creates or changes tables).',
            'migrate:status' => 'Shows which migrations are applied and which are missing.',
            'db:seed --force' => 'Creates or updates the plans and initial settings. Does not create customers.',
        ],
        'Cache' => [
            'optimize' => 'Caches configuration, routes, views and events. Use it after changing the .env file or uploading code.',
            'optimize:clear' => 'Clears all Laravel caches (configuration, routes, views and data).',
            'cache:clear' => 'Clears only the data cache (includes the Google Wallet token).',
            'config:clear' => 'Clears the configuration cache.',
            'route:clear' => 'Clears the route cache.',
            'view:clear' => 'Clears the compiled views.',
        ],
        'Files' => [
            'storage:link' => 'Creates public/storage to serve logos and card images.',
        ],
        'Queues' => [
            'queue:work --queue=wallet,default,messages,webhooks --stop-when-empty --tries=1 --max-time=50' => 'Processes pending jobs now: Wallet passes, messages and webhooks (max. 50 s).',
            'queue:retry all' => 'Re-queues all failed jobs.',
            'queue:restart' => 'Asks the workers to restart to pick up the new code.',
        ],
        'Tasks' => [
            'schedule:run' => 'Runs the scheduled tasks due this minute now.',
            'schedule:list' => 'Lists the scheduled tasks and when they run.',
            'subscriptions:check' => 'Checks trial and plan expirations.',
            'paypal:reconcile' => 'Confirms with PayPal the payments that were left pending.',
        ],
        'Wallet' => [
            'wallet:status' => 'Checks the Apple Wallet and Google Wallet requirements.',
            'wallet:retry' => 'Retries pending pass syncs.',
        ],
        'Site' => [
            'sitemap:generate' => 'Regenerates sitemap.xml, llms.txt and llms-full.txt.',
            'down' => 'Puts the site in maintenance mode (the output includes the link to keep accessing it).',
            'up' => 'Takes the site out of maintenance mode.',
        ],
        'Diagnostics' => [
            'about' => 'PHP and Laravel versions, environment, cache and drivers in use.',
            'route:list --except-vendor' => 'Lists the application routes.',
            'list' => 'All available commands.',
        ],
    ];

    public function index()
    {
        $presets = collect(self::PRESETS)->mapWithKeys(fn ($commands, $group) => [__($group) => array_map(fn ($d) => __($d), $commands)]);

        return view('admin.terminal', ['presets' => $presets->all()]);
    }

    public function run(Request $request)
    {
        $raw = $request->validate(['command' => ['required', 'string', 'max:500']])['command'];

        try {
            [$name, $parameters] = self::parse($raw);
        } catch (InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'output' => $e->getMessage()], 422);
        }
        $line = self::line($name, $parameters);

        // Uno a la vez: dos migraciones simultáneas desde dos pestañas no deben cruzarse.
        $lock = Cache::lock('admin-terminal', 150);
        if (! $lock->get()) {
            return response()->json(['ok' => false, 'output' => __('A command is already running. Wait for it to finish.')], 409);
        }
        if (! app()->runningInConsole()) { // en consola (pruebas) no se limita el proceso entero
            @set_time_limit(150);
        }
        $output = new BufferedOutput;
        $started = microtime(true);
        try {
            // Sin preguntas: por HTTP no hay teclado (migrate sin --force se cancela solo en producción).
            $exit = Artisan::call($name, $parameters + ['--no-interaction' => true], $output);
        } catch (Throwable $e) {
            report($e);
            $exit = 1;
            $output->writeln(get_class($e).': '.$e->getMessage());
        } finally {
            $lock->release();
        }
        $text = trim($output->fetch());
        audit('platform.command_run', null, ['command' => $line, 'exit' => $exit]);

        return response()->json([
            'ok' => $exit === 0,
            'line' => $line,
            'exit' => $exit,
            'seconds' => round(microtime(true) - $started, 1),
            'output' => $text === '' ? __('Command ran with no output.') : (mb_strlen($text) > self::MAX_OUTPUT ? '…'.mb_substr($text, -self::MAX_OUTPUT) : $text),
        ], $exit === 0 ? 200 : 422);
    }

    /**
     * «php artisan queue:retry all --queue=wallet» → ['queue:retry', ['id' => ['all'], '--queue' => 'wallet']].
     * Las opciones van como arreglo (no como texto) para que las barras de un namespace (--class="A\B") lleguen intactas.
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    public static function parse(string $raw): array
    {
        preg_match_all('/"([^"]*)"|\'([^\']*)\'|(\S+)/', trim($raw), $matches, PREG_SET_ORDER);
        $tokens = array_values(array_filter(array_map(
            fn ($m) => isset($m[3]) && $m[3] !== '' ? str_replace(['"', "'"], '', $m[3]) : ($m[1] !== '' ? $m[1] : ($m[2] ?? '')),
            $matches,
        ), fn ($t) => $t !== ''));

        // El prefijo «php artisan» es opcional.
        if (in_array(strtolower($tokens[0] ?? ''), ['php', 'php.exe'], true)) {
            array_shift($tokens);
        }
        if (strtolower($tokens[0] ?? '') === 'artisan') {
            array_shift($tokens);
        }
        $name = (string) array_shift($tokens);
        if ($name === '') {
            throw new InvalidArgumentException(__('Type an Artisan command, for example: php artisan migrate:status'));
        }
        $command = Artisan::all()[$name] ?? null;
        if ($command === null) {
            throw new InvalidArgumentException(__('The command “:name” does not exist. Type “list” to see the available ones.', ['name' => $name]));
        }
        // Se revisan el nombre escrito y el real (un alias no salta el bloqueo).
        if (Str::is(self::BLOCKED, $name) || Str::is(self::BLOCKED, (string) $command->getName())
            || $command instanceof GeneratorCommand || $command instanceof MigrationGeneratorCommand) {
            throw new InvalidArgumentException(__('The command “:name” is blocked in the panel terminal. Use SSH if you really need it.', ['name' => $name]));
        }

        $parameters = [];
        $positional = [];
        foreach ($tokens as $token) {
            if (str_starts_with($token, '--')) {
                [$option, $value] = array_pad(explode('=', substr($token, 2), 2), 2, true);
                $parameters['--'.$option] = $value;
            } elseif (str_starts_with($token, '-') && strlen($token) > 1) {
                $parameters[$token] = true;
            } else {
                $positional[] = $token;
            }
        }

        // Los argumentos se nombran según la definición del comando; uno de lista (id*) se lleva los restantes.
        $arguments = array_values(array_filter($command->getDefinition()->getArguments(), fn ($a) => $a->getName() !== 'command'));
        foreach ($arguments as $argument) {
            if ($positional === []) {
                break;
            }
            $parameters[$argument->getName()] = $argument->isArray() ? array_splice($positional, 0) : array_shift($positional);
        }
        if ($positional !== []) {
            throw new InvalidArgumentException(__('The command “:name” does not accept that many arguments.', ['name' => $name]));
        }

        // Por HTTP nada puede quedarse corriendo: el worker termina al vaciar la cola o a los 50 s.
        if ($command->getName() === 'queue:work') {
            $parameters['--stop-when-empty'] = true;
            $parameters['--max-time'] = min(50, max(1, (int) ($parameters['--max-time'] ?? 50)));
        }
        // Mantenimiento sin secreto dejaría fuera también al superadmin: se genera uno y la salida trae el enlace.
        if ($command->getName() === 'down' && ! isset($parameters['--secret'])) {
            $parameters['--with-secret'] = true;
        }

        return [(string) $command->getName(), $parameters];
    }

    /** Cómo se ejecutó realmente: php artisan queue:retry all --force */
    public static function line(string $name, array $parameters): string
    {
        $parts = collect($parameters)->map(fn ($value, $key) => match (true) {
            ! str_starts_with($key, '-') => implode(' ', (array) $value),
            $value === true => $key,
            default => $key.'='.(preg_match('/[\s"\'\\\\]/', (string) $value) ? '"'.$value.'"' : $value),
        });

        return trim("php artisan {$name} ".$parts->join(' '));
    }
}
