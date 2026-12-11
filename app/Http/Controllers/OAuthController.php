<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\McpController;
use App\Models\ApiKey;
use App\Models\OAuthClient;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Servidor de autorización OAuth 2.1 del servidor MCP, para clientes que no admiten una cabecera fija (conectores de
 * claude.ai, ChatGPT…): metadatos (RFC 9728 y 8414) → registro dinámico (RFC 7591) → consentimiento del comercio en el
 * panel → código de un solo uso (10 min) con PKCE S256 obligatorio → token de acceso de 1 h + renovación con rotación.
 *
 * Cada aprobación es una ApiKey con los alcances elegidos (mcp:use siempre): autenticación, aislamiento por empresa,
 * revocación (Panel → Desarrolladores) y auditoría son los de siempre, y el token solo vale para /api/mcp.
 */
class OAuthController extends Controller
{
    private const CODE_TTL = 600;

    public const DAYS = [30 => '30 days', 90 => '90 days', 365 => '1 year']; // etiquetas en inglés: __() donde se muestran

    /** Alcances que puede pedir un asistente: los de las herramientas MCP. */
    public static function scopes(): array
    {
        return array_values(array_unique(['mcp:use', ...array_column(McpController::TOOLS, 2)]));
    }

    /** RFC 9728: dónde se obtiene un token para /api/mcp. */
    public function resource(): JsonResponse
    {
        return response()->json([
            'resource' => url('/api/mcp'),
            'authorization_servers' => [self::issuer()],
            'scopes_supported' => self::scopes(),
            'bearer_methods_supported' => ['header'],
            'resource_name' => platform_name(),
            'resource_documentation' => route('docs.api').'#mcp',
        ]);
    }

    /** RFC 8414. En /.well-known de la raíz del dominio: OAuth requiere la instalación en la raíz (no en subcarpeta). */
    public function server(): JsonResponse
    {
        return response()->json([
            'issuer' => self::issuer(),
            'authorization_endpoint' => route('oauth.consent'),
            'token_endpoint' => route('api.oauth.token'),
            'registration_endpoint' => route('api.oauth.register'),
            'scopes_supported' => self::scopes(),
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'token_endpoint_auth_methods_supported' => ['none', 'client_secret_post', 'client_secret_basic'],
            'code_challenge_methods_supported' => ['S256'],
            'service_documentation' => route('docs.api').'#mcp',
        ]);
    }

    /** RFC 7591. Anónimo (así lo exige MCP): limitado por IP y sin acceso a nada hasta que un comercio apruebe. */
    public function register(Request $request): JsonResponse
    {
        $uris = $request->input('redirect_uris');
        if (! is_array($uris) || $uris === [] || count($uris) > 10 || ! array_is_list($uris)
            || ! collect($uris)->every(fn ($u) => OAuthClient::validRedirect($u))) {
            return $this->oauthError('invalid_redirect_uri', __('redirect_uris: https, http only for loopback, or an app scheme; no fragment.'));
        }
        $method = $request->input('token_endpoint_auth_method', 'none');
        $subset = fn ($value, array $allowed) => is_array($value) && collect($value)->every(fn ($v) => in_array($v, $allowed, true));
        if (! in_array($method, ['none', 'client_secret_post', 'client_secret_basic'], true)
            || ! $subset($request->input('grant_types', []), ['authorization_code', 'refresh_token'])
            || ! $subset($request->input('response_types', []), ['code'])) {
            return $this->oauthError('invalid_client_metadata', __('Only authorization_code and refresh_token, response_type code, and none, client_secret_post or client_secret_basic authentication.'));
        }

        $name = is_string($request->input('client_name')) ? trim(Str::limit($request->input('client_name'), 80, '')) : '';
        $client = OAuthClient::create(['name' => $name !== '' ? $name : __('MCP application'), 'redirect_uris' => $uris]);
        $secret = null;
        if ($method !== 'none') {
            $secret = 'fcs_'.Str::random(48);
            $client->forceFill(['secret_hash' => hash('sha256', $secret)])->save();
        }

        return response()->json(array_filter([
            'client_id' => $client->id,
            'client_id_issued_at' => $client->created_at->timestamp,
            'client_name' => $client->name,
            'redirect_uris' => $client->redirect_uris,
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => $method,
            'client_secret' => $secret,
            'client_secret_expires_at' => $secret ? 0 : null,
        ], fn ($v) => $v !== null), 201, ['Cache-Control' => 'no-store']);
    }

    /** Pantalla de consentimiento (sesión del panel + permiso api.manage, igual que crear una clave API). */
    public function consent(Request $request)
    {
        $q = fn (string $k) => is_string($v = $request->query($k)) ? $v : null;
        $client = OAuthClient::find((string) $q('client_id'));
        $redirect = (string) $q('redirect_uri');
        // Sin aplicación o URI de retorno registradas no se redirige a ningún lado (nada de redirecciones abiertas).
        abort_unless($client && $redirect !== '' && $client->allowsRedirect($redirect), 403, __('The application or its redirect address is not valid. Connect again from the application.'));
        abort_if($request->session()->has('impersonator'), 403, __('A superadmin cannot authorize applications on behalf of the business.'));

        $error = match (true) {
            $q('response_type') !== 'code' => 'unsupported_response_type',
            $q('code_challenge_method') !== 'S256' || ! preg_match('/^[A-Za-z0-9_-]{43}$/', (string) $q('code_challenge')) => 'invalid_request',
            $request->query('resource') !== null && ! self::isMcpResource($request->query('resource')) => 'invalid_target',
            strlen((string) $q('state')) > 1000 => 'invalid_request',
            ! tenant()->hasFeature('api') => 'access_denied',
            default => null,
        };
        if ($error !== null) {
            return redirect()->away(self::withQuery($redirect, ['error' => $error, 'state' => $q('state')]));
        }

        // La solicitud validada se guarda en la sesión con un nonce: el formulario no puede cambiar cliente ni destino.
        $nonce = Str::random(40);
        $request->session()->put("oauth.{$nonce}", [
            'client_id' => $client->id, 'redirect_uri' => $redirect, 'state' => $q('state'),
            'code_challenge' => $q('code_challenge'), 'tenant_id' => tenant()->id,
        ]);
        $scopes = array_values(array_diff(self::scopes(), ['mcp:use']));
        // Los clientes suelen pedir todo lo anunciado: se marca solo lectura y la escritura se activa a mano.
        $reads = array_values(array_filter($scopes, fn ($s) => str_ends_with($s, ':read')));
        $requested = array_values(array_intersect(explode(' ', (string) $q('scope')), $reads));

        return view('oauth.consent', [
            'client' => $client,
            'nonce' => $nonce,
            'destination' => parse_url($redirect, PHP_URL_HOST) ?: parse_url($redirect, PHP_URL_SCHEME).'://',
            'scopes' => array_intersect_key(ApiKey::ABILITIES, array_flip($scopes)),
            'checked' => $requested ?: $reads,
        ]);
    }

    public function approve(Request $request): RedirectResponse
    {
        $slot = 'oauth.'.(is_string($request->input('nonce')) ? $request->input('nonce') : '');
        $pending = $request->session()->get($slot);
        abort_unless(is_array($pending) && $pending['tenant_id'] === tenant()->id, 419, __('The authorization request expired. Connect again from the application.'));
        abort_if($request->session()->has('impersonator'), 403);
        $client = OAuthClient::findOrFail($pending['client_id']);

        if ($request->input('decision') !== 'approve') {
            $request->session()->forget($slot);
            audit('oauth.denied', null, ['client' => $client->name, 'client_id' => $client->id]);

            return redirect()->away(self::withQuery($pending['redirect_uri'], ['error' => 'access_denied', 'state' => $pending['state']]));
        }
        $data = $request->validate([
            'abilities' => ['required', 'array', 'min:1'], 'abilities.*' => [Rule::in(self::scopes())],
            'days' => ['required', 'integer', Rule::in(array_keys(self::DAYS))],
        ]);
        $request->session()->forget($slot);

        $code = Str::random(64);
        $abilities = array_values(array_unique(['mcp:use', ...$data['abilities']]));
        Cache::put('oauth:code:'.hash('sha256', $code), $pending + ['user_id' => $request->user()->id, 'abilities' => $abilities, 'days' => (int) $data['days']], self::CODE_TTL);
        audit('oauth.approved', null, ['client' => $client->name, 'client_id' => $client->id, 'abilities' => $abilities, 'days' => (int) $data['days']]);

        return redirect()->away(self::withQuery($pending['redirect_uri'], ['code' => $code, 'state' => $pending['state']]));
    }

    public function token(Request $request): JsonResponse
    {
        // Cliente: client_secret_basic, client_secret_post o público (sin secreto; lo protege PKCE).
        $basic = $request->getUser() !== null;
        $id = $basic ? urldecode((string) $request->getUser()) : $request->input('client_id');
        $secret = $basic ? urldecode((string) $request->getPassword()) : $request->input('client_secret');
        $client = is_string($id) && Str::isUuid($id) ? OAuthClient::find($id) : null;
        if (! $client || ($client->secret_hash !== null && ! (is_string($secret) && hash_equals($client->secret_hash, hash('sha256', $secret))))) {
            return $this->oauthError('invalid_client', __('Unknown client or incorrect credentials.'), 401);
        }

        return match ($request->input('grant_type')) {
            'authorization_code' => $this->exchangeCode($request, $client),
            'refresh_token' => $this->refresh($request, $client),
            default => $this->oauthError('unsupported_grant_type', __('Only authorization_code and refresh_token.')),
        };
    }

    private function exchangeCode(Request $request, OAuthClient $client): JsonResponse
    {
        $hash = hash('sha256', is_string($request->input('code')) ? $request->input('code') : '');
        try { // un solo uso aunque lleguen dos peticiones a la vez
            $grant = Cache::lock("oauth:lock:{$hash}", 10)->block(5, fn () => Cache::pull("oauth:code:{$hash}"));
        } catch (LockTimeoutException) {
            $grant = null;
        }
        if (! is_array($grant)) {
            // Un código que se vuelve a presentar invalida lo que ya emitió (RFC 6749 §4.1.2).
            if ($keyId = Cache::get("oauth:used:{$hash}")) {
                ApiKey::withoutGlobalScopes()->whereKey($keyId)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }

            return $this->oauthError('invalid_grant', __('Invalid, expired or already used code.'));
        }

        $verifier = $request->input('code_verifier');
        $challenge = is_string($verifier) && preg_match('/^[A-Za-z0-9._~-]{43,128}$/', $verifier)
            ? rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=') : null;
        $tenant = Tenant::find($grant['tenant_id']);
        if ($grant['client_id'] !== $client->id || $request->input('redirect_uri') !== $grant['redirect_uri']
            || $challenge === null || ! hash_equals($grant['code_challenge'], $challenge)
            || ($request->input('resource') !== null && ! self::isMcpResource($request->input('resource'))) || ! $tenant) {
            return $this->oauthError('invalid_grant', __('The code does not match this client, redirect address or code_verifier.'));
        }

        $key = app(TenantContext::class)->run($tenant, fn () => ApiKey::issue('MCP · '.$client->name, $grant['abilities'], $grant['user_id'])[0]);
        $key->forceFill(['oauth_client_id' => $client->id, 'expires_at' => now()->addDays($grant['days'])]);
        $response = $this->tokens($key);
        Cache::put("oauth:used:{$hash}", $key->id, self::CODE_TTL);

        return $response;
    }

    private function refresh(Request $request, OAuthClient $client): JsonResponse
    {
        $hash = hash('sha256', is_string($request->input('refresh_token')) ? $request->input('refresh_token') : '');

        return DB::transaction(function () use ($hash, $client) {
            $key = ApiKey::withoutGlobalScopes()->where('refresh_hash', $hash)->lockForUpdate()->first();
            if (! $key) {
                // Un token de renovación ya rotado que reaparece indica robo: se revoca la conexión completa.
                ApiKey::withoutGlobalScopes()->where('previous_refresh_hash', $hash)->whereNull('revoked_at')->update(['revoked_at' => now()]);

                return $this->oauthError('invalid_grant', __('Invalid refresh token.'));
            }
            // La conexión vive mientras quien la aprobó siga activo y con permiso para gestionar claves API.
            $owner = User::withoutGlobalScopes()->find($key->created_by);
            if ($key->oauth_client_id !== $client->id || $key->revoked_at !== null || $key->expires_at?->isPast() || ! $owner?->hasAbility('api.manage')) {
                return $this->oauthError('invalid_grant', __('The connection was revoked or expired. Connect again.'));
            }

            return $this->tokens($key);
        });
    }

    private function tokens(ApiKey $key): JsonResponse
    {
        [$access, $refresh] = $key->rotateOAuthTokens();

        return response()->json([
            'access_token' => $access,
            'token_type' => 'Bearer',
            'expires_in' => (int) now()->diffInSeconds($key->access_expires_at),
            'refresh_token' => $refresh,
            'scope' => implode(' ', $key->abilities),
        ], 200, ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache']);
    }

    private function oauthError(string $error, string $description, int $status = 400): JsonResponse
    {
        return response()->json(['error' => $error, 'error_description' => $description], $status, ['Cache-Control' => 'no-store']);
    }

    private static function issuer(): string
    {
        return rtrim(url('/'), '/');
    }

    private static function isMcpResource(mixed $resource): bool
    {
        return is_string($resource) && rtrim($resource, '/') === url('/api/mcp');
    }

    private static function withQuery(string $uri, array $params): string
    {
        return $uri.(str_contains($uri, '?') ? '&' : '?').http_build_query(array_filter($params, fn ($v) => $v !== null));
    }
}
