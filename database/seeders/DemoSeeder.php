<?php

namespace Database\Seeders;

use App\Crm\CustomerService;
use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Marketing\RfmService;
use App\Models\Branch;
use App\Models\LoyaltyProgram;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * DATOS DE DEMOSTRACIÓN (ficticios). Todo lo creado lleva el prefijo [DEMO] y correos @demo.invalid.
 * Uso: php artisan db:seed --class=DemoSeeder  — nunca ejecutar en producción con clientes reales.
 */
class DemoSeeder extends Seeder
{
    /** Cuentas de prueba; con APP_DEMO=true el login las muestra (el superadmin solo se crea en ese modo). */
    public const PASSWORD = 'demo-password-123';

    /** Etiquetas en inglés: se muestran con __(). */
    public const ACCOUNTS = [
        'admin@demo.invalid' => 'Superadmin',
        'owner@demo.invalid' => 'Business (owner)',
        'cajero@demo.invalid' => 'Cashier',
    ];

    public function run(): void
    {
        // En producción solo para una demo pública (APP_DEMO=true), nunca junto a clientes reales.
        if (app()->isProduction() && ! config('app.demo')) {
            $this->command->error(__('DemoSeeder does not run in production (except with APP_DEMO=true on a demo-only installation).'));

            return;
        }
        $this->call(DatabaseSeeder::class);

        // Superadmin con contraseña pública: solo en la demo pública, donde su panel es de solo lectura.
        // Va antes de fijar la empresa demo (el trait le pondría la empresa activa).
        if (config('app.demo')) {
            app(TenantContext::class)->set(null);
            $admin = User::withoutGlobalScopes()->firstOrNew(['email' => 'admin@demo.invalid']);
            $admin->fill(['name' => 'Superadmin Demo', 'password' => self::PASSWORD, 'is_active' => true]);
            $admin->is_superadmin = true;
            $admin->save();
        }

        $tenant = Tenant::firstOrCreate(['slug' => 'demo-cafe'], [
            'name' => __('[DEMO] Aurora Café'), 'email' => 'demo@demo.invalid', 'brand_color' => '#7C2D12',
        ]);
        app(TenantContext::class)->set($tenant);
        if (! $tenant->subscription) {
            $tenant->subscription()->create(['subscription_plan_id' => SubscriptionPlan::where('code', 'empresarial')->value('id'), 'status' => 'active', 'current_period_end' => now()->addYear()]);
        }
        $tenant->load('subscription.plan');

        $centro = Branch::firstOrCreate(['code' => 'CENTRO'], ['name' => __('Downtown (demo)'), 'city' => 'Tegucigalpa', 'latitude' => 14.0818, 'longitude' => -87.2068]);
        Branch::firstOrCreate(['code' => 'MALL'], ['name' => 'Mall (demo)', 'city' => 'Tegucigalpa']);

        $owner =User::withoutGlobalScopes()->firstOrNew(['email' => 'owner@demo.invalid']);
        $owner->fill(['name' => __('Demo Owner'), 'password' => self::PASSWORD, 'is_active' => true]);
        $owner->tenant_id = $tenant->id;
        $owner->role = 'owner';
        $owner->save();
        $cashier = User::withoutGlobalScopes()->firstOrNew(['email' => 'cajero@demo.invalid']);
        $cashier->fill(['name' => __('Demo Cashier'), 'password' => self::PASSWORD, 'is_active' => true]);
        $cashier->tenant_id = $tenant->id;
        $cashier->role = 'cashier';
        $cashier->save();
        $cashier->branches()->sync([$centro->id]);

        $stamps = LoyaltyProgram::firstOrCreate(['slug' => 'club-cafe'], [
            'type' => 'stamps', 'name' => __('Coffee Club'), 'status' => 'active', 'published_at' => now(), 'welcome_bonus' => 1, 'birthday_bonus' => 2,
            'description' => __('[DEMO] Every coffee earns a stamp. After 10, the next one is on the house.'),
            'config' => array_merge(app(config('loyalty.types.stamps'))->defaultConfig(), ['reward_name' => __('Free coffee')]),
            'design' => ['background_color' => '#1E1B4B', 'foreground_color' => '#FFFFFF', 'label_color' => '#C7D2FE', 'logo_text' => __('Aurora Café'), 'header_message' => __('2-for-1 on Fridays')],
        ]);
        if ($stamps->rewards()->doesntExist()) {
            $stamps->rewards()->create(['name' => __('Free coffee'), 'cost' => 10, 'estimated_cost' => 4500]);
        }
        $points = LoyaltyProgram::firstOrCreate(['slug' => 'puntos-aurora'], [
            'type' => 'points', 'name' => __('Aurora Points'), 'status' => 'active', 'published_at' => now(),
            'config' => app(config('loyalty.types.points'))->defaultConfig(),
            'design' => ['background_color' => '#0F766E', 'foreground_color' => '#FFFFFF', 'label_color' => '#99F6E4', 'logo_text' => __('Aurora Café')],
        ]);
        if ($points->rewards()->doesntExist()) {
            $points->rewards()->create(['name' => __('House dessert'), 'cost' => 100, 'estimated_cost' => 6000]);
            $points->rewards()->create(['name' => __('Full breakfast'), 'cost' => 300, 'estimated_cost' => 15000]);
            $points->tiers()->create(['name' => __('Gold'), 'threshold' => 500000, 'points_multiplier' => 1.5, 'color' => '#CA8A04']);
        }

        $customers = app(CustomerService::class);
        $loyalty = app(LoyaltyService::class);
        mt_srand(42);
        for ($i = 1; $i <= 40; $i++) {
            [$customer] = $customers->findOrCreate($tenant, ['name' => __('Demo Customer :number', ['number' => $i]), 'phone' => '+504'.(90000000 + $i), 'email' => "cliente{$i}@demo.invalid",
                'birthday' => Carbon::create(1980 + $i % 25, ($i % 12) + 1, ($i % 27) + 1)], 'staff', 'demo');
            $customers->recordConsent($customer, 'terms', true, 'staff');
            $customers->recordConsent($customer, 'marketing_email', $i % 3 !== 0, 'staff');
            $program = $i % 2 ? $stamps : $points;
            $card = $loyalty->issueCard($program, $customer, OperationContext::system("demo-issue-{$i}"));

            // Historial ficticio: compras distribuidas en los últimos 150 días.
            $visits = mt_rand(0, 12);
            for ($v = 0; $v < $visits; $v++) {
                Carbon::setTestNow(now()->subDays(mt_rand(1, 150))->setTime(mt_rand(8, 19), mt_rand(0, 59)));
                $loyalty->recordPurchase($card->fresh(['program.tenant.subscription', 'customer']), mt_rand(60, 900) * 100,
                    new OperationContext("demo-{$i}-{$v}", 'staff', $centro->id, $cashier->id), "DEMO-{$i}-{$v}");
                Carbon::setTestNow();
            }
        }
        app(RfmService::class)->calculate($tenant);

        $this->command->info(__('Demo ready: :accounts (password: :password). Fictitious data marked as [DEMO].', ['accounts' => implode(' / ', array_keys(self::ACCOUNTS)), 'password' => self::PASSWORD]));
    }
}
