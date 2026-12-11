<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/** Aplicación OAuth (claude.ai, ChatGPT, un IDE…) registrada por registro dinámico. No pertenece a ninguna empresa. */
class OAuthClient extends Model
{
    use HasUuids, Prunable;

    protected $table = 'oauth_clients';

    protected $fillable = ['name', 'redirect_uris'];

    protected $hidden = ['secret_hash'];

    protected function casts(): array
    {
        return ['redirect_uris' => 'array'];
    }

    /** El registro es anónimo: se borran a diario las aplicaciones de más de un día que nadie aprobó. */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDay())
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('api_keys')->whereColumn('api_keys.oauth_client_id', 'oauth_clients.id'));
    }

    /**
     * Coincidencia exacta con una URI registrada. En las de loopback (http://127.0.0.1, localhost) el puerto puede
     * cambiar en cada uso (RFC 8252 §7.3): las apps de escritorio y los CLI abren un puerto libre.
     */
    public function allowsRedirect(string $uri): bool
    {
        $withoutPort = fn (string $u) => preg_replace('#^(http://(?:\[::1\]|[^/:?]+)):\d+#', '$1', $u);
        foreach ($this->redirect_uris as $registered) {
            if ($uri === $registered || (self::isLoopback($uri) && self::isLoopback($registered) && $withoutPort($uri) === $withoutPort($registered))) {
                return true;
            }
        }

        return false;
    }

    /**
     * URI de retorno aceptable al registrarse: https, http solo en loopback, o esquema propio de app nativa
     * (cursor://, vscode://…). Nunca esquemas que ejecutan o leen contenido, ni fragmento.
     */
    public static function validRedirect(mixed $uri): bool
    {
        if (! is_string($uri) || strlen($uri) > 2000 || str_contains($uri, '#') || ! preg_match('/^([a-z][a-z0-9+.-]*):/i', $uri, $m)) {
            return false;
        }
        $scheme = strtolower($m[1]);

        return match (true) {
            $scheme === 'https' => (bool) filter_var($uri, FILTER_VALIDATE_URL),
            $scheme === 'http' => self::isLoopback($uri),
            default => ! in_array($scheme, ['javascript', 'data', 'vbscript', 'file', 'about', 'blob', 'ftp', 'ws', 'wss', 'mailto', 'tel'], true),
        };
    }

    private static function isLoopback(string $uri): bool
    {
        return parse_url($uri, PHP_URL_SCHEME) === 'http' && in_array(parse_url($uri, PHP_URL_HOST), ['localhost', '127.0.0.1', '[::1]'], true);
    }
}
