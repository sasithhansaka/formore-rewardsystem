<?php

namespace App\Wallet;

use App\Models\PlatformSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Credenciales de Apple Wallet y Google Wallet guardadas desde Superadmin › Apple / Google Wallet. Tienen prioridad
 * sobre el .env (que sigue funcionando para quien ya lo configuró así). Los certificados quedan en
 * storage/app/private/wallet (fuera de public/) y las contraseñas cifradas con la APP_KEY.
 */
class WalletSettings
{
    public const KEY = 'wallet_credentials';

    /** Archivos que se pueden subir: campo del formulario => [nombre en disco, clave de config]. */
    public const FILES = [
        'apple_certificate' => ['apple-pass-certificate', 'wallet.apple.certificate_path'],
        'apple_key' => ['apple-pass-key.pem', 'wallet.apple.key_path'],
        'apple_wwdr' => ['apple-wwdr.pem', 'wallet.apple.wwdr_certificate_path'],
        'google_service_account' => ['google-service-account.json', 'wallet.google.service_account_path'],
    ];

    public static function directory(): string
    {
        return storage_path('app/private/wallet');
    }

    /** Valores guardados (sin descifrar). */
    public static function stored(): array
    {
        return (array) PlatformSetting::get(self::KEY, []);
    }

    /** Aplica lo guardado sobre config('wallet.*'). Se llama al arrancar la app (también en colas y consola). */
    public static function apply(): void
    {
        try {
            $s = self::stored();
        } catch (Throwable) {
            return; // instalación sin base de datos todavía
        }
        if ($s === []) {
            return;
        }
        $map = [
            'apple_pass_type_id' => 'wallet.apple.pass_type_identifier',
            'apple_team_id' => 'wallet.apple.team_identifier',
            'google_issuer_id' => 'wallet.google.issuer_id',
            'google_issuer_mode' => 'wallet.google.issuer_mode',
        ];
        foreach ($map as $key => $config) {
            if (filled($s[$key] ?? null)) {
                config([$config => $s[$key]]);
            }
        }
        foreach (self::FILES as $field => [, $config]) {
            if (filled($s[$field] ?? null)) {
                config([$config => self::directory().DIRECTORY_SEPARATOR.$s[$field]]);
            }
        }
        if (filled($s['apple_certificate_password'] ?? null)) {
            try {
                config(['wallet.apple.certificate_password' => Crypt::decryptString($s['apple_certificate_password'])]);
            } catch (Throwable) {
                // APP_KEY cambiada: la contraseña se vuelve a escribir en el formulario.
            }
        }
    }

    /**
     * Guarda el formulario: textos, archivos subidos (reemplazan a los anteriores) y la contraseña (solo si se escribe).
     *
     * @param  array<string, mixed>  $data  validado
     * @param  array<string, UploadedFile>  $files
     * @return list<string> lo que cambió (para la auditoría, sin valores secretos)
     */
    public static function save(array $data, array $files): array
    {
        $s = self::stored();
        $changed = [];
        foreach (['apple_pass_type_id', 'apple_team_id', 'google_issuer_id', 'google_issuer_mode'] as $key) {
            if (array_key_exists($key, $data) && ($data[$key] ?? null) !== ($s[$key] ?? null)) {
                $s[$key] = $data[$key];
                $changed[] = $key;
            }
        }
        if (filled($data['apple_certificate_password'] ?? null)) {
            $s['apple_certificate_password'] = Crypt::encryptString($data['apple_certificate_password']);
            $changed[] = 'apple_certificate_password';
        }
        if (! is_dir(self::directory())) {
            mkdir(self::directory(), 0700, true);
        }
        foreach (self::FILES as $field => [$name]) {
            if (! isset($files[$field])) {
                continue;
            }
            // El certificado de Apple puede ser .p12 o .pem: se conserva la extensión para leerlo bien.
            $fileName = $field === 'apple_certificate' ? $name.'.'.strtolower($files[$field]->getClientOriginalExtension() ?: 'p12') : $name;
            $files[$field]->move(self::directory(), $fileName);
            @chmod(self::directory().DIRECTORY_SEPARATOR.$fileName, 0600);
            $s[$field] = $fileName;
            $changed[] = $field;
        }
        PlatformSetting::put(self::KEY, $s);
        self::apply();

        return $changed;
    }
}
