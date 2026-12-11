<?php

namespace App\Support;

use App\Billing\PayPal;
use App\Models\Tenant;
use App\Models\User;
use App\Wallet\AppleWallet;
use App\Wallet\GoogleWallet;
use Illuminate\Support\Facades\Cache;

/**
 * «Listo para usuarios reales» (Superadmin › Resumen): lo que el servidor de producción debe cumplir antes de abrir
 * el registro, revisado desde la propia aplicación porque en hosting compartido no hay SSH para mirarlo.
 */
class GoLive
{
    /** @return list<array{label: string, ok: bool, fix: string}> */
    public static function checks(): array
    {
        $lastCron = Cache::get('scheduler:last_run');
        $testCompanies = Tenant::where('email', 'like', '%@demo.invalid')->orWhere('name', 'like', '[DEMO]%')->pluck('name');
        $testUsers = User::withoutGlobalScopes()->where(fn ($q) => $q->where('email', 'like', '%@demo.invalid')->orWhere('email', 'like', '%.test'))->count();
        $google = app(GoogleWallet::class);

        return [
            ['label' => __('Production mode (APP_ENV=production)'), 'ok' => app()->isProduction(),
                'fix' => __('In the server .env set APP_ENV=production and run config:clear in Terminal.')],
            ['label' => __('Errors without technical details (APP_DEBUG=false)'), 'ok' => ! config('app.debug'),
                'fix' => __('In the .env set APP_DEBUG=false: with true anyone can see the code, server paths and queries when something fails.')],
            ['label' => __('Site on HTTPS (APP_URL)'), 'ok' => str_starts_with((string) config('app.url'), 'https://'),
                'fix' => __('APP_URL must start with https:// (Wallet and PayPal require it).')],
            ['label' => __('Scheduled tasks cron'), 'ok' => $lastCron && now()->getTimestamp() - $lastCron < 20 * 60,
                'fix' => $lastCron ? __('The cron has not run since :date. Check the cPanel cron in Queues & jobs.', ['date' => date('d/m/Y H:i', $lastCron)]) : __('It has never run: create the cPanel cron shown in Queues & jobs.')],
            ['label' => __('Real email (MAIL_MAILER)'), 'ok' => ! in_array(config('mail.default'), ['log', 'array'], true),
                'fix' => __('With MAIL_MAILER=:mailer emails (password reset, notifications) are not sent. Set up SMTP in the .env.', ['mailer' => config('mail.default')])],
            ['label' => __('Google Wallet configured'), 'ok' => $google->isConfigured(),
                'fix' => implode(' · ', $google->missingRequirements())],
            ['label' => __('Google Wallet open to the public'), 'ok' => config('wallet.google.issuer_mode') !== 'demo',
                'fix' => __('The Google account is in demo mode: only test accounts can save passes. Request “publishing access” at pay.google.com/business/console and, once approved, choose “Live” in Superadmin › Apple / Google Wallet.')],
            ['label' => __('Apple Wallet configured'), 'ok' => app(AppleWallet::class)->isConfigured(),
                'fix' => implode(' · ', app(AppleWallet::class)->missingRequirements())],
            ['label' => __('PayPal charging live'), 'ok' => PayPal::configured() && platform_setting('paypal_mode') === 'live',
                'fix' => PayPal::configured() ? __('PayPal is in sandbox (test payments): switch to live mode with the Live keys in Settings.') : __('Enable PayPal with the Live Client ID and Secret in Settings.')],
            ['label' => __('Company legal details'), 'ok' => filled(platform_setting('legal_name')) && filled(platform_setting('legal_email')),
                'fix' => __('Fill in the legal name and legal email in Settings: they appear in Terms and Privacy.')],
            ['label' => __('No demo businesses'), 'ok' => $testCompanies->isEmpty(),
                'fix' => __('Delete them from Businesses › (business) › Delete business: :names.', ['names' => $testCompanies->join(', ')])],
            ['label' => __('No test users'), 'ok' => $testUsers === 0,
                'fix' => __('There are :count users with an @demo.invalid or .test email. Delete their business or deactivate them in Users.', ['count' => $testUsers])],
            ['label' => __('Your user has two-step verification'), 'ok' => auth()->user()?->two_factor_confirmed_at !== null,
                'fix' => __('Turn it on in your profile › Security: the superadmin can access every business.')],
        ];
    }
}
