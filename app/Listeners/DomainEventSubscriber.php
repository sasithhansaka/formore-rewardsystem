<?php

namespace App\Listeners;

use App\Events\CardIssued;
use App\Events\CustomerCreated;
use App\Events\LoyaltyTransactionRecorded;
use App\Events\PurchaseRecorded;
use App\Events\RewardRedeemed;
use App\Events\TierChanged;
use App\Integrations\WebhookDispatcher;
use App\Marketing\AutomationEngine;
use App\Models\ProgramTier;
use App\Models\Reward;
use App\Referrals\ReferralService;
use App\Wallet\WalletSyncService;
use Illuminate\Events\Dispatcher;

/**
 * Conecta los eventos del dominio con Wallet, webhooks, automatizaciones y referidos.
 * Todo lo costoso (APIs externas, envíos) se encola: aquí solo se programa el trabajo.
 */
class DomainEventSubscriber
{
    public function subscribe(Dispatcher $events): array
    {
        return [
            CardIssued::class => 'onCardIssued',
            LoyaltyTransactionRecorded::class => 'onTransaction',
            PurchaseRecorded::class => 'onPurchase',
            RewardRedeemed::class => 'onRedeemed',
            TierChanged::class => 'onTierChanged',
            CustomerCreated::class => 'onCustomerCreated',
        ];
    }

    public function onCardIssued(CardIssued $event): void
    {
        $card = $event->card->loadMissing('program', 'customer');
        app(WalletSyncService::class)->prepare($card);
        app(WebhookDispatcher::class)->dispatch($card->tenant_id, 'card.issued', WebhookDispatcher::cardPayload($card));
        app(AutomationEngine::class)->trigger('enrolled', $card->customer, $card, "card:{$card->id}");
    }

    public function onTransaction(LoyaltyTransactionRecorded $event): void
    {
        $tx = $event->transaction->loadMissing('card.program', 'card.customer');
        $card = $tx->card;

        app(WalletSyncService::class)->cardChanged($card);
        app(WebhookDispatcher::class)->dispatch($tx->tenant_id, $tx->type === 'reversal' ? 'transaction.reversed' : 'transaction.created', [
            'transaction' => WebhookDispatcher::transactionPayload($tx),
            'card' => WebhookDispatcher::cardPayload($card),
        ]);

        if ($tx->amount > 0 && in_array($tx->type, ['earn', 'bonus'], true)) {
            $automations = app(AutomationEngine::class);
            $automations->trigger('earned', $card->customer, $card, "tx:{$tx->id}");

            $before = $tx->balance_after - $tx->amount;
            $crossed = Reward::withoutGlobalScopes()->where('loyalty_program_id', $card->loyalty_program_id)->where('is_active', true)
                ->where('cost', '>', $before)->where('cost', '<=', $tx->balance_after)->exists();
            if ($crossed) {
                $automations->trigger('reward_available', $card->customer, $card, "tx:{$tx->id}");
            }
            // Reseñas de Google: después de la visita N, una sola vez por cliente.
            app(\App\Marketing\ReviewRequests::class)->onEarn($tx);
            // Juego de premios: una oportunidad cada N visitas.
            app(\App\Marketing\PrizeGames::class)->onEarn($tx);
        }
    }

    public function onPurchase(PurchaseRecorded $event): void
    {
        $purchase = $event->purchase;
        app(ReferralService::class)->qualify($purchase);
        app(WebhookDispatcher::class)->dispatch($purchase->tenant_id, 'purchase.created', [
            'purchase' => $purchase->only(['id', 'customer_id', 'loyalty_card_id', 'branch_id', 'amount', 'currency', 'discount_amount', 'external_reference', 'channel', 'purchased_at']),
        ]);
    }

    public function onRedeemed(RewardRedeemed $event): void
    {
        $r = $event->redemption->loadMissing('reward', 'card');
        app(WebhookDispatcher::class)->dispatch($r->tenant_id, 'reward.redeemed', [
            'redemption' => ['id' => $r->id, 'code' => $r->code, 'reward' => $r->reward->only(['id', 'name', 'cost']), 'card_serial' => $r->card->serial, 'created_at' => $r->created_at],
        ]);
    }

    public function onTierChanged(TierChanged $event): void
    {
        $tiers = ProgramTier::withoutGlobalScopes()->whereIn('id', array_filter([$event->fromTierId, $event->toTierId]))->pluck('threshold', 'id');
        $isUpgrade = $event->toTierId && ($tiers[$event->toTierId] ?? 0) > ($tiers[$event->fromTierId] ?? -1);
        if ($isUpgrade) {
            $card = $event->card->loadMissing('customer');
            app(AutomationEngine::class)->trigger('tier_upgraded', $card->customer, $card, "tier:{$event->toTierId}");
        }
    }

    public function onCustomerCreated(CustomerCreated $event): void
    {
        $c = $event->customer;
        app(WebhookDispatcher::class)->dispatch($c->tenant_id, 'customer.created', [
            'customer' => $c->only(['id', 'name', 'phone', 'email', 'source', 'created_at']),
        ]);
    }
}
