<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Jobs\DeliverWebhook;
use App\Models\ApiKey;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DeveloperController extends Controller
{
    public function index()
    {
        return view('app.developers', [
            'keys' => ApiKey::latest()->get(),
            'webhooks' => WebhookEndpoint::latest()->get(),
            'deliveries' => WebhookDelivery::with('endpoint:id,url')->latest('id')->limit(30)->get(),
            'hasApi' => tenant()->hasFeature('api'),
        ]);
    }

    public function storeKey(Request $request)
    {
        abort_unless(tenant()->hasFeature('api'), 403, __('Your plan does not include API access.'));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'abilities' => ['required', 'array', 'min:1'], 'abilities.*' => [Rule::in(array_keys(ApiKey::ABILITIES))],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);
        [$key, $plain] = ApiKey::issue($data['name'], $data['abilities'], $request->user()->id);
        if (! empty($data['expires_at'])) {
            $key->forceFill(['expires_at' => $data['expires_at']])->save();
        }
        audit('api_key.created', $key, ['abilities' => $key->abilities]);

        return back()->with('success', __('Key created. Copy it now: it will not be shown again.'))->with('plain_key', $plain);
    }

    public function revokeKey(ApiKey $apiKey)
    {
        $apiKey->forceFill(['revoked_at' => now()])->save();
        audit('api_key.revoked', $apiKey);

        return back()->with('success', __('Key revoked.'));
    }

    public function storeWebhook(Request $request)
    {
        abort_unless(tenant()->hasFeature('api'), 403);
        $data = $request->validate([
            'url' => ['required', 'url:https'.(app()->isProduction() ? '' : ',http'), 'max:500'],
            'events' => ['required', 'array', 'min:1'], 'events.*' => [Rule::in(array_keys(WebhookEndpoint::EVENTS))],
        ]);
        $secret = 'whsec_'.Str::random(40);
        $webhook = WebhookEndpoint::create($data + ['secret' => $secret, 'is_active' => true]);
        audit('webhook.created', $webhook, ['url' => $webhook->url, 'events' => $webhook->events]);

        return back()->with('success', __('Webhook created. Save the signing secret: it will not be shown again.'))->with('plain_secret', $secret);
    }

    public function toggleWebhook(WebhookEndpoint $webhook)
    {
        $webhook->update(['is_active' => ! $webhook->is_active]);
        audit('webhook.toggled', $webhook, ['is_active' => $webhook->is_active]);

        return back()->with('success', $webhook->is_active ? __('Webhook enabled.') : __('Webhook disabled.'));
    }

    public function retryDelivery(WebhookDelivery $delivery)
    {
        $delivery->update(['status' => 'pending']);
        DeliverWebhook::dispatch($delivery->id);

        return back()->with('success', __('Retry queued.'));
    }
}
