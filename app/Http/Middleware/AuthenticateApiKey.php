<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autenticación de la API: `Authorization: Bearer fk_...`. Fija la empresa dueña de la clave.
 * Uso: `api.key` o `api.key:cards:write` para exigir un alcance.
 */
class AuthenticateApiKey
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next, ?string $ability = null): Response
    {
        $plain = (string) $request->bearerToken();
        $key = $plain === '' ? null : ApiKey::withoutGlobalScopes()->with('tenant.subscription.plan')
            ->where('key_hash', hash('sha256', $plain))->first();

        if (! $key?->isUsable()) {
            // En MCP el 401 indica dónde obtener un token OAuth (RFC 9728): así se conectan claude.ai, ChatGPT y otros.
            return $this->error('unauthenticated', __('Invalid, expired or revoked API key.'), 401, $request->routeIs('api.mcp')
                ? ['WWW-Authenticate' => 'Bearer '.($plain !== '' ? 'error="invalid_token", ' : '').'resource_metadata="'.url('/.well-known/oauth-protected-resource/api/mcp').'"'] : []);
        }
        // Un token OAuth solo vale para MCP (su audiencia), incluidas las peticiones internas que hace McpController.
        if ($key->oauth_client_id !== null && ! $request->routeIs('api.mcp') && ! $request->attributes->get('mcp_internal')) {
            return $this->error('invalid_audience', __('This OAuth token only works for the MCP server.'), 403);
        }

        $this->context->set($key->tenant);
        $request->attributes->set('api_key', $key);

        if (! $key->tenant->hasFeature('api')) {
            return $this->error('plan_feature_missing', __('The current plan does not include API access.'), 403);
        }
        if ($ability && ! $key->allows($ability)) {
            return $this->error('forbidden', __('The key does not have the :ability scope.', ['ability' => $ability]), 403,
                $request->routeIs('api.mcp') ? ['WWW-Authenticate' => 'Bearer error="insufficient_scope", scope="'.$ability.'"'] : []);
        }
        // MCP siempre usa POST: cada herramienta de escritura repite esta comprobación en su petición interna a /api/v1.
        if (! $request->isMethodSafe() && ! $request->routeIs('api.mcp') && ! $key->tenant->subscription?->isOperational()) {
            return $this->error('subscription_inactive', __('The subscription is not active.'), 402);
        }

        if ($key->last_used_at === null || $key->last_used_at->lt(now()->subMinute())) {
            $key->forceFill(['last_used_at' => now()])->saveQuietly();
        }

        return $next($request);
    }

    private function error(string $code, string $message, int $status, array $headers = []): Response
    {
        return response()->json(['error' => ['code' => $code, 'message' => $message]], $status, $headers);
    }
}
