<?php

namespace App\Marketing;

use App\Models\Customer;
use App\Models\Integration;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * WhatsApp Cloud API (Meta). Los mensajes iniciados por el negocio exigen una plantilla aprobada por Meta;
 * se usa una plantilla con una variable de cuerpo {{1}} donde va el texto. Meta cobra por conversación
 * según categoría (marketing, utilidad) y país: el costo lo factura Meta directamente al comercio.
 */
class WhatsAppChannel
{
    public const PROVIDER = 'whatsapp_cloud';

    public function send(Customer $customer, string $text): string
    {
        return $this->sendToPhone($customer->tenant_id, (string) $customer->phone, $text);
    }

    public function sendToPhone(int $tenantId, string $phone, string $text): string
    {
        $integration = Integration::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->where('provider', self::PROVIDER)->where('is_active', true)->first();
        $c = $integration?->credentials ?? [];
        if (empty($c['phone_number_id']) || empty($c['access_token']) || empty($c['template_name'])) {
            throw new RuntimeException(__('WhatsApp is not set up for this business.'));
        }

        $response = Http::withToken($c['access_token'])->timeout(15)
            ->post("https://graph.facebook.com/v21.0/{$c['phone_number_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => ltrim($phone, '+'),
                'type' => 'template',
                'template' => [
                    'name' => $c['template_name'],
                    'language' => ['code' => $c['template_language'] ?? 'es'],
                    'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => mb_substr($text, 0, 1000)]]]],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(__('WhatsApp rejected the message: :error', ['error' => $response->json('error.message', $response->status())]));
        }

        return (string) $response->json('messages.0.id');
    }

    /**
     * Comprueba con Meta que el número y el token sirven (no envía nada).
     *
     * @return array{display_phone: ?string, verified_name: ?string}
     */
    public function verify(string $phoneNumberId, string $token): array
    {
        $response = Http::withToken($token)->timeout(15)
            ->get("https://graph.facebook.com/v21.0/{$phoneNumberId}", ['fields' => 'display_phone_number,verified_name']);
        if (! $response->successful()) {
            throw new RuntimeException(__('Meta rejected the details: :error', ['error' => $response->json('error.message', 'error '.$response->status())]));
        }

        return ['display_phone' => $response->json('display_phone_number'), 'verified_name' => $response->json('verified_name')];
    }
}
