<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\WalletPass;
use App\Models\WalletSyncJob;
use App\Wallet\AppleWallet;
use App\Wallet\GoogleWallet;
use App\Wallet\WalletSettings;
use App\Wallet\WalletSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Operación técnica: sincronización Wallet, colas, trabajos fallidos y auditoría global. */
class OperationsController extends Controller
{
    public function wallet(Request $request, AppleWallet $apple, GoogleWallet $google)
    {
        return view('admin.wallet', [
            'appleMissing' => $apple->missingRequirements(),
            'googleMissing' => $google->missingRequirements(),
            'googleMode' => config('wallet.google.issuer_mode'),
            // Lo guardado desde el panel (los archivos solo se muestran como «cargado»; nunca se descargan).
            'stored' => WalletSettings::stored(),
            'apple' => config('wallet.apple'),
            'google' => config('wallet.google'),
            'passStats' => WalletPass::selectRaw('platform, status, COUNT(*) as n')->groupBy('platform', 'status')->get()->groupBy('platform'),
            'health' => \App\Wallet\WalletHealth::checks(),
            'deviceLog' => \App\Wallet\WalletHealth::deviceLog(),
            'jobs' => WalletSyncJob::with('pass.card:id,serial,tenant_id', 'tenant:id,name')
                ->when($request->query('status', 'failed'), fn ($q, $s) => $q->where('status', $s))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    /**
     * Credenciales de Apple Wallet y Google Wallet desde el panel (sin editar el .env). Los archivos se validan antes de
     * guardarse; el certificado de Apple se prueba al terminar (la tarjeta de estado muestra si quedó listo).
     */
    public function saveWallet(Request $request)
    {
        $data = $request->validate([
            'apple_pass_type_id' => ['nullable', 'string', 'max:150', 'regex:/^pass\.[A-Za-z0-9.\-]+$/'],
            'apple_team_id' => ['nullable', 'string', 'size:10', 'alpha_num'],
            'apple_certificate' => ['nullable', 'file', 'max:100', 'extensions:p12,pem'],
            'apple_certificate_password' => ['nullable', 'string', 'max:200'],
            'apple_key' => ['nullable', 'file', 'max:100', 'extensions:pem,key'],
            'apple_wwdr' => ['nullable', 'file', 'max:100', 'extensions:pem,cer,crt'],
            'google_issuer_id' => ['nullable', 'digits_between:10,25'],
            'google_issuer_mode' => ['nullable', 'in:demo,live'],
            'google_service_account' => ['nullable', 'file', 'max:100', 'extensions:json'],
        ], [
            'apple_pass_type_id.regex' => __('The Pass Type ID starts with “pass.”, for example pass.com.yourcompany.loyalty.'),
        ]);
        // La cuenta de servicio debe ser el JSON que da Google (con client_email y private_key).
        if ($json = $request->file('google_service_account')) {
            $sa = json_decode((string) file_get_contents($json->getRealPath()), true);
            if (empty($sa['client_email']) || empty($sa['private_key'])) {
                return back()->withErrors(['google_service_account' => __('The service account JSON does not contain client_email/private_key')]);
            }
        }
        $files = array_filter(array_map(fn ($f) => $request->file($f), array_combine(array_keys(WalletSettings::FILES), array_keys(WalletSettings::FILES))));
        $changed = WalletSettings::save($data, $files);
        audit('admin.wallet_credentials_updated', null, ['changed' => $changed]);

        return back()->with('success', $changed === [] ? __('Nothing changed.') : __('Wallet credentials saved.'));
    }

    public function retryWallet(WalletSyncJob $job, WalletSyncService $sync)
    {
        $sync->retry($job);
        audit('admin.wallet_retry', $job, [], $job->tenant_id);

        return back()->with('success', __('Retry queued.'));
    }

    public function jobs()
    {
        // Cron para cPanel / HostGator con las rutas reales de este servidor (CRON_PHP_BINARY si el PHP de consola es otro).
        $php = config('app.cron_php_binary');
        $artisan = base_path('artisan');
        $lastRun = Cache::get('scheduler:last_run');

        return view('admin.jobs', [
            'failed' => DB::table('failed_jobs')->latest('id')->limit(50)->get(),
            'queues' => DB::table('jobs')->selectRaw('queue, COUNT(*) as n, MIN(created_at) as oldest')->groupBy('queue')->get(),
            'cron' => [
                'command' => "{$php} {$artisan} schedule:run >> ".storage_path('logs/scheduler.log').' 2>&1',
                'line' => "*/15 * * * * {$php} {$artisan} schedule:run >> ".storage_path('logs/scheduler.log').' 2>&1',
                'last_run' => $lastRun ? Carbon::createFromTimestamp($lastRun) : null,
                'via_scheduler' => config('queue.via_scheduler'),
                'wallet_connection' => config('queue.wallet_connection') ?: config('queue.default'),
            ],
        ]);
    }

    public function retryJob(string $uuid)
    {
        Artisan::call('queue:retry', ['id' => [$uuid]]);
        audit('admin.job_retry', null, ['uuid' => $uuid]);

        return back()->with('success', __('Job sent back to the queue.'));
    }

    public function forgetJob(string $uuid)
    {
        Artisan::call('queue:forget', ['id' => $uuid]);
        audit('admin.job_forget', null, ['uuid' => $uuid]);

        return back()->with('success', __('Job removed from the failed list.'));
    }

    public function audit(Request $request)
    {
        $logs = AuditLog::with('user:id,name')
            ->when($request->query('action'), fn ($q, $a) => $q->where('action', 'like', $a.'%'))
            ->latest('id')->paginate(50)->withQueryString();

        return view('audit', ['logs' => $logs, 'layout' => 'admin', 'tz' => 'America/Tegucigalpa']);
    }
}
