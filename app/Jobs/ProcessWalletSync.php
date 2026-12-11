<?php

namespace App\Jobs;

use App\Models\WalletSyncJob;
use App\Wallet\WalletSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessWalletSync implements ShouldQueue
{
    use Queueable;

    public int $tries = 1; // los reintentos se gestionan en wallet_sync_jobs (visibles en el panel)

    public function __construct(public int $syncJobId)
    {
        $this->onQueue('wallet');
        if ($connection = config('queue.wallet_connection')) {
            $this->onConnection($connection); // hosting compartido: "deferred" actualiza el pase al terminar la petición
        }
    }

    public function handle(WalletSyncService $service): void
    {
        if ($job = WalletSyncJob::withoutGlobalScopes()->find($this->syncJobId)) {
            $service->process($job);
        }
    }
}
