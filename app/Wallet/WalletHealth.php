<?php

namespace App\Wallet;

use App\Models\WalletPass;
use App\Models\WalletSyncJob;
use Illuminate\Support\Facades\Cache;

/**
 * «Actualizaciones automáticas» (Superadmin › Apple / Google Wallet): por qué un pase instalado no se actualiza. El código
 * de sincronización funciona igual en todos lados; lo que falla es el servidor (cron, HTTPS, cabeceras), y sin SSH no se ve.
 */
class WalletHealth
{
    /** Últimos mensajes que los iPhone mandan a /wallet/apple/v1/log cuando algo del servicio web les falla. */
    public const DEVICE_LOG = 'apple_wallet:device_log';

    /** @return list<array{label: string, ok: bool, fix: string}> */
    public static function checks(): array
    {
        $lastCron = Cache::get('scheduler:last_run');
        $stuck = WalletSyncJob::withoutGlobalScopes()->where('status', 'pending')->where('available_at', '<=', now()->subMinutes(10))->count();
        $failed = WalletSyncJob::withoutGlobalScopes()->where('status', 'failed')->where('updated_at', '>=', now()->subDay())->count();
        $applePasses = WalletPass::withoutGlobalScopes()->where('platform', 'apple')->where('status', 'issued');
        $issued = (clone $applePasses)->count();
        $registered = $applePasses->whereHas('registrations')->count();
        $url = (string) config('wallet.apple.web_service_url');

        return [
            ['label' => __('The cron sends the updates (every minute)'), 'ok' => $stuck === 0 && $lastCron && now()->getTimestamp() - $lastCron < 20 * 60,
                'fix' => $stuck > 0
                    ? __(':count updates have been waiting for more than 10 minutes: the cron in Queues & jobs must run every minute.', ['count' => $stuck])
                    : ($lastCron ? __('The cron has not run since :date. Check the cPanel cron in Queues & jobs.', ['date' => date('d/m/Y H:i', $lastCron)]) : __('It has never run: create the cPanel cron shown in Queues & jobs.'))],
            ['label' => __('Updates without errors in the last 24 hours'), 'ok' => $failed === 0,
                'fix' => __(':count updates failed: open “Failed syncs” below to see what Apple or Google answered.', ['count' => $failed])],
            ['label' => __('Apple registration address on HTTPS'), 'ok' => str_starts_with($url, 'https://'),
                'fix' => __('iPhones only register for updates at an HTTPS address (now :url). Set APP_URL with https:// and run config:clear; passes added before keep the old address, so customers must add their card again.', ['url' => $url])],
            ['label' => __('iPhones registered for updates: :registered of :issued Apple passes', ['registered' => $registered, 'issued' => $issued]), 'ok' => $issued === 0 || $registered > 0,
                'fix' => __('No iPhone has registered: when a card is added, the iPhone calls :url. It must open from the internet over HTTPS and the hosting must forward the Authorization header. The messages from the iPhones below explain the cause.', ['url' => $url])],
        ];
    }

    /** @return list<array{at: int, message: string}> */
    public static function deviceLog(): array
    {
        return Cache::get(self::DEVICE_LOG, []);
    }

    public static function recordDeviceLog(array $lines): void
    {
        $new = array_map(fn ($line) => ['at' => now()->getTimestamp(), 'message' => mb_substr((string) $line, 0, 500)], $lines);
        Cache::put(self::DEVICE_LOG, array_slice([...array_reverse($new), ...self::deviceLog()], 0, 10), now()->addDays(14));
    }
}
