<?php

namespace App\Assistant;

use Anthropic\Client;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Support\Guides;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Psr7\Request as Psr7Request;
use Illuminate\Support\Facades\Crypt;
use Psr\Http\Client\ClientInterface;

/**
 * Asistente del panel y de la app: Claude (API de Anthropic) u OpenAI, según el proveedor activo que elige el
 * superadministrador en Plataforma › Configuración. Resuelve dudas de uso con las guías públicas de /documentacion y da
 * ideas para el programa del negocio. Solo lee y aconseja; no cambia nada en la cuenta. La clave la guarda el
 * superadministrador en Plataforma › Configuración.
 *
 * Caché e historial: las instrucciones + guías van en un bloque de sistema fijo y en caché; los datos del negocio se
 * congelan al iniciar la conversación y el historial se reenvía tal como volvió de la API (solo se agrega al final),
 * así los bloques de razonamiento siguen siendo válidos turno a turno.
 */
class HelpAssistant
{
    public const MODEL = 'claude-opus-5-5';

    /** Proveedores disponibles: clave => nombre visible. */
    public const PROVIDERS = ['anthropic' => 'Claude (Anthropic)', 'openai' => 'ChatGPT (OpenAI)'];

    /** Modelo de OpenAI si el superadmin no elige otro en Configuración. */
    public const OPENAI_MODEL = 'gpt-5-mini';

    /** Modelos que se pueden elegir en Configuración, por proveedor (id => nombre visible). El primero es el predeterminado. */
    public const MODELS = [
        'anthropic' => [
            'claude-opus-5-5' => 'Claude Opus 5.5 (recommended)',
            'claude-sonnet-5-5' => 'Claude Sonnet 5.5',
            'claude-haiku-5-5' => 'Claude Haiku 5.5 (fastest)',
            'claude-fable-5-2' => 'Claude Fable 5.2',
        ],
        'openai' => [
            'gpt-5-mini' => 'GPT-5 mini (recommended)',
            'gpt-5' => 'GPT-5',
            'gpt-5-nano' => 'GPT-5 nano (fastest)',
            'gpt-4.1' => 'GPT-4.1',
            'gpt-4.1-mini' => 'GPT-4.1 mini',
            'gpt-4o-mini' => 'GPT-4o mini',
        ],
    ];

    /** Modelo elegido para un proveedor (si no hay uno válido guardado, el predeterminado). */
    public static function model(string $provider): string
    {
        $chosen = (string) platform_setting($provider.'_model');

        return isset(self::MODELS[$provider][$chosen]) ? $chosen : array_key_first(self::MODELS[$provider]);
    }

    /** Preguntas por conversación; después se empieza otra (limita el costo de reenviar el historial). */
    public const MAX_TURNS = 10;

    public function __construct(private ?ClientInterface $http = null) {}

    public static function available(): bool
    {
        // Demo pública (APP_DEMO): siempre visible y con respuestas simuladas, sin clave ni costo.
        return self::demo() || ((bool) platform_setting('ai_enabled') && (bool) platform_setting(self::provider().'_api_key'));
    }

    /** Demo pública: el asistente simula la respuesta y nunca llama a Claude ni a OpenAI. */
    public static function demo(): bool
    {
        return (bool) config('app.demo');
    }

    /** Proveedor activo: anthropic (por defecto) u openai. */
    public static function provider(): string
    {
        $provider = (string) platform_setting('ai_provider', 'anthropic');

        return isset(self::PROVIDERS[$provider]) ? $provider : 'anthropic';
    }

    /** Texto de un mensaje del historial: Claude guarda bloques (texto, razonamiento); OpenAI, texto plano. */
    public static function plainText(mixed $content): string
    {
        return is_string($content) ? $content
            : collect($content)->where('type', 'text')->pluck('text')->join("\n\n");
    }

    /**
     * @param  list<array{role: string, content: mixed}>  $messages  historial completo; el último es la pregunta
     * @return array{content: list<array<string, mixed>>, text: string, refused: bool}
     */
    public function reply(string $context, array $messages): array
    {
        if (self::demo()) {
            return $this->simulated($messages);
        }
        if (self::provider() === 'openai') {
            return $this->replyWithOpenAi($context, $messages);
        }

        $client = new Client(
            apiKey: Crypt::decryptString((string) platform_setting('anthropic_api_key')),
            requestOptions: ['transporter' => $this->http ?? new Guzzle(['timeout' => 120]), 'maxRetries' => 1],
        );

        $message = $client->beta->messages->create(
            maxTokens: 16000,
            messages: $messages,
            model: self::model('anthropic'),
            cacheControl: ['type' => 'ephemeral'], // también cachea el historial que crece
            system: [
                ['type' => 'text', 'text' => $this->instructions(), 'cacheControl' => ['type' => 'ephemeral']],
                ['type' => 'text', 'text' => $context],
            ],
            outputConfig: ['effort' => 'low'],
            // Si un filtro de seguridad rechaza la pregunta, la API reintenta sola con otro modelo.
            fallbacks: 'default',
            betas: ['server-side-fallback-2026-07-01'],
        );

        if ($message->stopReason === 'refusal') {
            return ['content' => [], 'text' => '', 'refused' => true];
        }
        // Bloques tal cual (texto, razonamiento, cambio de modelo) para reenviarlos sin tocar en el siguiente turno.
        $content = array_map(fn ($block) => array_filter(json_decode(json_encode($block), true), fn ($v) => $v !== null), $message->content);
        $text = implode("\n\n", array_column(array_filter($content, fn ($b) => $b['type'] === 'text'), 'text'));

        return ['content' => $content, 'text' => $text, 'refused' => false];
    }

    /**
     * OpenAI (Chat Completions): instrucciones + datos del negocio como mensaje de sistema y el historial en texto
     * (si la conversación empezó con Claude, sus bloques se pasan a texto).
     *
     * @param  list<array{role: string, content: mixed}>  $messages
     * @return array{content: string, text: string, refused: bool}
     */
    private function replyWithOpenAi(string $context, array $messages): array
    {
        $body = [
            'model' => self::model('openai'),
            'messages' => [
                ['role' => 'system', 'content' => $this->instructions()."\n\n".$context],
                ...array_map(fn ($m) => ['role' => $m['role'], 'content' => self::plainText($m['content'])], $messages),
            ],
        ];
        $response = ($this->http ?? new Guzzle(['timeout' => 120]))->sendRequest(new Psr7Request('POST', 'https://api.openai.com/v1/chat/completions', [
            'Authorization' => 'Bearer '.Crypt::decryptString((string) platform_setting('openai_api_key')),
            'Content-Type' => 'application/json',
        ], json_encode($body)));
        $data = json_decode((string) $response->getBody(), true);
        $message = $data['choices'][0]['message'] ?? null;
        if ($response->getStatusCode() >= 400 || ! is_array($message)) {
            throw new AssistantUnavailable('OpenAI '.$response->getStatusCode().': '.($data['error']['message'] ?? 'no answer'));
        }
        if (! empty($message['refusal'])) {
            return ['content' => '', 'text' => '', 'refused' => true];
        }
        $text = trim((string) ($message['content'] ?? ''));

        return ['content' => $text, 'text' => $text, 'refused' => false];
    }

    /**
     * Demo pública: aviso + las 3 guías cuyo título o resumen comparten más palabras con la pregunta (sin llamar a la API).
     *
     * @param  list<array{role: string, content: mixed}>  $messages
     * @return array{content: string, text: string, refused: bool}
     */
    private function simulated(array $messages): array
    {
        // Sin acentos y por raíz (5 letras): «cupón» encuentra «Cupones», «rewards» encuentra «reward».
        $plain = fn (string $s) => strtolower(\Illuminate\Support\Str::ascii($s));
        $words = collect(preg_split('/\W+/', $plain(self::plainText(end($messages)['content']))) ?: [])
            ->filter(fn ($w) => strlen($w) >= 4)->map(fn ($w) => substr($w, 0, 5))->unique();
        $guides = collect(Guides::all())->map(fn (array $g, string $slug) => [
            'link' => '- ['.$g['title'].']('.route('guides.show', $slug).')',
            // El título pesa el doble que el resumen (así «cupón» lleva a «Cupones…» antes que a una guía que lo menciona).
            'score' => $words->sum(fn ($w) => 2 * str_contains($plain($g['title']), $w) + str_contains($plain($g['intro']), $w)),
        ])->sortByDesc('score')->take(3);
        $text = implode("\n\n", [
            '**'.__('Demo mode: simulated answer.').'** '.__('In the demo no question is sent to the AI. In your installation the assistant answers with Claude or ChatGPT using the documentation and a summary of the business.'),
            __('These guides explain it step by step:'),
            $guides->pluck('link')->join("\n"),
        ]);

        return ['content' => $text, 'text' => $text, 'refused' => false];
    }

    /** Resumen del negocio al iniciar la conversación (no cambia mientras dure, para no romper la caché). */
    public function context(Tenant $tenant, string $role): string
    {
        $programs = LoyaltyProgram::with('rewards')->orderBy('name')->get()->map(fn (LoyaltyProgram $p) => sprintf(
            '- %s (%s, %s)%s', $p->name, $p->engine()->label(), $p->status,
            $p->rewards->isNotEmpty() ? '; rewards: '.$p->rewards->pluck('name')->take(8)->join(', ') : '',
        ))->join("\n") ?: '- No programs yet.';

        // Instrucciones para el modelo (no las lee una persona): en inglés, sin __().
        return implode("\n", [
            'Details of the business you are talking to (summary as of '.now($tenant->timezone)->format('Y-m-d').'):',
            "Name: {$tenant->name}. Country: {$tenant->country}. Currency: {$tenant->currency}. Plan: ".($tenant->subscription?->plan?->name ?? 'no plan').'.',
            "Role of the person asking: {$role}.",
            'Registered customers: '.$tenant->customers()->whereNull('anonymized_at')->count().'. Branches: '.$tenant->branches()->count().'.',
            'Programs:',
            $programs,
        ]);
    }

    private function instructions(): string
    {
        // Guías en el idioma del usuario: así los nombres de menús y botones coinciden con su pantalla.
        $docs = collect(Guides::all())->map(fn (array $g, string $slug) => implode("\n", array_filter([
            '## '.__($g['title']),
            'Link: '.route('guides.show', $slug),
            __($g['intro']),
            collect($g['steps'])->map(fn ($s, $i) => ($i + 1).'. '.__($s))->join("\n"),
            isset($g['note']) ? 'Note: '.__($g['note']) : null,
        ])))->join("\n\n");
        $support = platform_setting('support_email', config('mail.from.address'));
        $language = available_locales()[app()->getLocale()] ?? app()->getLocale();

        return <<<TXT
        You are the help assistant of {$this->platform()}, a platform for creating digital loyalty cards (stamps, points, cashback, memberships, coupons and more) that customers save in Apple Wallet and Google Wallet. You are talking with the team of a business inside its dashboard.

        How to answer:
        - Answer in the user's language: {$language} (the language of their interface), unless they write to you in another language. In Spanish, use the informal «tú». Be clear and brief: a few sentences or a numbered list of steps. Go longer only if asked.
        - For how-to questions, rely only on the documentation below and name menus and buttons exactly as they appear there. If something is not covered, say so and suggest contacting support ({$support}). Do not invent features, menus, prices or timeframes.
        - When a guide applies, link to it in Markdown format with its link, for example [Create a coupon](URL).
        - You can also suggest ideas for rewards, campaigns, message texts or rules, tailored to the business details provided at the end. Make clear what is a suggestion and what the platform does.
        - You cannot make changes to the account: explain where to make them.
        - Never ask for or repeat passwords, tokens, keys or bank card details.

        # {$this->platform()} documentation

        {$docs}
        TXT;
    }

    private function platform(): string
    {
        return platform_name();
    }
}
