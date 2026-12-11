<?php

namespace App\Jobs;

use App\Marketing\CampaignService;
use App\Models\Campaign;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendCampaignChunk implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(public int $campaignId, public array $recipientIds)
    {
        $this->onQueue('messages');
    }

    public function handle(CampaignService $service, TenantContext $context): void
    {
        $campaign = Campaign::withoutGlobalScopes()->with('tenant')->find($this->campaignId);
        if ($campaign && $campaign->status === 'sending') {
            $context->run($campaign->tenant, fn () => $service->sendChunk($campaign, $this->recipientIds));
        }
    }
}
