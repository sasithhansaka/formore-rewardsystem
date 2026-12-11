<?php

namespace App\Localization;

use Anthropic\Client;
use App\Assistant\HelpAssistant;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Psr7\Request as Psr7Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Traducción automática del inglés para el editor de idiomas, con dos motores:
 *  - google: Google Translate gratuito (translate.googleapis.com, sin clave), como en Tokio. No es un servicio oficial:
 *    Google puede bloquear algunos servidores.
 *  - ai: el proveedor del Asistente IA (Claude u OpenAI) con la clave y el modelo de Superadmin › Configuración.
 *
 * Antes de enviar cada texto protege lo que no se traduce —marcadores (:name), etiquetas HTML, entidades y variables
 * entre llaves— con fichas {0}, {1}…, y traduce por separado cada forma de un plural (|). Lo que vuelve sin sus
 * marcadores se descarta (null) para no guardar un texto roto.
 */
class AutoTranslator
{
    public const GOOGLE_URL = 'https://translate.googleapis.com/translate_a/single';

    /** Tope de caracteres por petición a Google (van en la URL) y de textos por petición a la IA. */
    private const GOOGLE_CHARS = 1800;

    private const AI_UNITS = 40;

    /** Motores disponibles: clave => nombre visible. La IA solo si su proveedor tiene clave guardada. */
    public static function engines(): array
    {
        $engines = ['google' => __('Google Translate (free)')];
        if (platform_setting(HelpAssistant::provider().'_api_key')) {
            $engines['ai'] = HelpAssistant::PROVIDERS[HelpAssistant::provider()];
        }

        return $engines;
    }

    /** El motor sugerido: Google (gratis, como en Tokio); la IA se elige en el editor si está configurada. */
    public static function defaultEngine(): string
    {
        return 'google';
    }

    /**
     * @param  string[]  $texts  textos en inglés (las claves de lang/es.json)
     * @return array<string, string|null> texto => traducción, o null si no se pudo
     *
     * @throws RuntimeException si el servicio no responde (sin conexión, sin clave o demasiadas peticiones)
     */
    public static function translate(array $texts, string $locale, string $engine = 'google'): array
    {
        // Cada texto se parte en unidades (las formas del plural) con sus espacios de los extremos y sus fichas.
        $units = [];
        $plan = [];
        foreach (array_values(array_unique($texts)) as $text) {
            foreach (explode('|', $text) as $part) {
                preg_match('/^(\s*)(.*?)(\s*)$/s', $part, $m);
                [$protected, $tokens] = self::protect($m[2]);
                $plan[$text][] = ['lead' => $m[1], 'trail' => $m[3], 'tokens' => $tokens, 'unit' => $protected === '' ? null : count($units)];
                if ($protected !== '') {
                    $units[] = $protected;
                }
            }
        }

        $translated = $engine === 'ai' && isset(self::engines()['ai'])
            ? self::withAi($units, $locale)
            : self::withGoogle($units, self::googleTarget($locale));

        $results = [];
        foreach ($plan as $text => $parts) {
            $pieces = [];
            foreach ($parts as $part) {
                $value = $part['unit'] === null ? '' : ($translated[$part['unit']] ?? null);
                if ($value === null) {
                    $pieces = null;
                    break;
                }
                $pieces[] = $part['lead'].self::restore(trim($value), $part['tokens']).$part['trail'];
            }
            $value = $pieces === null ? null : implode('|', $pieces);
            $results[$text] = $value !== null && trim($value) !== '' && Languages::problem($text, $value) === null ? $value : null;
        }

        return $results;
    }

    /** Código de Google: pt_BR → pt; zh_CN, zh_TW y pt_PT conservan la región (zh-CN…). */
    public static function googleTarget(string $locale): string
    {
        return in_array($locale, ['zh_CN', 'zh_TW', 'pt_PT'], true) ? str_replace('_', '-', $locale) : strtok($locale, '_');
    }

    /** Marcadores, etiquetas, entidades y {variables} → {0}, {1}…; devuelve [texto, fichas]. */
    private static function protect(string $text): array
    {
        $tokens = [];
        $protected = preg_replace_callback('/<[^>]+>|&[#a-z0-9]+;|\{[^}]*\}|(?<![\w:]):[A-Za-z_]+/i', function ($match) use (&$tokens) {
            $tokens[] = $match[0];

            return '{'.(count($tokens) - 1).'}';
        }, $text);

        return [$protected, $tokens];
    }

    private static function restore(string $text, array $tokens): string
    {
        return preg_replace_callback('/\{\s*(\d+)\s*\}/', fn ($m) => $tokens[(int) $m[1]] ?? $m[0], $text);
    }

    // ─── Google Translate ─────────────────────────────────────────────

    /** Las unidades de una línea van juntas (una por línea); si el lote vuelve desalineado, de a una. */
    private static function withGoogle(array $units, string $target): array
    {
        $out = [];
        $batch = [];
        $length = 0;
        $flush = function () use (&$batch, &$length, &$out, $target) {
            if (! $batch) {
                return;
            }
            $lines = explode("\n", self::google(implode("\n", $batch), $target));
            if (count($lines) === count($batch)) {
                foreach (array_keys($batch) as $i => $index) {
                    $out[$index] = $lines[$i];
                }
            } else {
                foreach ($batch as $index => $unit) {
                    $out[$index] = self::google($unit, $target);
                }
            }
            $batch = [];
            $length = 0;
        };

        foreach ($units as $index => $unit) {
            if (str_contains($unit, "\n")) {
                $out[$index] = self::google($unit, $target);

                continue;
            }
            if ($length + strlen($unit) > self::GOOGLE_CHARS) {
                $flush();
            }
            $batch[$index] = $unit;
            $length += strlen($unit) + 1;
        }
        $flush();

        return $out;
    }

    private static function google(string $text, string $target): string
    {
        try {
            $response = Http::timeout(15)->get(self::GOOGLE_URL, [
                'client' => 'gtx', 'dt' => 't', 'ie' => 'UTF-8', 'oe' => 'UTF-8', 'sl' => 'en', 'tl' => $target, 'q' => $text,
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException(__('Google Translate did not respond. Check the server’s internet connection and try again.'), 0, $e);
        }
        if (! $response->successful() || ! is_array($response->json(0))) {
            throw new RuntimeException($response->status() === 429
                ? __('Google Translate is not accepting requests from this server right now. Try again later or use the AI engine.')
                : __('Google Translate did not respond. Check the server’s internet connection and try again.'));
        }

        return collect($response->json(0))->map(fn ($segment) => is_array($segment) ? (string) ($segment[0] ?? '') : '')->implode('');
    }

    // ─── Claude u OpenAI (proveedor del Asistente IA) ────────────────

    /** Hasta 40 unidades por petición, con su número; la respuesta es JSON {translations: [{id, text}]}. */
    private static function withAi(array $units, string $locale): array
    {
        $out = [];
        foreach (array_chunk($units, self::AI_UNITS, true) as $chunk) {
            $items = array_map(fn ($id, $text) => ['id' => $id, 'text' => $text], array_keys($chunk), $chunk);
            $answer = HelpAssistant::provider() === 'openai' ? self::openAi($items, $locale) : self::claude($items, $locale);
            foreach ($answer['translations'] ?? [] as $row) {
                if (isset($row['id'], $row['text']) && array_key_exists((int) $row['id'], $chunk) && is_string($row['text'])) {
                    $out[(int) $row['id']] = $row['text'];
                }
            }
        }

        return $out;
    }

    private static function instructions(string $locale): string
    {
        $name = available_locales()[$locale] ?? Languages::custom()[$locale] ?? $locale;

        return "You translate the user interface of Fidelia, a loyalty program platform (stamp and points cards, rewards, "
            ."coupons, Apple Wallet and Google Wallet passes, businesses and their customers), from English into {$name} "
            ."(locale code {$locale}). Each item is a short interface text: a button, label, menu entry, message or help text. "
            ."Write natural, concise interface wording a native speaker expects, keeping the tone and capitalization style of "
            ."the source. Keep every token such as {0} or {1} exactly as it is, once each, where it fits in the sentence; never "
            ."translate, renumber or remove them. Keep product names (Fidelia, Apple Wallet, Google Wallet, PayPal, WhatsApp, "
            ."Claude, ChatGPT) and technical terms such as API, QR, CSV, JSON, URL and HTTPS as they are. Translate every item "
            .'and return each translation with its id.';
    }

    /** Esquema de la respuesta: la lista de traducciones con el id de cada texto. */
    private const SCHEMA = [
        'type' => 'object',
        'properties' => [
            'translations' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => ['id' => ['type' => 'integer'], 'text' => ['type' => 'string']],
                    'required' => ['id', 'text'],
                    'additionalProperties' => false,
                ],
            ],
        ],
        'required' => ['translations'],
        'additionalProperties' => false,
    ];

    private static function claude(array $items, string $locale): array
    {
        try {
            $client = new Client(
                apiKey: Crypt::decryptString((string) platform_setting('anthropic_api_key')),
                requestOptions: ['transporter' => new Guzzle(['timeout' => 120]), 'maxRetries' => 2],
            );
            $message = $client->beta->messages->create(
                maxTokens: 16000,
                model: HelpAssistant::model('anthropic'),
                system: self::instructions($locale),
                messages: [['role' => 'user', 'content' => json_encode(['items' => $items], JSON_UNESCAPED_UNICODE)]],
                outputConfig: ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => self::SCHEMA]],
                // Si un filtro de seguridad rechaza la petición, la API la reintenta sola con otro modelo.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (\Throwable $e) {
            report($e);

            throw new RuntimeException(__('Claude did not answer. Check the API key in Superadmin › Settings › AI Assistant and try again.'), 0, $e);
        }
        if ($message->stopReason === 'refusal') {
            return [];
        }
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                return json_decode($block->text, true) ?: [];
            }
        }

        return [];
    }

    private static function openAi(array $items, string $locale): array
    {
        $body = [
            'model' => HelpAssistant::model('openai'),
            'messages' => [
                ['role' => 'system', 'content' => self::instructions($locale)],
                ['role' => 'user', 'content' => json_encode(['items' => $items], JSON_UNESCAPED_UNICODE)],
            ],
            'response_format' => ['type' => 'json_schema', 'json_schema' => ['name' => 'translations', 'strict' => true, 'schema' => self::SCHEMA]],
        ];
        // Los modelos GPT-5 razonan por defecto; para traducir textos cortos basta con poco y responde más rápido.
        if (str_starts_with($body['model'], 'gpt-5')) {
            $body['reasoning_effort'] = 'low';
        }
        try {
            $response = (new Guzzle(['timeout' => 120, 'http_errors' => false]))->sendRequest(new Psr7Request('POST', 'https://api.openai.com/v1/chat/completions', [
                'Authorization' => 'Bearer '.Crypt::decryptString((string) platform_setting('openai_api_key')),
                'Content-Type' => 'application/json',
            ], json_encode($body)));
        } catch (\Throwable $e) {
            throw new RuntimeException(__('ChatGPT did not answer. Check the server’s internet connection and try again.'), 0, $e);
        }
        $data = json_decode((string) $response->getBody(), true);
        if ($response->getStatusCode() >= 400) {
            report(new RuntimeException('OpenAI '.$response->getStatusCode().': '.($data['error']['message'] ?? 'no answer')));

            throw new RuntimeException(__('ChatGPT did not answer. Check the API key in Superadmin › Settings › AI Assistant and try again.'));
        }

        return json_decode((string) ($data['choices'][0]['message']['content'] ?? ''), true) ?: [];
    }
}
