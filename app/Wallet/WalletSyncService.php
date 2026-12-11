<?php

namespace App\Wallet;

use App\Jobs\ProcessWalletSync;
use App\Jobs\SyncGoogleClass;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\WalletPass;
use App\Models\WalletSyncJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Orquesta la sincronización con los proveedores. Cada operación queda registrada en wallet_sync_jobs
 * (estado, intentos, último error) y se reintenta con espera exponencial (`wallet:retry`, cada 5 min).
 * Un pase solo pasa a "issued" cuando el proveedor confirmó la operación.
 */
class WalletSyncService
{
    public function __construct(private AppleWallet $apple, private GoogleWallet $google) {}

    /** Crea los registros de pase de la tarjeta. Google se crea por API de inmediato (cola). */
    public function prepare(LoyaltyCard $card): void
    {
        foreach (['apple' => $this->apple, 'google' => $this->google] as $platform => $provider) {
            $pass = WalletPass::withoutGlobalScopes()->firstOrCreate(
                ['loyalty_card_id' => $card->id, 'platform' => $platform],
                ['tenant_id' => $card->tenant_id, 'status' => $provider->isConfigured() ? 'pending' : 'pending_credentials',
                    'auth_token' => $platform === 'apple' ? Str::random(40) : null],
            );
            if ($platform === 'google' && $pass->status === 'pending') {
                $this->queue($pass, 'upsert');
            }
        }
    }

    /** Llamado tras cada movimiento o cambio de la tarjeta. */
    public function cardChanged(LoyaltyCard $card): void
    {
        WalletPass::withoutGlobalScopes()->where('loyalty_card_id', $card->id)->where('status', 'issued')->get()
            ->each(fn (WalletPass $pass) => $this->queue($pass, $pass->platform === 'apple' ? 'push' : 'upsert'));
    }

    /**
     * Cambió el diseño o las reglas del programa. Google: se actualiza la clase (se refleja en todos los objetos)
     * y cada objeto (campos calculados). Apple: push a cada pase para que el dispositivo descargue la versión nueva.
     */
    public function programChanged(LoyaltyProgram $program): int
    {
        if ($this->google->isConfigured()) {
            SyncGoogleClass::dispatch($program->id);
        }
        $count = 0;
        WalletPass::withoutGlobalScopes()->where('status', 'issued')
            ->whereIn('loyalty_card_id', LoyaltyCard::withoutGlobalScopes()->where('loyalty_program_id', $program->id)->select('id'))
            ->chunkById(500, function ($passes) use (&$count) {
                foreach ($passes as $pass) {
                    $this->queue($pass, $pass->platform === 'apple' ? 'push' : 'upsert');
                    $count++;
                }
            });

        return $count;
    }

    /** Mensaje promocional o informativo en el pase. */
    public function message(LoyaltyCard $card, string $header, string $body): int
    {
        $card->forceFill(['wallet_message' => Str::limit($body, 190)])->save();
        $passes = WalletPass::withoutGlobalScopes()->where('loyalty_card_id', $card->id)->where('status', 'issued')->get();
        foreach ($passes as $pass) {
            $this->queue($pass, $pass->platform === 'apple' ? 'push' : 'message', ['header' => $header, 'body' => $body]);
        }

        return $passes->count();
    }

    public function queue(WalletPass $pass, string $action, array $payload = []): WalletSyncJob
    {
        $job = WalletSyncJob::create([
            'tenant_id' => $pass->tenant_id,
            'wallet_pass_id' => $pass->id,
            'action' => $action,
            'payload' => $payload ?: null,
            'status' => 'pending',
            'available_at' => now(),
        ]);
        ProcessWalletSync::dispatch($job->id);

        return $job;
    }

    /** Ejecuta un trabajo de sincronización. Nunca lanza: registra el error y programa el reintento. */
    public function process(WalletSyncJob $job): void
    {
        if ($job->status !== 'pending') {
            return;
        }
        $pass = $job->pass()->withoutGlobalScopes()->with('card.program.tenant', 'card.customer')->first();
        $job->increment('attempts');

        try {
            match ([$pass->platform, $job->action]) {
                ['google', 'upsert'] => $this->google->upsertObject($pass),
                ['google', 'message'] => $this->googleMessage($pass, $job->payload),
                ['google', 'revoke'] => $this->google->upsertObject($pass),
                ['apple', 'push'], ['apple', 'revoke'] => $this->pushApple($pass),
                default => throw new WalletException(__('Unsupported action: :action', ['action' => "{$pass->platform}/{$job->action}"])),
            };

            $job->forceFill(['status' => 'done', 'completed_at' => now(), 'last_error' => null])->save();
            $pass->forceFill([
                'status' => $job->action === 'revoke' ? 'revoked' : 'issued',
                'last_synced_at' => now(),
                'last_error' => null,
            ])->save();
        } catch (Throwable $e) {
            $max = config('wallet.sync.max_attempts');
            $failed = $job->attempts >= $max || ($e instanceof WalletException && $e->getCode() === WalletException::NOT_CONFIGURED);
            $job->forceFill([
                'status' => $failed ? 'failed' : 'pending',
                'last_error' => Str::limit($e->getMessage(), 1000),
                'available_at' => now()->addMinutes(2 ** min($job->attempts, 8)), // 2, 4, 8... min
            ])->save();
            $pass->forceFill([
                'last_error' => Str::limit($e->getMessage(), 1000),
                'status' => $pass->status === 'issued' ? 'issued' : ($failed ? 'failed' : $pass->status), // un pase ya instalado sigue instalado
            ])->save();
            Log::warning('wallet.sync_failed', ['job' => $job->id, 'pass' => $pass->id, 'error' => $e->getMessage()]);
        }
    }

    /** Reencola trabajos pendientes cuyo tiempo de espera venció (recuperación tras caídas). */
    public function retryDue(): int
    {
        $due = WalletSyncJob::withoutGlobalScopes()->where('status', 'pending')->where('available_at', '<=', now())
            ->where('updated_at', '<=', now()->subMinute())->limit(500)->pluck('id');
        $due->each(fn ($id) => ProcessWalletSync::dispatch($id));

        return $due->count();
    }

    /** Vuelve a intentar un trabajo fallido (acción manual del superadmin). */
    public function retry(WalletSyncJob $job): void
    {
        $job->forceFill(['status' => 'pending', 'attempts' => 0, 'available_at' => now()])->save();
        ProcessWalletSync::dispatch($job->id);
    }

    private function googleMessage(WalletPass $pass, array $payload): void
    {
        $this->google->upsertObject($pass);
        $this->google->addMessage($pass, $payload['header'], $payload['body']);
    }

    private function pushApple(WalletPass $pass): void
    {
        $hash = sha1(json_encode($this->apple->passJson($pass)));
        if ($hash !== $pass->content_hash) {
            $pass->forceFill(['content_hash' => $hash, 'content_updated_at' => now()])->save();
        }
        $this->apple->push($pass);
    }
}
