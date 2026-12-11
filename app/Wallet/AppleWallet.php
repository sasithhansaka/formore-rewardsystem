<?php

namespace App\Wallet;

use App\Models\ApplePassRegistration;
use App\Models\WalletPass;
use GdImage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Apple Wallet (PassKit): genera y firma `.pkpass` (pass.json + imágenes + manifest.json + signature PKCS#7 desacoplada),
 * y notifica cambios por APNs (HTTP/2, autenticación por certificado del tipo de pase) para que el dispositivo
 * descargue la versión nueva desde el servicio web (ver AppleWebServiceController).
 */
class AppleWallet
{
    /** Requisitos de configuración que faltan (vacío = listo). */
    public function missingRequirements(): array
    {
        $c = config('wallet.apple');
        $missing = [];
        // Se completan en Superadmin › Apple / Google Wallet (o con las variables del .env).
        foreach (['pass_type_identifier' => 'Pass Type ID', 'team_identifier' => 'Team ID', 'certificate_path' => 'Pass certificate (.p12)', 'wwdr_certificate_path' => 'Apple WWDR certificate'] as $key => $field) {
            if (empty($c[$key])) {
                $missing[] = __('Missing: :field', ['field' => __($field)]);
            }
        }
        foreach (['certificate_path', 'wwdr_certificate_path', 'key_path'] as $key) {
            if (! empty($c[$key]) && ! is_readable($c[$key])) {
                $missing[] = __('Cannot read the file :path', ['path' => $c[$key]]);
            }
        }
        if (! str_starts_with((string) $c['web_service_url'], 'https://') && app()->isProduction()) {
            $missing[] = __('APPLE_WEB_SERVICE_URL must be HTTPS (Apple does not register devices over HTTP)');
        }
        if ($missing === []) {
            try {
                $this->certificate();
            } catch (WalletException $e) {
                $missing[] = $e->getMessage();
            }
        }

        return $missing;
    }

    public function isConfigured(): bool
    {
        return $this->missingRequirements() === [];
    }

    public function passJson(WalletPass $pass): array
    {
        return with_locale($pass->card->loadMissing('program.tenant')->program->tenant->locale, fn () => $this->buildPassJson($pass));
    }

    private function buildPassJson(WalletPass $pass): array
    {
        $card = $pass->card;
        $content = PassContent::for($card);
        $map = fn (array $fields) => array_map(fn ($f) => $f + ['changeMessage' => $f['label'].': %@'], $fields);
        $fields = $content['fields'];
        if ($card->program->type === 'stamps') {
            // La franja dibuja los sellos: el campo principal ("3 / 10") pasa a la fila inferior para no taparla,
            // salvo que Dato 1/Dato 2 ya muestren ese valor.
            $fields['auxiliary'] = array_merge(PassContent::primaryNotShown($fields), $fields['auxiliary'] ?? []);
            $fields['primary'] = [];
        }
        $format = $content['barcode_format'] === 'pdf417' ? 'PKBarcodeFormatPDF417' : 'PKBarcodeFormatQR';

        $json = [
            'formatVersion' => 1,
            'passTypeIdentifier' => config('wallet.apple.pass_type_identifier'),
            'teamIdentifier' => config('wallet.apple.team_identifier'),
            'serialNumber' => $card->serial,
            'authenticationToken' => $pass->auth_token,
            'webServiceURL' => config('wallet.apple.web_service_url'),
            'organizationName' => $content['organization'],
            'description' => $content['program'],
            'logoText' => $content['logo_text'],
            'backgroundColor' => PassContent::rgb($content['background']),
            'foregroundColor' => PassContent::rgb($content['foreground']),
            'labelColor' => PassContent::rgb($content['label']),
            'barcodes' => [['format' => $format, 'message' => $content['barcode'], 'messageEncoding' => 'iso-8859-1', 'altText' => $content['barcode']]],
            'storeCard' => [
                'headerFields' => $content['message'] ? [['key' => 'message', 'label' => __('Notice'), 'value' => $content['message'], 'changeMessage' => '%@']] : [],
                'primaryFields' => $map($fields['primary'] ?? []),
                'secondaryFields' => $map($fields['secondary'] ?? []),
                'auxiliaryFields' => $map($fields['auxiliary'] ?? []),
                'backFields' => $content['back'],
            ],
        ];
        if ($content['locations']) {
            $json['locations'] = $content['locations'];
        }
        if ($content['expires_at']) {
            $json['expirationDate'] = $content['expires_at']->toIso8601String();
        }
        if ($content['voided']) {
            $json['voided'] = true;
        }

        return $json;
    }

    /** Contenido binario del .pkpass firmado. */
    public function build(WalletPass $pass): string
    {
        if ($missing = $this->missingRequirements()) {
            throw new WalletException(__('Apple Wallet is not configured: :missing', ['missing' => implode('; ', $missing)]), WalletException::NOT_CONFIGURED);
        }

        $files = ['pass.json' => json_encode($this->passJson($pass), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)] + $this->images($pass);
        $manifest = json_encode(array_map('sha1', $files), JSON_UNESCAPED_SLASHES);

        return $this->zip($files + ['manifest.json' => $manifest, 'signature' => $this->sign($manifest)]);
    }

    /** Pase sin firmar para depurar el diseño en desarrollo. No se puede instalar en un iPhone. */
    public function buildUnsignedPreview(WalletPass $pass): string
    {
        return $this->zip(['pass.json' => json_encode($this->passJson($pass), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)] + $this->images($pass));
    }

    /** Notifica a todos los dispositivos registrados. Elimina registros con token inválido (410). */
    public function push(WalletPass $pass): array
    {
        $registrations = $pass->registrations()->get();
        if ($registrations->isEmpty()) {
            return ['sent' => 0, 'failed' => 0, 'removed' => 0];
        }

        [$cert, $key] = $this->certificate();
        $pem = $this->tempFile($cert.$key);
        $result = ['sent' => 0, 'failed' => 0, 'removed' => 0];

        try {
            foreach ($registrations->unique('push_token') as $registration) {
                $response = Http::withOptions(['version' => 2.0, 'cert' => $pem])
                    ->withHeaders(['apns-topic' => config('wallet.apple.pass_type_identifier')])
                    ->withBody('{}', 'application/json')
                    ->timeout(15)
                    ->post(rtrim(config('wallet.apple.apns_host'), '/')."/3/device/{$registration->push_token}");

                if ($response->successful()) {
                    $result['sent']++;
                } elseif ($response->status() === 410 || str_contains((string) $response->body(), 'BadDeviceToken')) {
                    ApplePassRegistration::where('push_token', $registration->push_token)->delete();
                    $result['removed']++;
                } else {
                    $result['failed']++;
                    $result['error'] = "APNs {$response->status()}: ".Str::limit((string) $response->body(), 200);
                }
            }
        } finally {
            @unlink($pem);
        }

        if ($result['failed'] > 0 && $result['sent'] === 0) {
            throw new WalletException($result['error']);
        }

        return $result;
    }

    /** @return array{0: string, 1: string} [certificado PEM, clave privada PEM] */
    public function certificate(): array
    {
        $c = config('wallet.apple');
        $raw = @file_get_contents((string) $c['certificate_path']);
        if ($raw === false) {
            throw new WalletException(__('Cannot read the pass type certificate.'));
        }

        if (str_ends_with(strtolower($c['certificate_path']), '.p12')) {
            if (! openssl_pkcs12_read($raw, $certs, (string) $c['certificate_password'])) {
                throw new WalletException(__('Could not open the .p12 (wrong password or legacy encryption: re-export it to PEM with "openssl pkcs12 -legacy").').' '.openssl_error_string());
            }

            return [$certs['cert'], $certs['pkey']];
        }

        $key = ! empty($c['key_path']) ? file_get_contents($c['key_path']) : $raw;
        if (! openssl_pkey_get_private($key, (string) $c['certificate_password'])) {
            throw new WalletException(__('The private key of the pass type certificate was not found.'));
        }
        if (! empty($c['certificate_password'])) {
            openssl_pkey_export(openssl_pkey_get_private($key, $c['certificate_password']), $key);
        }

        return [$raw, $key];
    }

    private function sign(string $manifest): string
    {
        [$cert, $key] = $this->certificate();
        $in = $this->tempFile($manifest);
        $out = $this->tempFile('');

        try {
            $ok = openssl_pkcs7_sign($in, $out, $cert, $key, [], PKCS7_BINARY | PKCS7_DETACHED, config('wallet.apple.wwdr_certificate_path'));
            if (! $ok) {
                throw new WalletException(__('Pass signing failed: :error', ['error' => openssl_error_string()]));
            }

            return $this->smimeSignatureToDer((string) file_get_contents($out));
        } finally {
            @unlink($in);
            @unlink($out);
        }
    }

    /** Extrae la firma PKCS#7 (DER) de la salida S/MIME de openssl_pkcs7_sign. */
    private function smimeSignatureToDer(string $smime): string
    {
        if (! preg_match('/filename="?smime\.p7s"?\s*\R\R(.+?)\R\R?-{2,}/s', $smime, $m)) {
            throw new WalletException(__('Unexpected signature format.'));
        }

        return base64_decode(preg_replace('/\s+/', '', $m[1]), true) ?: throw new WalletException(__('Invalid signature.'));
    }

    /**
     * icon (obligatorio: el ícono del diseño o, si no hay, el logo), logo y strip a 1x/2x/3x. En sellos la franja es
     * la imagen de sellos del saldo actual (con la imagen de franja de fondo, si existe). Nombre de archivo → PNG.
     */
    public function images(WalletPass $pass): array
    {
        $card = $pass->card;
        $content = PassContent::for($card);
        $disk = Storage::disk('public');
        $local = fn (?string $path) => $path && $disk->exists($path) ? $disk->path($path) : null;
        $logo = $local($content['logo_path']);
        $icon = $local($content['icon_path']);
        $strip = $local($content['strip_path']);
        $stamps = $card->program->type === 'stamps';

        $files = [];
        foreach ([1 => '', 2 => '@2x', 3 => '@3x'] as $scale => $suffix) {
            $files["icon{$suffix}.png"] = $icon
                ? $this->png($icon, 29 * $scale, 29 * $scale, $content['background'], cover: true)
                : $this->png($logo, 29 * $scale, 29 * $scale, $content['background']);
            if ($logo) {
                $files["logo{$suffix}.png"] = $this->png($logo, 160 * $scale, 50 * $scale, null);
            }
            // storeCard: Apple reserva 375×144 pt para la franja (123 pt es para otros estilos).
            if ($stamps) {
                $files["strip{$suffix}.png"] = StampStrip::forCard($card, 375 * $scale, 144 * $scale);
            } elseif ($strip) {
                $files["strip{$suffix}.png"] = $this->png($strip, 375 * $scale, 144 * $scale, null, cover: true);
            }
        }

        return $files;
    }

    private function png(?string $source, int $w, int $h, ?string $fill, bool $cover = false): string
    {
        $canvas = imagecreatetruecolor($w, $h);
        imagesavealpha($canvas, true);
        if ($fill) {
            [$r, $g, $b] = sscanf(ltrim($fill, '#'), '%02x%02x%02x');
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, $r, $g, $b));
        } else {
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        }

        if ($source && ($img = @imagecreatefromstring((string) file_get_contents($source))) instanceof GdImage) {
            [$sw, $sh] = [imagesx($img), imagesy($img)];
            $ratio = $cover ? max($w / $sw, $h / $sh) : min($w / $sw, $h / $sh);
            [$dw, $dh] = [(int) round($sw * $ratio), (int) round($sh * $ratio)];
            imagecopyresampled($canvas, $img, intdiv($w - $dw, 2), intdiv($h - $dh, 2), 0, 0, $dw, $dh, $sw, $sh);
        }

        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }

    private function zip(array $files): string
    {
        $path = $this->tempFile('');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        foreach ($files as $name => $data) {
            $zip->addFromString($name, $data);
        }
        $zip->close();
        $binary = (string) file_get_contents($path);
        @unlink($path);

        return $binary;
    }

    private function tempFile(string $contents): string
    {
        $dir = storage_path('app/private/wallet-tmp');
        is_dir($dir) || mkdir($dir, 0700, true);
        $path = $dir.'/'.Str::uuid();
        file_put_contents($path, $contents);
        @chmod($path, 0600);

        return $path;
    }
}
