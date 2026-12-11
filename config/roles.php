<?php

// Catálogo fijo de roles del comercio. Cada habilidad se registra como Gate en AppServiceProvider.
// Etiquetas en inglés: se muestran traducidas con __($label).
return [
    'abilities' => [
        'dashboard.view' => 'View dashboard and metrics',
        'reports.view' => 'View reports and transactions',
        'customers.view' => 'View customers',
        'customers.manage' => 'Edit customers, tags and consents',
        'customers.export' => 'Export customers',
        'customers.notes' => 'View and write internal notes',
        'customers.privacy' => 'Export or anonymize personal data',
        'programs.manage' => 'Create and design programs, rewards and rules',
        'cards.operate' => 'Scan, earn and redeem',
        'cards.reverse' => 'Reverse operations',
        'coupons.manage' => 'Manage coupons',
        'campaigns.view' => 'View campaigns',
        'campaigns.manage' => 'Create and send campaigns and automations',
        'branches.manage' => 'Manage branches',
        'staff.manage' => 'Manage team users',
        'settings.manage' => 'Business settings and integrations',
        'api.manage' => 'API keys and webhooks',
        'billing.manage' => 'Plan & billing',
        'audit.view' => 'View audit log',
        'agency.manage' => 'Manage the franchise: sub-accounts, templates and entering each sub-account',
    ],

    'roles' => [
        'owner' => ['label' => 'Owner', 'abilities' => ['*']],
        'admin' => ['label' => 'Administrator', 'abilities' => [
            'dashboard.view', 'reports.view', 'customers.view', 'customers.manage', 'customers.export', 'customers.notes',
            'customers.privacy', 'programs.manage', 'cards.operate', 'cards.reverse', 'coupons.manage', 'campaigns.view',
            'campaigns.manage', 'branches.manage', 'staff.manage', 'settings.manage', 'api.manage', 'audit.view', 'agency.manage',
        ]],
        'manager' => ['label' => 'Branch manager', 'abilities' => [
            'dashboard.view', 'reports.view', 'customers.view', 'customers.notes', 'cards.operate', 'cards.reverse', 'campaigns.view',
        ]],
        'cashier' => ['label' => 'Cashier', 'abilities' => ['cards.operate']],
    ],

    // Roles que operan en todas las sucursales; el resto solo en las asignadas (branch_user).
    'all_branches' => ['owner', 'admin'],
];
