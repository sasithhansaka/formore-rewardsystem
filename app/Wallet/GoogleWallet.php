<?php

namespace App\Wallet;

use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\WalletPass;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Google Wallet (Generic Loyalty API): LoyaltyClass por programa y LoyaltyObject por tarjeta.
 * Autenticación OAuth 2.0 con cuenta de servicio (JWT RS256 firmado localmente) y enlace "Guardar en Google Wallet"
 * firmado con la misma clave. La clave privada nunca sale del servidor.
 */
class GoogleWallet
{
    private const SCOPE = 'https://www.googleapis.com/auth/wallet_object.issuer';

    public function missingRequirements(): array
    {
        $missing = [];
        if (empty(config('wallet.google.issuer_id'))) {
            $missing[] = __('Missing: :field', ['field' => 'Issuer ID']);
        }
        $path = config('wallet.google.service_account_path');
        if (empty($path)) {
            $missing[] = __('Missing: :field', ['field' => __('Service account (JSON)')]);
        } elseif (! is_readable($path)) {
            $missing[] = __('Cannot read the file :path', ['path' => $path]);
        } else {
            $sa = json_decode((string) file_get_contents($path), true);
            if (empty($sa['client_email']) || empty($sa['private_key'])) {
                $missing[] = __('The service account JSON does not contain client_email/private_key');
            }
        }

        return $missing;
    }

    public function isConfigured(): bool
    {
        return $this->missingRequirements() === [];
    }

    public function classId(LoyaltyProgram $program): string
    {
        return config('wallet.google.issuer_id').'.'.$this->idPrefix().'program_'.$program->id;
    }

    public function objectId(LoyaltyCard $card): string
    {
        return config('wallet.google.issuer_id').'.'.$this->idPrefix().'card_'.$card->serial;
    }

    /**
     * Producción usa los IDs de siempre (issuer.program_5). Otra instalación con el mismo Issuer ID (XAMPP, staging) antepone
     * su host: su program_5 es otra clase y nunca cambia el nombre ni el logo de las tarjetas de los clientes reales.
     */
    public function idPrefix(): string
    {
        $prefix = config('wallet.google.id_prefix') // vacío en el .env = automático
            ?: (app()->isProduction() ? '' : Str::slug(parse_url((string) config('app.url'), PHP_URL_HOST).' '.parse_url((string) config('app.url'), PHP_URL_PATH), '_'));

        return $prefix === '' ? '' : $prefix.'_';
    }

    public function classPayload(LoyaltyProgram $program): array
    {
        $program->loadMissing('tenant');
        $logo = $program->designValue('logo_path') ?: $program->tenant->logo_path;
        $payload = [
            'id' => $this->classId($program),
            'issuerName' => Str::limit($program->tenant->name, 60, ''),
            'programName' => Str::limit($program->name, 60, ''),
            'hexBackgroundColor' => $program->designValue('background_color'),
            'reviewStatus' => 'UNDER_REVIEW',
            'multipleDevicesAndHoldersAllowedStatus' => 'ONE_USER_ALL_DEVICES',
            'programLogo' => ['sourceUri' => ['uri' => $logo ? asset('storage/'.$logo) : asset('images/wallet-default-logo.png')]],
        ];
        // En sellos la franja va de fondo dentro del módulo de imagen de cada tarjeta (ver objectPayload).
        if (($strip = $program->designValue('strip_path')) && $program->type !== 'stamps') {
            $payload['heroImage'] = ['sourceUri' => ['uri' => asset('storage/'.$strip)]];
        }

        return $payload;
    }

    public function objectPayload(WalletPass $pass): array
    {
        return with_locale($pass->card->loadMissing('program.tenant')->program->tenant->locale, fn () => $this->buildObjectPayload($pass));
    }

    private function buildObjectPayload(WalletPass $pass): array
    {
        $card = $pass->card;
        $content = PassContent::for($card);
        $fields = $content['fields'];
        $secondary = $fields['secondary'] ?? [];
        $stamps = $card->program->type === 'stamps';
        if ($stamps) {
            // La imagen ya muestra el progreso: al frente van Dato 1 y Dato 2; el principal, solo si ninguno lo repite.
            $face = array_merge($secondary, PassContent::primaryNotShown($fields));
            [$primary, $secondary] = [$face[0] ?? null, array_slice($face, 1)];
        } else {
            $primary = $fields['primary'][0] ?? null;
        }

        $payload = [
            'id' => $this->objectId($card),
            'classId' => $this->classId($card->program),
            'state' => $content['voided'] ? ($card->expires_at?->isPast() ? 'EXPIRED' : 'INACTIVE') : 'ACTIVE',
            'accountId' => $card->serial,
            'accountName' => $card->customer->maskedName(),
            'barcode' => ['type' => $content['barcode_format'] === 'pdf417' ? 'PDF_417' : 'QR_CODE', 'value' => $content['barcode'], 'alternateText' => $content['barcode']],
            // Datos del frente + textos del reverso (descripción, información, condiciones). Google admite 10 módulos de texto.
            'textModulesData' => collect(array_merge(array_slice($secondary, 1), $fields['auxiliary'] ?? []))
                ->merge(collect($content['back'])->whereIn('key', ['description', 'about', 'terms']))
                ->map(fn ($f) => ['id' => $f['key'], 'header' => $f['label'], 'body' => $f['value']])->take(10)->values()->all(),
            'linksModuleData' => ['uris' => array_values(array_filter([
                ($review = collect($content['back'])->firstWhere('key', 'review')) ? ['uri' => $review['value'], 'description' => $review['label'], 'id' => 'review'] : null,
                ['uri' => $card->publicUrl(), 'description' => __('View my card'), 'id' => 'card'],
                $content['terms_url'] ? ['uri' => $content['terms_url'], 'description' => __('Terms and conditions'), 'id' => 'terms'] : null,
                ...array_map(fn ($l, $i) => ['uri' => $l['url'], 'description' => $l['label'], 'id' => 'link_'.($i + 1)], $content['links'], array_keys($content['links'])),
            ]))],
        ];
        if ($stamps && ($progress = $fields['progress'] ?? null)) {
            // Imagen de sellos; v es la huella del dibujo (sellos, meta, colores, íconos, fondo): si cambia, Google la vuelve a descargar.
            $payload['imageModulesData'] = [['id' => 'stamps', 'mainImage' => [
                'sourceUri' => ['uri' => route('wallet.stamps-image', $card->serial).'?v='.substr(StampStrip::key($card->program, (int) $progress['current']), 0, 12)],
                'contentDescription' => ['defaultValue' => ['language' => app()->getLocale(), 'value' => __(':current of :target stamps', ['current' => $progress['current'], 'target' => $progress['target']])]],
            ]]];
        }
        if ($primary) {
            $payload['loyaltyPoints'] = ['label' => $primary['label'], 'balance' => ['string' => $primary['value']]];
        }
        if ($second = $secondary[0] ?? null) {
            $payload['secondaryLoyaltyPoints'] = ['label' => $second['label'], 'balance' => ['string' => $second['value']]];
        }
        if ($content['expires_at']) {
            $payload['validTimeInterval'] = ['end' => ['date' => $content['expires_at']->toIso8601String()]];
        }
        if ($content['locations']) {
            $payload['locations'] = array_map(fn ($l) => ['latitude' => $l['latitude'], 'longitude' => $l['longitude']], $content['locations']);
        }

        return $payload;
    }

    /** Crea la clase si no existe o la actualiza (los cambios de clase se reflejan en todas las tarjetas). */
    public function upsertClass(LoyaltyProgram $program): void
    {
        $id = $this->classId($program);
        $get = $this->client()->get("loyaltyClass/{$id}");
        $response = $get->status() === 404
            ? $this->client()->post('loyaltyClass', $this->classPayload($program))
            : $this->client()->patch("loyaltyClass/{$id}", $this->classPayload($program));
        $this->ensureOk($response, 'loyaltyClass');
        $program->forceFill(['google_class_synced_at' => now()])->saveQuietly();
        Cache::forever('google-class:'.$id, true);
    }

    public function upsertObject(WalletPass $pass): void
    {
        $card = $pass->card;
        // Por ID de clase (no solo la fecha): si cambia el prefijo de la instalación, la clase nueva se crea antes del objeto.
        if ($card->program->google_class_synced_at === null || ! Cache::has('google-class:'.$this->classId($card->program))) {
            $this->upsertClass($card->program);
        }
        $id = $this->objectId($card);
        $get = $this->client()->get("loyaltyObject/{$id}");
        $response = $get->status() === 404
            ? $this->client()->post('loyaltyObject', $this->objectPayload($pass))
            : $this->client()->patch("loyaltyObject/{$id}", $this->objectPayload($pass));
        $this->ensureOk($response, 'loyaltyObject');
        $pass->forceFill(['external_id' => $id])->saveQuietly();
    }

    /** Mensaje con notificación. Google limita las notificaciones a 3 por pase cada 24 h. */
    public function addMessage(WalletPass $pass, string $header, string $body): void
    {
        $response = $this->client()->post('loyaltyObject/'.$this->objectId($pass->card).'/addMessage', ['message' => [
            'id' => 'msg_'.Str::lower(Str::random(12)),
            'header' => Str::limit($header, 60),
            'body' => Str::limit($body, 500),
            'messageType' => 'TEXT_AND_NOTIFY',
        ]]);
        $this->ensureOk($response, 'addMessage');
    }

    /** Enlace "Guardar en Google Wallet": JWT RS256 que referencia el objeto ya creado por API. */
    public function saveUrl(WalletPass $pass): string
    {
        $sa = $this->serviceAccount();
        $jwt = $this->jwt([
            'iss' => $sa['client_email'],
            'aud' => 'google',
            'typ' => 'savetowallet',
            'iat' => time(),
            'origins' => [config('app.url')],
            'payload' => ['loyaltyObjects' => [['id' => $this->objectId($pass->card)]]],
        ], $sa['private_key']);

        return 'https://pay.google.com/gp/v/save/'.$jwt;
    }

    private function client(): PendingRequest
    {
        if ($missing = $this->missingRequirements()) {
            throw new WalletException(__('Google Wallet is not configured: :missing', ['missing' => implode('; ', $missing)]), WalletException::NOT_CONFIGURED);
        }

        return Http::baseUrl(config('wallet.google.api_base'))->withToken($this->accessToken())->acceptJson()->timeout(20);
    }

    private function accessToken(): string
    {
        return Cache::remember('google_wallet_token', now()->addMinutes(50), function () {
            $sa = $this->serviceAccount();
            $tokenUri = $sa['token_uri'] ?? 'https://oauth2.googleapis.com/token';
            $assertion = $this->jwt(['iss' => $sa['client_email'], 'scope' => self::SCOPE, 'aud' => $tokenUri, 'iat' => time(), 'exp' => time() + 3600], $sa['private_key']);
            $response = Http::asForm()->timeout(15)->post($tokenUri, ['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $assertion]);
            if (! $response->successful() || ! $response->json('access_token')) {
                throw new WalletException(__('Could not get a Google token: :error', ['error' => Str::limit($response->body(), 200)]));
            }

            return $response->json('access_token');
        });
    }

    private function serviceAccount(): array
    {
        return json_decode((string) file_get_contents(config('wallet.google.service_account_path')), true);
    }

    private function jwt(array $claims, string $privateKey): string
    {
        $b64 = fn (string $v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
        $unsigned = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64(json_encode($claims, JSON_UNESCAPED_SLASHES));
        if (! openssl_sign($unsigned, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new WalletException(__('Could not sign the Google Wallet JWT.'));
        }

        return $unsigned.'.'.$b64($signature);
    }

    private function ensureOk(Response $response, string $what): void
    {
        if (! $response->successful()) {
            throw new WalletException(__('Google Wallet rejected the operation (:what) :status: :error', ['what' => $what, 'status' => $response->status(), 'error' => Str::limit($response->body(), 300)]));
        }
    }
}
