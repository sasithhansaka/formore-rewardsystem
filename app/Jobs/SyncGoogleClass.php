<?php

namespace App\Jobs;

use App\Models\LoyaltyProgram;
use App\Wallet\GoogleWallet;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Publica el diseño del programa en Google (la clase se refleja en todas las tarjetas emitidas). */
class SyncGoogleClass implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [60, 300, 900, 3600];

    public function __construct(public int $programId)
    {
        $this->onQueue('wallet');
    }

    public function handle(GoogleWallet $google): void
    {
        $program = LoyaltyProgram::withoutGlobalScopes()->with('tenant')->find($this->programId);
        if ($program && $google->isConfigured()) {
            $google->upsertClass($program);
        }
    }
}
