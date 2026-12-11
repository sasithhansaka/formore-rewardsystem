<?php

namespace App\Http\Controllers\Api\V1;

use App\Loyalty\LoyaltyException;
use App\Models\WebhookEndpoint;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Suscripciones de webhooks. El secreto de firma solo se devuelve al crear; por eso esta ruta no guarda la respuesta
 * para Idempotency-Key (quedaría en claro): la misma URL no se puede registrar dos veces (409).
 */
class WebhookController extends ApiController
{
    public function index()
    {
        return response()->json(['data' => WebhookEndpoint::latest('id')->get()->map(fn ($w) => self::present($w)), 'meta' => ['events' => array_map('__', WebhookEndpoint::EVENTS)]]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'url' => ['required', 'url:https'.(app()->isProduction() ? '' : ',http'), 'max:500'],
            'events' => ['required', 'array', 'min:1'], 'events.*' => ['distinct', Rule::in(array_keys(WebhookEndpoint::EVENTS))],
        ]);
        if (WebhookEndpoint::where('url', $data['url'])->exists()) {
            throw new LoyaltyException(__('That URL already has a registered webhook.'), 'webhook_exists', 409);
        }
        $secret = 'whsec_'.Str::random(40);
        $webhook = WebhookEndpoint::create(['url' => $data['url'], 'events' => array_values($data['events']), 'secret' => $secret, 'is_active' => true]);
        audit('webhook.created', $webhook, ['url' => $webhook->url, 'events' => $webhook->events]);

        return response()->json(['data' => self::present($webhook) + ['secret' => $secret]], 201);
    }

    public function destroy(WebhookEndpoint $webhook)
    {
        audit('webhook.deleted', $webhook, ['url' => $webhook->url]);
        $webhook->delete();

        return response()->json(['data' => ['id' => $webhook->id, 'deleted' => true]]);
    }

    public static function present(WebhookEndpoint $w): array
    {
        return ['id' => $w->id, 'url' => $w->url, 'events' => $w->events, 'is_active' => (bool) $w->is_active, 'created_at' => $w->created_at?->toIso8601String()];
    }
}
