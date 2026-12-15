<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

/**
 * Configuración inicial de la plataforma (planes por defecto en USD, centavos; editables desde /admin/plans).
 * No crea datos de clientes. Para datos de demostración: php artisan db:seed --class=DemoSeeder
 * Los nombres de los planes quedan en el idioma de APP_LOCALE al sembrar.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['code' => 'basico', 'name' => __('Basic'), 'price' => 990, 'sort' => 1,
                'limits' => ['programs' => 1, 'branches' => 1, 'staff' => 3, 'customers' => 1000],
                'features' => ['export']],
            ['code' => 'pro', 'name' => 'Pro', 'price' => 2990, 'sort' => 2,
                'limits' => ['programs' => 3, 'branches' => 3, 'staff' => 10, 'customers' => null],
                'features' => ['rfm', 'campaigns', 'automations', 'referrals', 'games', 'whatsapp', 'export']],
            ['code' => 'empresarial', 'name' => __('Enterprise'), 'price' => 6990, 'sort' => 3,
                'limits' => ['programs' => 10, 'branches' => 10, 'staff' => 50, 'customers' => null],
                'features' => array_keys(SubscriptionPlan::FEATURES)],
            // Agencias y franquicias: su propia cuenta + subcuentas (cada una con el plan Empresarial).
            ['code' => 'agencia-starter', 'name' => __('Agency Starter'), 'price' => 11900, 'sort' => 10,
                'limits' => ['programs' => 10, 'branches' => 10, 'staff' => 50, 'customers' => null, 'subaccounts' => 10, 'extra_subaccount_price' => 1290],
                'features' => array_keys(SubscriptionPlan::FEATURES)],
            ['code' => 'agencia-pro', 'name' => __('Agency Pro'), 'price' => 22900, 'sort' => 11,
                'limits' => ['programs' => 10, 'branches' => 10, 'staff' => 50, 'customers' => null, 'subaccounts' => 30, 'extra_subaccount_price' => 890],
                'features' => array_keys(SubscriptionPlan::FEATURES)],
        ];
        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(['code' => $plan['code']], $plan + ['currency' => 'USD', 'interval' => 'month', 'trial_days' => 14, 'is_active' => true]);
        }

        PlatformSetting::firstOrCreate(['key' => 'platform_name'], ['value' => config('app.name')]);
        PlatformSetting::firstOrCreate(['key' => 'trial_plan_code'], ['value' => 'pro']);
    }
}
