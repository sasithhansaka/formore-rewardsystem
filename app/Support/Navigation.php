<?php

namespace App\Support;

use App\Models\User;

/** Menús laterales filtrados por permisos. Cada ítem: [etiqueta, ruta, icono, habilidad, patrón activo]. */
class Navigation
{
    public static function merchant(User $user): array
    {
        // Franquicia: solo en la propia agencia (no mientras se administra una subcuenta).
        $tenant = tenant();
        $agency = $tenant !== null && $tenant->id === $user->tenant_id && $tenant->isAgency() ? [
            'Franchise' => [
                ['Agency dashboard', 'app.agency.dashboard', 'chart', 'agency.manage', 'app.agency.dashboard'],
                ['Sub-accounts', 'app.agency.subaccounts', 'building', 'agency.manage', 'app.agency.subaccounts*'],
                ['Leaderboard', 'app.agency.leaderboard', 'ledger', 'agency.manage', 'app.agency.leaderboard'],
                ['Cards', 'app.agency.cards', 'card', 'agency.manage', 'app.agency.cards*'],
            ],
        ] : [];

        return self::translate(self::filter($user, self::withModules('merchant', $agency + [
            'General' => [
                ['Dashboard', 'app.dashboard', 'home', 'dashboard.view', 'app.dashboard'],
                ['Cashier scanner', 'staff.scan', 'qr', 'cards.operate', 'staff.*'],
                ...(\App\Assistant\HelpAssistant::available() ? [['AI Assistant', 'app.assistant', 'bolt', 'dashboard.view', 'app.assistant*']] : []),
            ],
            'Loyalty' => [
                ['Programs & cards', 'app.programs.index', 'card', 'programs.manage', 'app.programs.*'],
                ['Transactions', 'app.transactions.index', 'ledger', 'reports.view', 'app.transactions.*'],
                ['Coupons', 'app.coupons.index', 'ticket', 'coupons.manage', 'app.coupons.*'],
            ],
            'Customers' => [
                ['Customers (CRM)', 'app.customers.index', 'users', 'customers.view', 'app.customers.*'],
                ['Referrals', 'app.referrals.index', 'share', 'customers.view', 'app.referrals.*'],
            ],
            'Marketing' => [
                ['Campaigns', 'app.campaigns.index', 'megaphone', 'campaigns.view', 'app.campaigns.*'],
                ['Automations', 'app.automations.index', 'bolt', 'campaigns.manage', 'app.automations.*'],
                ['Prize games', 'app.games.index', 'gift', 'campaigns.view', 'app.games.*'],
            ],
            'Business setup' => [
                ['Branches', 'app.branches.index', 'building', 'branches.manage', 'app.branches.*'],
                ['Team', 'app.staff.index', 'user-group', 'staff.manage', 'app.staff.*'],
                ['Settings', 'app.settings.edit', 'cog', 'settings.manage', 'app.settings.*'],
                ['Developers', 'app.developers.index', 'code', 'api.manage', 'app.developers.*'],
                ['Plan & billing', 'app.billing', 'credit', 'billing.manage', 'app.billing'],
                ['Audit log', 'app.audit', 'shield', 'audit.view', 'app.audit'],
            ],
        ])));
    }

    public static function admin(): array
    {
        // Route::has: los módulos opcionales (Actualizaciones) pueden no estar instalados en esta edición.
        return self::translate(array_map(fn (array $items) => array_values(array_filter($items, fn ($item) => \Illuminate\Support\Facades\Route::has($item[1]))), self::withModules('admin', [
            'Platform' => [
                ['Overview', 'admin.dashboard', 'chart', null, 'admin.dashboard'],
                ['Businesses', 'admin.tenants.index', 'building', null, 'admin.tenants.*'],
                ['Plans', 'admin.plans.index', 'credit', null, 'admin.plans.*'],
                ['Users', 'admin.users.index', 'users', null, 'admin.users.*'],
                ['Countries & currencies', 'admin.locations.index', 'globe', null, 'admin.locations.*'],
                ['Languages', 'admin.languages.index', 'chat', null, 'admin.languages.*'],
            ],
            'Website' => [
                ['Web analytics', 'admin.analytics.overview', 'chart', null, 'admin.analytics.overview'],
                ['Heatmap', 'admin.analytics.heatmap', 'eye', null, 'admin.analytics.heatmap'],
                ['Web analytics options', 'admin.analytics.settings', 'cog', null, 'admin.analytics.settings*'],
                ['Branding & SEO', 'admin.branding.edit', 'share', null, 'admin.branding.*'],
                ['Sitemap & llms.txt', 'admin.sitemap', 'search', null, 'admin.sitemap*'],
            ],
            'Operations' => [
                ['Apple / Google Wallet', 'admin.wallet', 'wallet', null, 'admin.wallet*'],
                ['Queues & jobs', 'admin.jobs', 'server', null, 'admin.jobs*'],
                ['Terminal', 'admin.terminal', 'code', null, 'admin.terminal*'],
                ['Updates', 'admin.updates', 'download', null, 'admin.updates*'],
                ['Modules', 'admin.modules', 'puzzle', null, 'admin.modules*'],
                ['Audit log', 'admin.audit', 'shield', null, 'admin.audit'],
                ['Settings', 'admin.settings.edit', 'cog', null, 'admin.settings.*'],
            ],
        ])));
    }

    /**
     * Accesos rápidos de la barra superior: lo más importante para configurar. Cada uno: [etiqueta, ruta, ícono].
     * El comercio ve solo lo que sus permisos le dejan abrir; el superadmin, sus herramientas de plataforma.
     */
    public static function quickLinks(User $user, bool $admin): array
    {
        $items = $admin ? [
            ['Settings', 'admin.settings.edit', 'cog', null], ['Apple / Google Wallet', 'admin.wallet', 'wallet', null],
            ['Updates', 'admin.updates', 'download', null], ['Plans', 'admin.plans.index', 'credit', null],
            ['Branding & SEO', 'admin.branding.edit', 'share', null], ['Countries & currencies', 'admin.locations.index', 'globe', null],
            ['Queues & jobs', 'admin.jobs', 'server', null], ['Terminal', 'admin.terminal', 'code', null],
        ] : [
            ['Cashier scanner', 'staff.scan', 'qr', 'cards.operate'], ['Settings', 'app.settings.edit', 'cog', 'settings.manage'],
            ['Programs & cards', 'app.programs.index', 'card', 'programs.manage'], ['Team', 'app.staff.index', 'user-group', 'staff.manage'],
            ['Branches', 'app.branches.index', 'building', 'branches.manage'], ['Coupons', 'app.coupons.index', 'ticket', 'coupons.manage'],
            ['Plan & billing', 'app.billing', 'credit', 'billing.manage'], ['Developers', 'app.developers.index', 'code', 'api.manage'],
        ];

        $items = [...$items, ...array_merge(...array_values(app(\App\Modules\ModuleManager::class)->menu($admin ? 'admin' : 'merchant')))]; // módulos encendidos

        return array_values(array_map(fn ($i) => [__($i[0]), $i[1], $i[2]], array_filter($items,
            fn ($i) => \Illuminate\Support\Facades\Route::has($i[1]) && ($i[3] === null || $user->can($i[3])))));
    }

    /** Páginas de los módulos encendidos (Superadmin › Módulos), en la sección que pide su module.json. */
    private static function withModules(string $panel, array $sections): array
    {
        foreach (app(\App\Modules\ModuleManager::class)->menu($panel) as $section => $items) {
            $sections[$section] = [...($sections[$section] ?? []), ...$items];
        }

        return $sections;
    }

    private static function filter(User $user, array $sections): array
    {
        return array_filter(array_map(
            fn (array $items) => array_values(array_filter($items, fn ($item) => $item[3] === null || $user->can($item[3]))),
            $sections,
        ));
    }

    /** Secciones y etiquetas en el idioma actual. */
    private static function translate(array $sections): array
    {
        $out = [];
        foreach ($sections as $section => $items) {
            $out[__($section)] = array_map(fn (array $item) => [__($item[0]), ...array_slice($item, 1)], $items);
        }

        return $out;
    }
}
