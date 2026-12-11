<?php

namespace App\Jobs;

use App\Marketing\AutomationEngine;
use App\Models\AutomationExecution;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunAutomation implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $executionId)
    {
        $this->onQueue('messages');
    }

    public function handle(AutomationEngine $engine): void
    {
        if ($execution = AutomationExecution::withoutGlobalScopes()->find($this->executionId)) {
            $engine->execute($execution);
        }
    }
}
