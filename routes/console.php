<?php

use App\Jobs\RunAutomation;
use App\Loyalty\LoyaltyService;
use App\Mail\SubscriptionReminder;
use App\Marketing\AutomationEngine;
use App\Marketing\CampaignService;
use App\Marketing\RfmService;
use App\Models\AutomationExecution;
use App\Models\Campaign;
use App\Models\LoyaltyCard;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Seo\CanonicalUrl;
use App\Wallet\AppleWallet;
use App\Wallet\GoogleWallet;
use App\Wallet\WalletSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('platform:create-admin {email} {--name=}', function (string $email) {
    if (User::withoutGlobalScopes()->where('email', Str::lower($email))->exists()) {
        $this->error(__('A user with that email already exists.'));

        return 1;
    }
    $password = $this->secret(__('Password (empty = generate a random one)')) ?: Str::password(20);
    $user = new User(['name' => $this->option('name') ?: __('Administrator'), 'email' => Str::lower($email), 'password' => $password, 'is_active' => true]);
    $user->is_superadmin = true;
    $user->save();
    audit('platform.superadmin_created', $user, ['email' => $user->email]);
    $this->info(__('Superadmin created: :email', ['email' => $user->email]));
    $this->line(__('Password: :password  ← save it now and turn on two-step verification.', ['password' => $password]));
})->purpose(__('Creates a platform superadmin'));

Artisan::command('rfm:calculate {--tenant=}', function (RfmService $rfm) {
    Tenant::with('subscription.plan')->when($this->option('tenant'), fn ($q, $id) => $q->whereKey($id))->get()
        ->filter(fn (Tenant $t) => $t->hasFeature('rfm'))
        ->each(fn (Tenant $t) => $this->line("{$t->name}: ".json_encode($rfm->calculate($t))));
})->purpose(__('Recalculates the RFM segments'));

Artisan::command('loyalty:expire', function (LoyaltyService $loyalty) {
    $expired = 0;
    // 1) Tarjetas con fecha de vencimiento (cupones, regalos, paquetes, membresías).
    LoyaltyCard::withoutGlobalScopes()->with('program.tenant.subscription')->where('status', 'active')->whereNotNull('expires_at')
        ->where('expires_at', '<', now())->chunkById(200, function ($cards) use ($loyalty, &$expired) {
            foreach ($cards as $card) {
                $loyalty->expire($card, __('Card expiration', [], $card->program->tenant?->locale), markExpired: true);
                $expired++;
            }
        });
    // 2) Saldos por inactividad (sellos, puntos y cashback con expiration_days > 0).
    LoyaltyCard::withoutGlobalScopes()->with('program.tenant.subscription')->where('status', 'active')->where('balance', '>', 0)
        ->whereHas('program', fn ($q) => $q->withoutGlobalScopes()->whereIn('type', ['stamps', 'points', 'cashback']))
        ->chunkById(500, function ($cards) use ($loyalty, &$expired) {
            foreach ($cards as $card) {
                $days = (int) $card->program->cfg('expiration_days');
                if ($days > 0 && $card->last_activity_at && $card->last_activity_at->lt(now()->subDays($days))) {
                    $loyalty->expire($card, __('Expired after :days days without activity', ['days' => $days], $card->program->tenant?->locale));
                    $expired++;
                }
            }
        });
    $this->info(__('Cards processed: :count', ['count' => $expired]));
})->purpose(__('Expires cards and balances according to each program’s rules'));

Artisan::command('loyalty:reconcile', function (LoyaltyService $loyalty) {
    $bad = 0;
    LoyaltyCard::withoutGlobalScopes()->chunkById(1000, function ($cards) use ($loyalty, &$bad) {
        foreach ($cards as $card) {
            $r = $loyalty->reconcile($card);
            if (! $r['ok']) {
                $bad++;
                $this->error(__('Card :id: cache :cached ≠ ledger :ledger', ['id' => $card->id, 'cached' => $r['cached'], 'ledger' => $r['ledger']]));
                logger()->critical('loyalty.reconcile_mismatch', $r);
            }
        }
    });
    $bad ? $this->error(__(':count differences', ['count' => $bad])) : $this->info(__('Balances reconciled: no differences.'));

    return $bad ? 1 : 0;
})->purpose(__('Checks that the cached balance matches the ledger'));

Artisan::command('automations:run', function (AutomationEngine $engine) {
    $this->line(json_encode($engine->runTimeTriggers()));
    // Recuperación: ejecuciones programadas cuyo trabajo de cola se perdió.
    AutomationExecution::withoutGlobalScopes()->where('status', 'scheduled')->where('scheduled_for', '<', now()->subMinutes(10))
        ->limit(1000)->pluck('id')->each(fn ($id) => RunAutomation::dispatch($id));
})->purpose(__('Triggers time-based automations: birthdays, inactivity and expiring balances'));

Artisan::command('campaigns:dispatch', function (CampaignService $campaigns) {
    Campaign::withoutGlobalScopes()->with('tenant')->where('status', 'scheduled')->where('scheduled_at', '<=', now())->get()
        ->each(fn (Campaign $c) => $this->line(__(':name: :count recipients', ['name' => $c->name, 'count' => $campaigns->launch($c)])));
})->purpose(__('Launches the scheduled campaigns'));

Artisan::command('subscriptions:check', function () {
    $done = 0;
    // «Cancelar mi plan»: al terminar el periodo pagado pasa a cancelada (solo lectura), sin los días de gracia.
    Subscription::withoutGlobalScopes()->where('status', 'active')->whereNotNull('canceled_at')->where('current_period_end', '<', now())->get()
        ->each(function (Subscription $s) use (&$done) {
            $changed = Subscription::withoutGlobalScopes()->whereKey($s->id)->where('status', 'active')->whereNotNull('canceled_at')->where('current_period_end', '<', now())
                ->update(['status' => 'canceled', 'suspended_at' => now(), 'suspended_reason' => 'canceled']);
            if ($changed) {
                $done++;
                audit('subscription.canceled_at_period_end', $s, [], $s->tenant_id);
            }
        });
    $trials = Subscription::withoutGlobalScopes()->where('status', 'trial')->whereNotNull('trial_ends_at')->where('trial_ends_at', '<', now())->get();
    $overdue = Subscription::withoutGlobalScopes()->where('status', 'active')->whereNotNull('current_period_end')->where('current_period_end', '<', now()->subDays(3))->get();
    $trials->merge($overdue)->each(function (Subscription $s) use (&$done) {
        $reason = $s->status === 'trial' ? 'trial_ended' : 'payment_overdue';
        // Update condicionado: si un pago de PayPal lo activó o extendió entre la consulta y aquí, no se suspende.
        $changed = Subscription::withoutGlobalScopes()->whereKey($s->id)->where('status', $s->status)
            ->when($reason === 'trial_ended', fn ($q) => $q->where('trial_ends_at', '<', now()), fn ($q) => $q->where('current_period_end', '<', now()->subDays(3)))
            ->update(['status' => 'suspended', 'suspended_at' => now(), 'suspended_reason' => $reason]);
        if ($changed) {
            $done++;
            audit('subscription.suspended_automatically', $s, ['reason' => $reason], $s->tenant_id);
        }
    });
    $this->info(__('Suspended: :count', ['count' => $done]));
})->purpose(__('Suspends expired trials and unpaid subscriptions and closes canceled plans at the end of their period (data is kept)'));

// Correos a los propietarios: la prueba termina (3 y 1 día), el periodo pagado vence (7 y 1 día) y la cuenta pasó a solo
// lectura. Uno por tipo y periodo: subscriptions.reminders_sent guarda a qué fecha se refería cada aviso enviado.
Artisan::command('subscriptions:remind', function () {
    $billingUrl = CanonicalUrl::run(fn () => route('app.billing')); // con APP_URL (y su subcarpeta), no con el host de la petición
    $sent = 0;
    Subscription::withoutGlobalScopes()->with(['tenant', 'plan'])->whereIn('status', ['trial', 'active', 'suspended', 'canceled'])
        ->whereHas('tenant', fn ($q) => $q->whereNull('parent_tenant_id')) // las subcuentas las cubre su agencia
        ->lazyById(200)->each(function (Subscription $s) use ($billingUrl, &$sent) {
            $tz = $s->tenant->timezone;
            $daysTo = fn ($end) => (int) CarbonImmutable::now($tz)->startOfDay()->diffInDays(CarbonImmutable::parse($end)->timezone($tz)->startOfDay());
            $kind = $ref = null;
            $days = 0;
            if ($s->status === 'trial' && $s->trial_ends_at?->isFuture()) {
                $days = $daysTo($s->trial_ends_at);
                [$kind, $ref] = [$days <= 1 ? 'trial_1' : ($days <= 3 ? 'trial_3' : null), $s->trial_ends_at];
            } elseif ($s->status === 'active' && ! $s->canceled_at && $s->current_period_end?->isFuture()) {
                $days = $daysTo($s->current_period_end);
                [$kind, $ref] = [$days <= 1 ? 'paid_1' : ($days <= 7 ? 'paid_7' : null), $s->current_period_end];
            } elseif (in_array($s->status, ['suspended', 'canceled'], true) && in_array($s->suspended_reason, ['trial_ended', 'payment_overdue', 'canceled'], true)
                && $s->suspended_at?->gte(now()->subDays(7))) {
                [$kind, $ref] = ['read_only', $s->suspended_at]; // solo recientes: no se escribe a cuentas suspendidas hace meses
            }
            if (! $kind || ($s->reminders_sent[$kind] ?? null) === $ref->toIso8601String()) {
                return;
            }
            $to = User::withoutGlobalScopes()->where('tenant_id', $s->tenant_id)->where('role', 'owner')->where('is_active', true)->pluck('email')->all()
                ?: array_filter([$s->tenant->email]);
            if (! $to) {
                return;
            }
            try {
                Mail::to($to)->locale($s->tenant->locale)->send(new SubscriptionReminder($s, $kind, $days, $billingUrl));
            } catch (\Throwable $e) {
                report($e);

                return; // se reintenta en la próxima corrida
            }
            $s->forceFill(['reminders_sent' => [$kind => $ref->toIso8601String()] + ($s->reminders_sent ?? [])])->save();
            $sent++;
        });
    $this->info(__('Reminders sent: :count', ['count' => $sent]));
})->purpose(__('Emails owners before the trial or paid period ends and when the account becomes read-only'));

// Pagos de PayPal cobrados que no se confirmaron en línea (corte de conexión, revisión de PayPal): se vuelven a consultar.
Artisan::command('paypal:reconcile', function () {
    // Con credenciales basta (aunque el cobro se haya apagado): lo ya cobrado se sigue confirmando.
    if (! \App\Billing\PayPal::configured()) {
        return $this->info(__('PayPal is not configured.'));
    }
    $controller = \App\Http\Controllers\App\PayPalController::class;
    $activated = $closed = 0;
    \App\Models\SubscriptionPayment::withoutGlobalScopes()->where('method', 'paypal')->where('status', 'pending')
        ->whereNotNull('reference')->whereNotNull('provider_key') // solo pagos creados por el flujo en línea
        ->where('created_at', '>=', now()->subDays(30))
        ->lazyById(200)->each(function ($payment) use ($controller, &$activated, &$closed) {
            try {
                if ($payment->provider_capture_id) {
                    // En revisión de PayPal (eCheck, riesgo, aceptar USD…): se lee la captura, puede tardar días.
                    $result = \App\Billing\PayPal::captureStatus($payment);
                } elseif ($payment->created_at->lt(now()->subHours(3))) {
                    // Orden abandonada sin captura: se cierra (no se sigue intentando cobrar ni consultando).
                    $controller::markFailed($payment);
                    $closed++;

                    return;
                } else {
                    // Solo se captura lo que el cliente aprobó; si ya estaba capturada (corte de conexión), capture() la lee.
                    $status = \App\Billing\PayPal::orderStatus($payment);
                    if ($status === 'VOIDED') {
                        $controller::markFailed($payment);

                        return;
                    }
                    if (! in_array($status, ['APPROVED', 'COMPLETED'], true)) {
                        return;
                    }
                    $result = \App\Billing\PayPal::capture($payment);
                }

                match ($result['state']) {
                    'completed' => $result['id'] && $controller::activate($payment, $result['id']) !== 'already' ? $activated++ : null,
                    'pending' => \App\Models\SubscriptionPayment::withoutGlobalScopes()->whereKey($payment->id)->where('status', 'pending')->update(['provider_capture_id' => $result['id']]),
                    'failed', 'mismatch' => $controller::markFailed($payment),
                    default => null, // declined (el cliente puede reintentar) o aún en curso
                };
            } catch (\Throwable $e) {
                report($e);
            }
        });
    $this->info(__('Payments credited: :activated · abandoned orders closed: :closed', ['activated' => $activated, 'closed' => $closed]));
})->purpose(__('Confirms charged PayPal payments that were not activated online and closes abandoned orders'));

Artisan::command('wallet:retry', fn (WalletSyncService $sync) => $this->info(__('Requeued: :count', ['count' => $sync->retryDue()])))
    ->purpose(__('Retries pending Wallet syncs'));

Artisan::command('wallet:status', function (AppleWallet $apple, GoogleWallet $google) {
    foreach (['Apple Wallet' => $apple->missingRequirements(), 'Google Wallet' => $google->missingRequirements()] as $name => $missing) {
        $missing ? $this->warn(__(':name: missing requirements', ['name' => $name])."\n  - ".implode("\n  - ", $missing)) : $this->info(__(':name: ready', ['name' => $name]));
    }
})->purpose(__('Shows the pending Apple Wallet and Google Wallet requirements'));

// Copia pública de la Skill para un repositorio de GitHub (`npx skills add <usuario>/<repo>`). Es lo mismo que sirve
// /docs/skills/mcp.zip, con la URL pública de la plataforma: volver a exportar si cambian las herramientas MCP.
Artisan::command('skill:export {dir : '.__('repository folder').'} {--url= : '.__('public URL of the platform (default: APP_URL)').'} {--repo= : '.__('GitHub user/repository (default: MCP_SKILL_REPO)').'}', function (string $dir) {
    $url = rtrim((string) ($this->option('url') ?: config('app.url')), '/');
    $repo = (string) ($this->option('repo') ?: config('services.mcp_skill.repo') ?: __('user/repository'));
    if (! str_starts_with($url, 'https://')) {
        $this->warn(__('The Skill will point to :url: to publish it, use --url with the production HTTPS address.', ['url' => $url]));
    }
    // El esquema también se fuerza: forceRootUrl solo cambia el host y la consola corre con el esquema de APP_URL.
    \Illuminate\Support\Facades\URL::forceRootUrl($url);
    \Illuminate\Support\Facades\URL::forceScheme(parse_url($url, PHP_URL_SCHEME) ?: 'https');
    try {
        $files = \App\Http\Controllers\Public\McpSkillController::files();
        $name = \App\Http\Controllers\Public\McpSkillController::name();
    } finally {
        \Illuminate\Support\Facades\URL::forceRootUrl(null);
        \Illuminate\Support\Facades\URL::forceScheme(null);
    }

    foreach ($files as $path => $contents) {
        \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname("{$dir}/skills/{$path}"));
        file_put_contents("{$dir}/skills/{$path}", $contents);
    }
    $platform = platform_name();
    $tr = fn (string $text) => __($text, ['platform' => $platform, 'url' => $url, 'repo' => $repo, 'name' => $name]);
    file_put_contents("{$dir}/README.md", implode("\n", [
        $tr('# :platform Skill for AI assistants'),
        '',
        $tr("Teaches Claude Code, Codex, Cursor and other agents to use the :platform MCP server\n(`:url/api/mcp`): look up customers, cards, balances and sales, and record purchases, credits and redemptions\nwith prior confirmation."),
        '',
        $tr('## Install'),
        '',
        '```bash',
        "npx skills add {$repo}                              # ".$tr('in the agents you have installed'),
        "npx skills add {$repo} -g -a claude-code -y         # ".$tr('Claude Code only, for your user'),
        "npx skills add {$repo} -g -a codex -y               # ".$tr('only Codex'),
        '```',
        '',
        $tr("Requires Node.js 22.20 or later. It can also be installed from the platform (`npx skills add :url`) or by downloading\n`:url/docs/skills/mcp.zip`."),
        '',
        $tr('The Skill does not grant access by itself: connect the MCP server first (instructions at :url/docs/api#mcp).'),
        '',
        $tr('## Use'),
        '',
        $tr('Ask normally (“How much did we sell this week?”) or call it by hand: `/:name` in Claude Code or `$:name` in Codex.'),
        '',
        '---',
        $tr('Generated with `php artisan skill:export` from :platform. Do not edit it by hand: export it again.'),
        '',
    ]));
    $this->info(__('Skill :name exported to :dir for :repo (:count files + README.md).', ['name' => $name, 'dir' => $dir, 'repo' => $repo, 'count' => count($files)]));
})->purpose(__('Exports the MCP Skill to publish it on GitHub (npx skills add user/repo)'));

Schedule::command('campaigns:dispatch')->everyMinute()->withoutOverlapping();
Schedule::command('wallet:retry')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('automations:run')->hourly()->withoutOverlapping();
Schedule::command('subscriptions:check')->dailyAt('06:00');
Schedule::command('subscriptions:remind')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('paypal:reconcile')->everyTenMinutes()->withoutOverlapping();
Schedule::command('loyalty:expire')->dailyAt('07:00')->withoutOverlapping();
Schedule::command('rfm:calculate')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('loyalty:reconcile')->weeklyOn(1, '09:00');
Schedule::command('model:prune')->daily();
Schedule::command('queue:prune-failed --hours=720')->daily();

Artisan::command('sitemap:generate', function (\App\Seo\SitemapGenerator $sitemap, \App\Seo\LlmsGenerator $llms) {
    try {
        $result = $sitemap->write();
        $sizes = $llms->write();
    } catch (\Throwable $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info(__('Sitemap generated: :urls URLs · :size KB → :path', ['urls' => $result['urls'], 'size' => number_format($result['bytes'] / 1024, 1), 'path' => $sitemap->path]));
    foreach ($sizes as $file => $bytes) {
        $this->info(__(':file generated: :size KB → :path', ['file' => $file, 'size' => number_format($bytes / 1024, 1), 'path' => $llms->path($file)]));
    }
})->purpose(__('Regenerates public/sitemap.xml, llms.txt and llms-full.txt with the indexable public pages'));

Schedule::command('sitemap:generate')->dailyAt('05:00');

// Latido del cron: «Colas y trabajos» muestra cuándo corrió schedule:run por última vez.
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::forever('scheduler:last_run', now()->getTimestamp()))
    ->name('scheduler-heartbeat')->everyMinute();

// Hosting compartido (cPanel) sin supervisor: con QUEUE_VIA_SCHEDULER=true el cron de cada minuto vacía las colas.
// Va al final para que las demás tareas del minuto corran antes; --max-time lo corta antes del siguiente minuto.
// ponytail: un trabajo cada minuto como mínimo de espera; con tráfico alto usar supervisor (docs/DEPLOYMENT.md).
Schedule::command('queue:work --queue=wallet,default,messages,webhooks --stop-when-empty --tries=1 --max-time=50')
    ->everyMinute()->withoutOverlapping(2)->when(fn () => config('queue.via_scheduler'));

// Módulos (Modules/, guía en Modules/README.md): crear uno con su estructura y armar su .zip para Superadmin › Módulos.
Artisan::command('module:make {name : '.__('module name, like Reservations').'}', function (\App\Modules\ModuleManager $modules, string $name) {
    try {
        $dir = $modules->make($name);
    } catch (\App\Modules\ModuleException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info(__('Module created: :path', ['path' => $dir]));
    $this->line(__('Turn it on in Superadmin › Modules to see its page in the business panel. When it is ready: php artisan module:package :name', ['name' => $name]));
})->purpose(__('Creates a module in Modules/ with its structure, ready to edit'));

Artisan::command('module:package {name : '.__('module name, like Reservations').'}', function (\App\Modules\ModuleManager $modules, string $name) {
    try {
        $file = $modules->package($name, storage_path('app/modules'));
    } catch (\App\Modules\ModuleException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info(__('Module package: :path (upload it in Superadmin › Modules).', ['path' => $file]));
})->purpose(__('Builds the .zip of a module in Modules/ to install it in another Fidelia'));
