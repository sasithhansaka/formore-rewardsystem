<?php

namespace App\Integrations;

use App\Jobs\DeliverWebhook;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyTransaction;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Illuminate\Support\Str;

/**
 * Webhooks salientes. Cada evento tiene un id único (UUID) y se firma con HMAC-SHA256:
 *   X-Webhook-Signature: t=<unix>,v1=<hex(hmac_sha256(secret, "<t>.<cuerpo>"))>
 * El receptor debe validar la firma, rechazar marcas de tiempo de más de 5 min y deduplicar por X-Webhook-Id.
 */
class WebhookDispatcher
{
    public function dispatch(int $tenantId, string $event, array $data): int
    {
        $endpoints = WebhookEndpoint::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('is_active', true)->get()
            ->filter(fn (WebhookEndpoint $e) => in_array($event, $e->events ?? [], true));
        if ($endpoints->isEmpty()) {
            return 0;
        }

        $eventId = (string) Str::uuid();
        $payload = ['id' => $eventId, 'type' => $event, 'created_at' => now()->toIso8601String(), 'data' => $data];

        foreach ($endpoints as $endpoint) {
            $delivery = WebhookDelivery::create([
                'tenant_id' => $tenantId,
                'webhook_endpoint_id' => $endpoint->id,
                'event_id' => $eventId,
                'event_type' => $event,
                'payload' => $payload,
                'status' => 'pending',
            ]);
            DeliverWebhook::dispatch($delivery->id);
        }

        return $endpoints->count();
    }

    public static function signature(string $secret, int $timestamp, string $body): string
    {
        return 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    /** Verificación (la misma lógica que debe implementar el receptor). */
    public static function verify(string $secret, string $header, string $body, int $tolerance = 300): bool
    {
        if (! preg_match('/^t=(\d+),v1=([a-f0-9]{64})$/', $header, $m) || abs(time() - (int) $m[1]) > $tolerance) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $m[1].'.'.$body, $secret), $m[2]);
    }

    public static function cardPayload(LoyaltyCard $card): array
    {
        $card->loadMissing('program');

        return [
            'serial' => $card->serial,
            'customer_id' => $card->customer_id,
            'program_id' => $card->loyalty_program_id,
            'program_type' => $card->program->type,
            'status' => $card->status,
            'balance' => (int) $card->balance,
            'unit' => $card->engine()->unit(),
            'tier_id' => $card->program_tier_id,
            'expires_at' => $card->expires_at?->toIso8601String(),
        ];
    }

    public static function transactionPayload(LoyaltyTransaction $tx): array
    {
        return [
            'id' => $tx->id,
            'type' => $tx->type,
            'amount' => (int) $tx->amount,
            'balance_after' => (int) $tx->balance_after,
            'reference' => $tx->reference,
            'purchase_id' => $tx->purchase_id,
            'reverses_transaction_id' => $tx->reverses_transaction_id,
            'branch_id' => $tx->branch_id,
            'description' => $tx->description,
            'created_at' => $tx->created_at?->toIso8601String(),
        ];
    }
}
