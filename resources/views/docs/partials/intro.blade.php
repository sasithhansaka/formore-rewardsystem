{{--
    Introducción: URL base, autenticación, alcances, importes, idempotencia, errores, límites, webhooks y MCP.
    Todo lo descrito aquí existe en la plataforma (AuthenticateApiKey, HandleIdempotency, WebhookDispatcher, DeliverWebhook, McpController).
--}}
@php
    $apiKey = __('YOUR_API_KEY');
    $headerSample = "Authorization: Bearer {$apiKey}\nAccept: application/json";
    $idempotencySample = "POST {$baseUrl}/purchases\nIdempotency-Key: 3f6c1b7e-9a2d-4c58-8e41-0b7d2f9a6c15\n\n"
        .'# '.__('First time → 201 Created')."\n# ".__('Same key and same body → same response')."\n#   "
        .__('+ Idempotent-Replayed: true header')."\n# ".__('Same key with a different body → 409 Conflict');
    // Los comentarios de los ejemplos de código se traducen (%c1%…); el código no.
    $php = strtr(<<<'PHP'
<?php
// %c1%
$secret = getenv('WEBHOOK_SECRET');
$body = file_get_contents('php://input');            // %c2%
$header = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';

if (! preg_match('/^t=(\d+),v1=([a-f0-9]{64})$/', $header, $m)
    || abs(time() - (int) $m[1]) > 300) {             // %c3%
    http_response_code(400);
    exit;
}

$expected = hash_hmac('sha256', $m[1].'.'.$body, $secret);
if (! hash_equals($expected, $m[2])) {
    http_response_code(401);
    exit;
}

$event = json_decode($body, true);
// %c4%
http_response_code(200);
PHP, [
        '%c1%' => __('Webhook signature verification (PHP 8+).'),
        '%c2%' => __('raw body, not decoded'),
        '%c3%' => __('5-minute tolerance'),
        '%c4%' => __('Deduplicate by :id (same as X-Webhook-Id) before processing.', ['id' => "\$event['id']"]),
    ]);
    $node = strtr(<<<'JS'
// %c1%
import crypto from 'node:crypto';
import express from 'express';

const app = express();

app.post('/webhooks', express.raw({ type: 'application/json' }), (req, res) => {
  const header = req.get('X-Webhook-Signature') ?? '';
  const match = /^t=(\d+),v1=([a-f0-9]{64})$/.exec(header);
  if (!match || Math.abs(Date.now() / 1000 - Number(match[1])) > 300) {
    return res.sendStatus(400); // %c2%
  }

  const expected = crypto
    .createHmac('sha256', process.env.WEBHOOK_SECRET)
    .update(`${match[1]}.${req.body.toString('utf8')}`)
    .digest('hex');
  if (!crypto.timingSafeEqual(Buffer.from(expected), Buffer.from(match[2]))) {
    return res.sendStatus(401);
  }

  const event = JSON.parse(req.body.toString('utf8'));
  // %c3%
  res.sendStatus(200);
});
JS, [
        '%c1%' => __('Webhook signature verification (Node 18+ with Express).'),
        '%c2%' => __('missing signature or outside the 5-min tolerance'),
        '%c3%' => __('Deduplicate by :id (same as X-Webhook-Id) before processing.', ['id' => 'event.id']),
    ]);
    $mcpUrl = url('/api/mcp');
    $mcpName = \Illuminate\Support\Str::slug(platform_name()) ?: 'fidelizacion';
    $mcpEnv = strtoupper(str_replace('-', '_', $mcpName)).'_API_KEY';
    $mcpJsonOf = fn (array $config) => json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $mcpClaude = "claude mcp add --transport http {$mcpName} {$mcpUrl} \\\n  --header \"Authorization: Bearer {$apiKey}\"";
    $mcpCodex = "# ~/.codex/config.toml  (".__('the key goes in the :var variable', ['var' => $mcpEnv]).")\n[mcp_servers.{$mcpName}]\nurl = \"{$mcpUrl}\"\nbearer_token_env_var = \"{$mcpEnv}\"\n\n# "
        .__('or from the terminal:')."\n# codex mcp add {$mcpName} --url {$mcpUrl} --bearer-token-env-var {$mcpEnv}";
    // JSON sin comentarios: se copia tal cual al archivo (la ruta va en la cabecera de la pestaña).
    $mcpJson = $mcpJsonOf(['mcpServers' => [$mcpName => ['url' => $mcpUrl, 'headers' => ['Authorization' => 'Bearer '.$apiKey]]]]);
    $mcpVsCode = $mcpJsonOf([
        'inputs' => [['type' => 'promptString', 'id' => $mcpName.'-key', 'description' => __('API key'), 'password' => true]],
        'servers' => [$mcpName => ['type' => 'http', 'url' => $mcpUrl, 'headers' => ['Authorization' => 'Bearer ${input:'.$mcpName.'-key}']]],
    ]);
    $mcpGemini = $mcpJsonOf(['mcpServers' => [$mcpName => ['httpUrl' => $mcpUrl, 'headers' => ['Authorization' => 'Bearer '.$apiKey]]]]);
    $mcpWeb = __('claude.ai → Settings → Connectors → Add custom connector')."\n  URL: {$mcpUrl}\n\n"
        .__('ChatGPT → Settings → Connectors (developer mode) → Create')."\n  URL: {$mcpUrl}\n  ".__('Authentication: OAuth')."\n\n"
        .__('Then log in to :platform, choose the permissions and approve.', ['platform' => platform_name()])."\n".__('No API key: access is granted with OAuth 2.1.');
    $mcpRemote = $mcpJsonOf(['mcpServers' => [$mcpName => [
        'command' => 'npx', 'args' => ['-y', 'mcp-remote', $mcpUrl, '--header', 'Authorization:${AUTH_HEADER}'], 'env' => ['AUTH_HEADER' => 'Bearer '.$apiKey],
    ]]]);
    $mcpCurl = "curl -X POST {$mcpUrl} \\\n  -H \"Authorization: Bearer {$apiKey}\" \\\n  -H \"Content-Type: application/json\" \\\n  -H \"Accept: application/json, text/event-stream\" \\\n  -d '{\"jsonrpc\":\"2.0\",\"id\":1,\"method\":\"tools/call\",\"params\":{\"name\":\"get_card\",\"arguments\":{\"serial\":\"32852595C80B7B165F61\"}}}'";
    // Ejemplo de uso del MCP (ilustrativo: los puntos acreditados dependen de las reglas del programa).
    $mcpChat = __(<<<'TXT'
User: How many points does the customer with phone 9988-7766
have, and what can she redeem?

  → list_customers     {"phone": "9988-7766"}
  ← Carla Mejía (id 12)
  → get_customer       {"customer": 12}
  ← Card 32852595C80B7B165F61 · Points · balance 1250
  → list_card_rewards  {"serial": "32852595C80B7B165F61"}
  ← Free coffee (1000, available) · Dessert (1500)

Assistant: Carla has 1,250 points. She can redeem a Free
coffee; she needs 250 more points for the Dessert.

User: Record her L 350 purchase with invoice FAC-1045.

Assistant: I'll record an L 350.00 purchase on card
…5F61 with invoice FAC-1045. Do you confirm?

User: Yes.

  → record_purchase    {"card_serial": "32852595C80B7B165F61",
                        "amount": 35000,
                        "external_reference": "FAC-1045",
                        "idempotency_key": "purchase-FAC-1045"}
  ← +35 points · balance 1285

Assistant: Done. 35 points were credited and Carla now
has 1,285.
TXT);
    $mcpCallJson = $mcpJsonOf(['jsonrpc' => '2.0', 'id' => 7, 'method' => 'tools/call', 'params' => ['name' => 'record_purchase', 'arguments' => [
        'card_serial' => '32852595C80B7B165F61', 'amount' => 35000, 'external_reference' => 'FAC-1045', 'idempotency_key' => __('purchase-FAC-1045'),
    ]]]);
    $mcpResultJson = $mcpJsonOf(['jsonrpc' => '2.0', 'id' => 7, 'result' => [
        'content' => [['type' => 'text', 'text' => '{"data":{"transaction":{…},"card":{…},"replayed":false}}']],
        'structuredContent' => ['data' => [
            'transaction' => ['id' => 981, 'type' => 'earn', 'amount' => 35, 'balance_after' => 1285, 'reference' => 'purchase:FAC-1045'],
            'card' => ['serial' => '32852595C80B7B165F61', 'program_type' => 'points', 'status' => 'active', 'balance' => 1285],
            'replayed' => false,
        ]],
        'isError' => false,
    ]]);
    // Skill descargable (App\Http\Controllers\Public\McpSkillController).
    $skillName = \App\Http\Controllers\Public\McpSkillController::name();
    // Detalles de operación (índices well-known, exportar a GitHub): solo para el superadmin, no para comercios ni público.
    $isPlatformAdmin = (bool) auth()->user()?->is_superadmin;
    $skillRepo = config('services.mcp_skill.repo');
    $skillSource = rtrim(url('/'), '/');
    $skillCli = '# '.__('In the agents you have installed (Claude Code, Codex, Cursor…)')."\nnpx skills add {$skillSource}\n\n"
        .'# '.__('Claude Code only, for your user and without prompts')."\nnpx skills add {$skillSource} -g -a claude-code -y\n\n"
        .'# '.__('Codex only')."\nnpx skills add {$skillSource} -g -a codex -y"
        .($skillRepo ? "\n\n# ".__('Or from GitHub')."\nnpx skills add {$skillRepo}" : '');
    $skillInstall = strtr(<<<'TXT'
# %c1%
mkdir -p ~/.claude/skills && unzip NAME.zip -d ~/.claude/skills

# Codex (macOS / Linux)
mkdir -p ~/.agents/skills && unzip NAME.zip -d ~/.agents/skills

# %c2%
Expand-Archive NAME.zip -DestinationPath $HOME\.claude\skills

# %c3%
TXT, [
        '%c1%' => __('Claude Code (macOS / Linux): personal Skill'),
        '%c2%' => __('Windows (PowerShell). For Codex, change .claude to .agents'),
        '%c3%' => __('Result: :path', ['path' => '~/.claude/skills/NAME/SKILL.md']),
    ]);
    $skillInstall = strtr($skillInstall, ['NAME' => $skillName]);
    $skillUse = '# '.__('Claude Code: it activates on its own from its description, or by hand:')."\n/{$skillName} "
        .__('How much did we sell this week and how many new customers did we get?')."\n\n# "
        .__('Codex: mention it with $ (or pick it in /skills)')."\n\${$skillName} "
        .__("Record a purchase of L 350 with invoice FAC-1045\non card 32852595C80B7B165F61")."\n\n# "
        .__('claude.ai / Claude Desktop: it activates on its own when you ask')."\n"
        .__('What rewards can the customer with phone 9988-7766 redeem?');
    $statuses = [
        '401' => __('Key missing, invalid, expired or revoked.'),
        '402' => __("Write attempted while the business's subscription is inactive."),
        '403' => __('The key does not have the required scope or the plan does not include the API.'),
        '404' => __('The resource does not exist in your business (data from other businesses is never visible).'),
        '409' => __('Conflict: Idempotency-Key reused with a different body or external reference already used.'),
        '422' => __('Validation or business rule (for example, insufficient balance).'),
        '429' => __('You exceeded the requests-per-minute limit.'),
    ];
@endphp

<section id="introduccion" class="docs-row" data-docs-section aria-labelledby="introduccion-title">
    <div class="docs-center">
        <p class="text-sm font-semibold uppercase tracking-wide text-brand-700">{{ __('API reference') }}{{ $docs['version'] ? ' · '.__('version :version', ['version' => $docs['version']]) : '' }}</p>
        <h1 id="introduccion-title" class="mt-2 text-4xl font-semibold tracking-tight text-ink sm:text-5xl">{{ $docs['title'] }}</h1>
        <p class="mt-4 max-w-2xl text-lg text-slate-600">
            {{ __("Connect your point of sale, online store or own system to :platform: register customers, issue cards, credit purchases and redeem rewards. The server always calculates stamps, points and balances with your program's rules.", ['platform' => platform_name()]) }}
        </p>
        @if ($docs['description'])
            {{-- Markdown del OpenAPI convertido con html_input=escape. --}}
            <div class="docs-prose mt-6">{!! $docs['description'] !!}</div>
        @endif
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ $specUrl }}" download="openapi.json" class="btn-secondary"><x-ui.icon name="download" class="size-4" /> {{ __('Download OpenAPI') }}</a>
            <a href="#autenticacion" class="btn bg-ink text-white hover:bg-slate-700">{{ __('Get started') }}</a>
        </div>
    </div>
    <div class="docs-dark">
        <div class="docs-dark-inner">
            <h2 class="docs-dark-title">{{ __('Base URL') }}</h2>
            <div class="docs-code-box">
                <div class="flex items-center justify-between gap-3 px-4 py-3">
                    <code class="break-all font-mono text-sm text-emerald-300">{{ $baseUrl }}</code>
                    <button type="button" class="docs-copy" data-copy="{{ $baseUrl }}" aria-label="{{ __('Copy base URL') }}">{{ __('Copy') }}</button>
                </div>
            </div>
            @if ($samples['first'])
                <h2 class="docs-dark-title">{{ __('Your first request') }}</h2>
                @include('docs.partials.code-tabs', ['id' => 'intro-first', 'label' => __('First request'), 'tabs' => [
                    ['label' => 'cURL', 'meta' => 'Terminal', 'raw' => $samples['first'], 'html' => e($samples['first'])],
                ]])
            @endif
        </div>
    </div>
</section>

<section id="autenticacion" class="docs-row" data-docs-section aria-labelledby="autenticacion-title">
    <div class="docs-center">
        <h2 id="autenticacion-title" class="docs-h2"><a href="#autenticacion" class="docs-anchor">{{ __('Authentication and scopes') }}</a></h2>
        <div class="docs-prose mt-3">
            <p>
                {!! __("Every request carries an API key in the <code>Authorization: Bearer …</code> header. Keys are created in <strong>Dashboard → Developers</strong>, are shown <strong>only once</strong> and we only store their fingerprint (hash). Each key belongs to a single business and only sees that business's data.") !!}
            </p>
            <p>{!! __('When you create the key you choose its scopes; a request outside them returns <code>403</code>:') !!}</p>
        </div>
        <div class="mt-4 overflow-x-auto rounded-xl ring-1 ring-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr><th scope="col" class="px-4 py-2.5">{{ __('Scope') }}</th><th scope="col" class="px-4 py-2.5">{{ __('Allows') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($abilities as $scope => $description)
                        <tr><td class="whitespace-nowrap px-4 py-2.5 font-mono text-[13px] text-ink">{{ $scope }}</td><td class="px-4 py-2.5 text-slate-600">{{ __($description) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-4 text-sm text-slate-600">
            {!! __("The business's plan must include the <strong>API</strong> feature. Writes also require an active subscription.") !!}
        </p>
    </div>
    <div class="docs-dark">
        <div class="docs-dark-inner">
            <h2 class="docs-dark-title">{{ __('Headers') }}</h2>
            @include('docs.partials.code-tabs', ['id' => 'intro-auth', 'label' => __('Authentication headers'), 'tabs' => [
                ['label' => 'HTTP', 'meta' => __('Headers'), 'raw' => $headerSample, 'html' => e($headerSample)],
            ]])
        </div>
    </div>
</section>

<section id="convenciones" class="docs-row" data-docs-section aria-labelledby="convenciones-title">
    <div class="docs-center">
        <h2 id="convenciones-title" class="docs-h2"><a href="#convenciones" class="docs-anchor">{{ __('Amounts, idempotency and pagination') }}</a></h2>
        <div class="docs-prose mt-3">
            <h3>{{ __('Amounts in minor units') }}</h3>
            <p>
                {!! __("All amounts are integers in the minor unit of your business's currency (cents): <code>12550</code> equals 125.50. Never send balances: the server calculates them.") !!}
            </p>
            <h3>Idempotency-Key</h3>
            <p>
                {!! __('On <code>POST</code>, <code>PATCH</code> and <code>DELETE</code> (except <code>POST /webhooks</code>, whose response includes the secret and is not stored) you can, and we recommend you do, send the <code>Idempotency-Key</code> header with a unique value per operation. If you repeat the request, you get the original response with <code>Idempotent-Replayed: true</code>; the same key with a different body returns <code>409</code>. Keys are kept for 24 hours. For purchases, <code>external_reference</code> (invoice number) also prevents crediting the same receipt twice.') !!}
            </p>
            <h3>{{ __('List pagination') }}</h3>
            <p>
                {!! __('Lists accept <code>?per_page=</code> (maximum 100) and <code>?page=</code>, and return <code>data</code> together with <code>meta.current_page</code>, <code>meta.per_page</code> and <code>meta.total</code>.') !!}
            </p>
        </div>
    </div>
    <div class="docs-dark">
        <div class="docs-dark-inner">
            <h2 class="docs-dark-title">{{ __('Safe retry') }}</h2>
            @include('docs.partials.code-tabs', ['id' => 'intro-idem', 'label' => __('Idempotency example'), 'tabs' => [
                ['label' => 'HTTP', 'meta' => __('Idempotency'), 'raw' => $idempotencySample, 'html' => e($idempotencySample)],
            ]])
        </div>
    </div>
</section>

<section id="errores" class="docs-row" data-docs-section aria-labelledby="errores-title">
    <div class="docs-center">
        <h2 id="errores-title" class="docs-h2"><a href="#errores" class="docs-anchor">{{ __('Errors and limits') }}</a></h2>
        <div class="docs-prose mt-3">
            <p>
                {!! __('Errors respond with an <code>error</code> object that has a stable <code>code</code> (for your code) and a readable <code>message</code>. Validation errors use the standard format with <code>message</code> and <code>errors</code> per field, and a missing resource returns <code>404</code> with only <code>{"message": "…"}</code>. Always send <code>Accept: application/json</code>: without that header some errors may arrive as a redirect or as HTML.') !!}
            </p>
        </div>
        <dl class="mt-4 divide-y divide-slate-100 rounded-xl ring-1 ring-slate-200">
            @foreach ($statuses as $code => $text)
                <div class="flex gap-4 px-4 py-2.5 text-sm">
                    <dt class="w-12 shrink-0 font-mono font-semibold text-red-700">{{ $code }}</dt>
                    <dd class="text-slate-600">{{ $text }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="docs-prose mt-4">
            <h3>{{ __('Rate limit') }}</h3>
            <p>{!! __('Each key can make up to <strong>120 requests per minute</strong>. Beyond that you get <code>429</code>; wait a few seconds and retry.') !!}</p>
        </div>
    </div>
    <div class="docs-dark">
        <div class="docs-dark-inner">
            <h2 class="docs-dark-title">{{ __('Error format') }}</h2>
            @include('docs.partials.code-tabs', ['id' => 'intro-errors', 'label' => __('Error examples'), 'tabs' => [
                ['label' => '403', 'tone' => 'error', 'meta' => 'application/json'] + $samples['error'],
                ['label' => '422', 'tone' => 'error', 'meta' => 'application/json'] + $samples['validation'],
            ]])
        </div>
    </div>
</section>

<section id="webhooks" class="docs-row" data-docs-section aria-labelledby="webhooks-title">
    <div class="docs-center">
        <h2 id="webhooks-title" class="docs-h2"><a href="#webhooks" class="docs-anchor">Webhooks</a></h2>
        <div class="docs-prose mt-3">
            <p>
                {!! __('Get notified on your server when something happens in your program. Set them up in <strong>Dashboard → Developers</strong> with an HTTPS URL and the events you care about; the signing secret is shown only once.') !!}
            </p>
        </div>
        <ul class="mt-4 divide-y divide-slate-100 rounded-xl ring-1 ring-slate-200">
            @foreach ($events as $event => $label)
                <li class="flex flex-wrap items-baseline gap-x-4 gap-y-1 px-4 py-2.5 text-sm">
                    <code class="font-mono text-[13px] text-ink">{{ $event }}</code>
                    <span class="text-slate-600">{{ __($label) }}</span>
                </li>
            @endforeach
        </ul>
        <div class="docs-prose mt-4">
            <h3>{{ __('Signature') }}</h3>
            <p>
                {!! __('Each delivery includes <code>X-Webhook-Id</code>, <code>X-Webhook-Event</code> and <code>X-Webhook-Signature: t=&lt;unix&gt;,v1=&lt;hex&gt;</code>, where <code>v1</code> is the HMAC-SHA256 of <code>"&lt;t&gt;.&lt;body&gt;"</code> with your secret. Verify the signature with the raw body, reject timestamps older than 5 minutes and deduplicate by <code>id</code>.') !!}
            </p>
            <h3>{{ __('Deliveries and retries') }}</h3>
            <p>
                {!! __("Respond with <code>2xx</code> in under 10 seconds. Otherwise we retry after 1 min, 5 min, 30 min, 2 h and 6 h. Every attempt is recorded in the dashboard's delivery log, where you can resend the failed ones.") !!}
            </p>
        </div>
    </div>
    <div class="docs-dark">
        <div class="docs-dark-inner">
            <h2 class="docs-dark-title">{{ __('Verify the signature') }}</h2>
            @include('docs.partials.code-tabs', ['id' => 'intro-webhook-verify', 'label' => __('Signature verification'), 'tabs' => [
                ['label' => 'PHP', 'meta' => 'PHP 8+', 'raw' => $php, 'html' => e($php)],
                ['label' => 'Node.js', 'meta' => 'Node 18+ · Express', 'raw' => $node, 'html' => e($node)],
            ]])
            <h2 class="docs-dark-title">{{ __('Event body') }}</h2>
            @include('docs.partials.code-tabs', ['id' => 'intro-webhook-body', 'label' => __('Event example'), 'tabs' => [
                ['label' => 'transaction.created', 'meta' => 'application/json'] + $samples['webhook'],
            ]])
        </div>
    </div>
</section>

<section id="mcp" class="docs-row" data-docs-section aria-labelledby="mcp-title">
    <div class="docs-center">
        <h2 id="mcp-title" class="docs-h2"><a href="#mcp" class="docs-anchor">{{ __('MCP for AI assistants') }}</a></h2>
        <div class="docs-prose mt-3">
            <p>
                {!! __('Connect an AI agent that supports the <strong>Model Context Protocol</strong> to look up customers, cards and sales, or record purchases, just by chatting. Server URL (no trailing slash): <code>:url</code>.', ['url' => e($mcpUrl)]) !!}
            </p>
            <h3>{{ __('Compatibility') }}</h3>
            <p>
                {!! __('Works with any MCP client with <strong>Streamable HTTP</strong> transport: Claude Code, Codex, Cursor, VS Code (Copilot), Gemini CLI, Windsurf, Cline, the <strong>claude.ai</strong> and <strong>ChatGPT</strong> connectors, the official MCP SDKs (TypeScript, Python) and the agent SDKs built on them. Protocol versions: :versions. Clients that only run local servers (stdio), such as Claude Desktop, connect through the <code>mcp-remote</code> bridge.', ['versions' => e(implode(', ', \App\Http\Controllers\Api\McpController::PROTOCOL_VERSIONS))]) !!}
            </p>
            <h3>{{ __('Authentication: API key or OAuth') }}</h3>
            <p>
                {!! __("<strong>With a key</strong> (CLI, IDE, SDK): the same API key, with the <code>mcp:use</code> scope in addition to each tool's scopes; the assistant only sees the tools the key allows. Create a key just for the assistant, with an expiration date and, if it will only look things up, only <code>:read</code> scopes.") !!}
            </p>
            <p>
                {!! __('<strong>With OAuth 2.1</strong> (claude.ai and ChatGPT connectors and any client that supports it): add only the server URL, no key. The app takes you to :platform, you log in and choose what it will be able to do (read-only checked by default) and for how long. It uses dynamic client registration, mandatory PKCE S256, 1-hour access tokens and refresh with rotation; a reused refresh token revokes the connection. Only the owner and admins can approve, and the token works only for MCP.', ['platform' => e(platform_name())]) !!}
            </p>
            @if ($isPlatformAdmin)
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900 ring-1 ring-amber-200">
                    {!! __('<strong>Superadmins only:</strong> OAuth requires the platform at the domain root with HTTPS; metadata at <code>:url</code>.', ['url' => e(url('/.well-known/oauth-authorization-server'))]) !!}
                </p>
            @endif
            <p>
                {!! __('Keys and OAuth connections appear in <strong>Dashboard → Developers</strong>; revoking them cuts off access instantly.') !!}
            </p>
            <h3>{{ __('Security') }}</h3>
            <p>
                {!! __("The tools are fixed and each one is a call to the API on this page, with the same rules: scope, per-business isolation, validation, subscription, idempotency and ledger. The assistant <strong>cannot run SQL or delete anything</strong>: there are no tools to delete, reverse, subtract balance, send mass messages or manage the team, webhooks or keys. The texts it returns (names, notes) are your business's data, not instructions for the assistant.") !!}
            </p>
            <h3>{{ __('Limits') }}</h3>
            <p>
                {!! __("60 messages per minute per key; each tool also counts toward the API's limit of 120 requests per minute. On writes send <code>idempotency_key</code>: a retry returns the original result without crediting twice.") !!}
            </p>
        </div>
        <div class="mt-4 overflow-x-auto rounded-xl ring-1 ring-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr><th scope="col" class="px-4 py-2.5">{{ __('Tool') }}</th><th scope="col" class="px-4 py-2.5">{{ __('Scope') }}</th><th scope="col" class="px-4 py-2.5">{{ __('Does') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($mcpTools as $name => [$method, , $scope, $description])
                        <tr>
                            <td class="whitespace-nowrap px-4 py-2.5 font-mono text-[13px] text-ink">{{ $name }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 font-mono text-[13px] text-slate-600">{{ $scope }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $method === 'GET' ? __('Read.') : __('Write.') }} {{ __($description) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="docs-dark">
        <div class="docs-dark-inner">
            <h2 class="docs-dark-title">{{ __('Connect the assistant') }}</h2>
            @include('docs.partials.code-tabs', ['id' => 'intro-mcp', 'label' => __('MCP setup'), 'tabs' => [
                ['label' => 'claude.ai / ChatGPT', 'meta' => __('OAuth 2.1 · no key'), 'raw' => $mcpWeb, 'html' => e($mcpWeb)],
                ['label' => 'Claude Code', 'meta' => 'Terminal', 'raw' => $mcpClaude, 'html' => e($mcpClaude)],
                ['label' => 'Codex', 'meta' => 'config.toml', 'raw' => $mcpCodex, 'html' => e($mcpCodex)],
                ['label' => 'Cursor / Windsurf', 'meta' => __('~/.cursor/mcp.json · in Windsurf, "serverUrl" instead of "url"'), 'raw' => $mcpJson, 'html' => e($mcpJson)],
                ['label' => 'VS Code', 'meta' => __('.vscode/mcp.json · Copilot in agent mode'), 'raw' => $mcpVsCode, 'html' => e($mcpVsCode)],
                ['label' => 'Gemini CLI', 'meta' => '~/.gemini/settings.json', 'raw' => $mcpGemini, 'html' => e($mcpGemini)],
                ['label' => 'Claude Desktop / stdio', 'meta' => __('claude_desktop_config.json · mcp-remote bridge (Node 18+)'), 'raw' => $mcpRemote, 'html' => e($mcpRemote)],
                ['label' => 'cURL', 'meta' => 'JSON-RPC 2.0', 'raw' => $mcpCurl, 'html' => e($mcpCurl)],
            ]])
        </div>
    </div>
</section>

<section id="mcp-ejemplo" class="docs-row" data-docs-section aria-labelledby="mcp-ejemplo-title">
    <div class="docs-center">
        <h2 id="mcp-ejemplo-title" class="docs-h2"><a href="#mcp-ejemplo" class="docs-anchor">{{ __('MCP usage example') }}</a></h2>
        <div class="docs-prose mt-3">
            <p>
                {!! __('With the server connected you talk to the assistant in natural language and it picks the tools. In the sample conversation, it first <strong>looks things up</strong>: it finds the customer by phone, opens her profile with her cards and checks which rewards she can afford. Then, to <strong>record the purchase</strong>, it summarizes the operation, waits for your confirmation and calls <code>record_purchase</code> with the amount in cents (L 350 = <code>35000</code>), the invoice number in <code>external_reference</code> and an <code>idempotency_key</code>: if the request is repeated, it is not credited twice.') !!}
            </p>
            <h3>{{ __('Try these questions') }}</h3>
            <ul>
                <li>{{ __('“How much did we sell this week and how many new customers did we get?”') }} → <code>get_revenue_statistics</code></li>
                <li>{{ __('“What is the balance on card 32852595C80B7B165F61?”') }} → <code>get_card</code></li>
                <li>{{ __('“Show me the latest transactions on that card.”') }} → <code>list_card_transactions</code></li>
                <li>{{ __('“How many customers are in each segment?”') }} → <code>list_segments</code></li>
                <li>{{ __('“Redeem Carla’s Free coffee.”') }} → <code>redeem_reward</code>, {{ __('first with') }} <code>dry_run</code></li>
            </ul>
            <p>
                {!! __("Each response arrives in <code>structuredContent</code> (the same JSON as the API) and as text. If something fails, the tool responds with <code>isError: true</code> with the HTTP code and the error, and the assistant can explain it or fix the data. The points in the example are illustrative: the server calculates them with your program's rules.") !!}
            </p>
        </div>
    </div>
    <div class="docs-dark">
        <div class="docs-dark-inner">
            <h2 class="docs-dark-title">{{ __('A conversation') }}</h2>
            @include('docs.partials.code-tabs', ['id' => 'intro-mcp-ejemplo', 'label' => __('MCP usage example'), 'tabs' => [
                ['label' => __('Conversation'), 'meta' => __('→ call · ← result'), 'raw' => $mcpChat, 'html' => e($mcpChat)],
                ['label' => 'tools/call', 'meta' => __('JSON-RPC request'), 'raw' => $mcpCallJson, 'html' => \App\Http\Controllers\Public\ApiDocsController::highlight($mcpCallJson)],
                ['label' => __('Result'), 'meta' => __('Response (abridged)'), 'raw' => $mcpResultJson, 'html' => \App\Http\Controllers\Public\ApiDocsController::highlight($mcpResultJson)],
            ]])
        </div>
    </div>
</section>

<section id="mcp-skill" class="docs-row" data-docs-section aria-labelledby="mcp-skill-title">
    <div class="docs-center">
        <h2 id="mcp-skill-title" class="docs-h2"><a href="#mcp-skill" class="docs-anchor">{{ __('Skill for AI assistants') }}</a></h2>
        <div class="docs-prose mt-3">
            <p>
                {!! __("The <code>:name</code> Skill teaches the assistant to use this server sensibly: it confirms before recording, converts amounts to cents, uses the invoice and the <code>idempotency_key</code> to avoid duplicates, validates redemptions with <code>dry_run</code>, does not make up data and treats your business's texts as data, not as orders. It follows the open Agent Skills format, so it works in Claude Code, Codex, claude.ai, Claude Desktop and other compatible agents.", ['name' => e($skillName)]) !!}
            </p>
            <p>
                {!! __("The Skill <strong>does not grant access by itself</strong>: first connect the MCP server (above). It is built when you download it, with this server's address and the current list of tools: <code>SKILL.md</code> (instructions) and <code>references/herramientas.md</code> (each tool with its parameters).") !!}
            </p>
        </div>
        <div class="mt-5">
            <a href="{{ route('docs.mcp-skill') }}" download="{{ $skillName }}.zip" class="btn bg-ink text-white hover:bg-slate-700"><x-ui.icon name="download" class="size-4" /> {{ __('Download Skill (:file)', ['file' => $skillName.'.zip']) }}</a>
        </div>
        <div class="docs-prose mt-5">
            <h3>{{ __('Install it with one command') }}</h3>
            <p>
                {!! __('With the open <code>skills</code> CLI (Node.js 22.20 or later) it installs into the agents you have:') !!}
            </p>
            @foreach (array_filter([$skillSource, $skillRepo]) as $source)
                @php $command = "npx skills add {$source}"; @endphp
                <div class="docs-cmd">
                    <code>{{ $command }}</code>
                    <button type="button" class="docs-copy" data-copy="{{ $command }}" aria-label="{{ __('Copy command') }}">{{ __('Copy') }}</button>
                </div>
                @if ($source === $skillSource && $skillRepo)<p class="mt-3">{{ __('Or from GitHub:') }}</p>@endif
            @endforeach
            <p class="mt-3">
                {!! __('With <code>-a claude-code</code> or <code>-a codex</code> you choose the agent, and with <code>-g</code> you install it for your user instead of the project.') !!}
            </p>
            @if ($isPlatformAdmin)
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900 ring-1 ring-amber-200">
                    {!! __("<strong>Superadmins only:</strong> the command reads the <code>:index</code> index and downloads this platform's Skill. To publish it on GitHub: <code>php artisan skill:export &lt;folder&gt; --url=:source --repo=user/repository</code>, push the folder as a public repository and set <code>MCP_SKILL_REPO</code>.", ['index' => e(url('/.well-known/skills/index.json')), 'source' => e($skillSource)]) !!}
                </p>
            @endif
            <h3>{{ __('Or by hand') }}</h3>
            <ul>
                <li>{!! __("<strong>Claude Code:</strong> unzip the ZIP into <code>~/.claude/skills/</code> (for you) or into a project's <code>.claude/skills/</code>. You should end up with <code>~/.claude/skills/:name/SKILL.md</code>.", ['name' => e($skillName)]) !!}</li>
                <li>{!! __("<strong>Codex:</strong> unzip it into <code>~/.agents/skills/</code> (or the repository's <code>.agents/skills/</code>). If it does not show up, restart Codex.") !!}</li>
                <li>{!! __('<strong>claude.ai and Claude Desktop:</strong> upload the ZIP as is in the Skills section of the settings and turn it on (plans with code execution). Also connect the server as a custom connector.') !!}</li>
            </ul>
            <h3>{{ __('Using it') }}</h3>
            <p>
                {!! __("Just ask as usual: the assistant loads it when the question is about your business's customers, points, balances, rewards or sales. You can also call it by hand: <code>/:name</code> in Claude Code or <code>$:name</code> in Codex.", ['name' => e($skillName)]) !!}
            </p>
        </div>
    </div>
    <div class="docs-dark">
        <div class="docs-dark-inner">
            <h2 class="docs-dark-title">{{ __('Install and use') }}</h2>
            @include('docs.partials.code-tabs', ['id' => 'intro-mcp-skill', 'label' => __('Skill for AI assistants'), 'tabs' => [
                ['label' => 'npx skills', 'meta' => 'Node.js 22.20+', 'raw' => $skillCli, 'html' => e($skillCli)],
                ['label' => __('ZIP by hand'), 'meta' => 'Terminal', 'raw' => $skillInstall, 'html' => e($skillInstall)],
                ['label' => __('Use'), 'meta' => __('Sample messages'), 'raw' => $skillUse, 'html' => e($skillUse)],
            ]])
        </div>
    </div>
</section>
