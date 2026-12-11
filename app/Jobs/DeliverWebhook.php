<?php

namespace App\Jobs;

use App\Integrations\WebhookDispatcher;
use App\Models\WebhookDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DeliverWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 6;

    public array $backoff = [60, 300, 1800, 7200, 21600]; // 1 min → 6 h

    public function __construct(public int $deliveryId)
    {
        $this->onQueue('webhooks');
    }

    public function handle(): void
    {
        $delivery = WebhookDelivery::withoutGlobalScopes()->with('endpoint')->find($this->deliveryId);
        if (! $delivery || $delivery->status === 'delivered' || ! $delivery->endpoint?->is_active) {
            return;
        }
        $url = $delivery->endpoint->url;
        $ip = self::assertPublicUrl($url);

        $body = json_encode($delivery->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        // La conexión va a la IP ya verificada: un DNS que cambie entre la revisión y el envío no lleva a la red interna.
        $pin = $ip ? ['curl' => [CURLOPT_RESOLVE => [parse_url($url, PHP_URL_HOST).':'.(parse_url($url, PHP_URL_PORT) ?: 443).':'.$ip]]] : [];
        $response = Http::withOptions($pin)->withHeaders([
            'X-Webhook-Id' => $delivery->event_id,
            'X-Webhook-Event' => $delivery->event_type,
            'X-Webhook-Signature' => WebhookDispatcher::signature($delivery->endpoint->secret, time(), $body),
            'User-Agent' => 'LoyaltyWebhooks/1.0',
        ])->withBody($body, 'application/json')->timeout(10)->withoutRedirecting()->post($url);

        $delivery->forceFill([
            'attempts' => $delivery->attempts + 1,
            'response_status' => $response->status(),
            'response_body' => Str::limit((string) $response->body(), 1000),
            'status' => $response->successful() ? 'delivered' : 'pending',
            'delivered_at' => $response->successful() ? now() : null,
        ])->save();

        if (! $response->successful()) {
            throw new RuntimeException(__('Webhook :id responded :status', ['id' => $delivery->id, 'status' => $response->status()]));
        }
    }

    public function failed(?Throwable $e): void
    {
        WebhookDelivery::withoutGlobalScopes()->whereKey($this->deliveryId)->where('status', '!=', 'delivered')
            ->update(['status' => 'failed', 'response_body' => Str::limit((string) $e?->getMessage(), 1000)]);
    }

    /** Evita SSRF: en producción solo HTTPS hacia IPs públicas. */
    public static function assertPublicUrl(string $url): ?string
    {
        if (! app()->isProduction()) {
            return null;
        }
        $host = parse_url($url, PHP_URL_HOST);
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! $host) {
            throw new RuntimeException(__('The webhook must use HTTPS.'));
        }
        // Sin IPv4 se rechaza: antes un host solo IPv6 o un literal como [::1] no resolvía y pasaba sin revisión.
        // ponytail: solo IPv4; si un cliente necesita webhooks solo-IPv6, validar también AAAA con dns_get_record.
        $ips = gethostbynamel($host) ?: [];
        if ($ips === []) {
            throw new RuntimeException(__('The webhook does not resolve to a public IPv4 address.'));
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException(__('The webhook points to a private network.'));
            }
        }

        return $ips[0]; // la IP verificada, para fijar la conexión
    }
}
