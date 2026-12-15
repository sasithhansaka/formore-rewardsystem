<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Staff\Concerns\RunsCardOperations;
use App\Crm\CustomerService;
use App\Loyalty\CouponService;
use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use App\Models\RewardRedemption;
use App\Models\StaffToken;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;

/**
 * API de la app de escaneo (api/staff/v1). Mismas reglas que el escáner web: el QR solo identifica la tarjeta;
 * cada operación exige sesión del empleado, permiso cards.operate, una sucursal asignada y una referencia única
 * (reintentar la misma petición no duplica el movimiento). El cajero ve el nombre completo; el teléfono, enmascarado.
 */
class StaffAppController extends Controller
{
    use RunsCardOperations;

    public function login(Request $request, TenantContext $context): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:200'],
            'code' => ['nullable', 'string', 'max:20'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
        $user = User::withoutGlobalScopes()->with('tenant.subscription.plan')->where('email', Str::lower($data['email']))->first();
        app()->setLocale(\App\Http\Middleware\AuthenticateStaffToken::locale($request, $user?->preferredLocale() ?? default_locale()));

        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('The email or password is incorrect.')]);
        }
        // El equipo entra con al menos un permiso (la app muestra solo lo permitido); el superadmin, siempre.
        if (! $user->is_superadmin && (! $user->tenant || $user->abilityList() === [])) {
            return $this->error('forbidden', __('Your user has no permissions in the app. Ask an administrator to give you some.'), 403);
        }
        if ($user->two_factor_confirmed_at) {
            if (blank($data['code'] ?? null)) {
                return $this->error('two_factor_required', __('Enter the 6-digit code from your authenticator app.'), 422);
            }
            $valid = app(TwoFactorAuthenticationProvider::class)->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), $data['code']);
            if (! $valid) {
                throw ValidationException::withMessages(['code' => __('The provided two factor authentication code was invalid.')]);
            }
        }

        $context->set($user->is_superadmin ? null : $user->tenant);
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        [, $plain] = StaffToken::issue($user, $data['device_name'] ?? __('Scanner app'));
        Auth::setUser($user);

        return response()->json(['data' => ['token' => $plain] + $this->session($user)], 201);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->session($request->user())]);
    }

    /**
     * Enlace de un solo uso (2 minutos) para abrir el panel web con la misma sesión: el diseñador de tarjetas,
     * la configuración y las demás pantallas que la app no tiene. Lleva solo a rutas internas; el panel vuelve
     * a revisar los permisos de cada pantalla.
     */
    public function webLink(Request $request): JsonResponse
    {
        $path = (string) $request->validate(['path' => ['required', 'string', 'max:300', 'regex:/^[A-Za-z0-9][A-Za-z0-9\/_\-]*$/']])['path'];
        $token = Str::random(48);
        Cache::put('app-login:'.hash('sha256', $token), [
            'user_id' => $request->user()->id,
            'support_tenant_id' => $request->user()->is_superadmin ? tenant()?->id : null,
            'path' => $path,
        ], now()->addMinutes(2));

        return response()->json(['data' => ['url' => route('app-login', $token)]]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('staff_token')->delete();

        return response()->json(['data' => ['ok' => true]]);
    }

    /** Código del QR (20 caracteres) o teléfono completo. Nunca búsquedas parciales: protegen la privacidad. */
    public function lookup(Request $request): JsonResponse
    {
        $raw = (string) $request->validate(['code' => ['required', 'string', 'max:2000']])['code'];
        if ($message = $this->notACardMessage($raw)) {
            return $this->error('not_a_card', $message, 422);
        }
        $code = Str::upper(trim($raw));
        if (preg_match('/^[0-9A-F]{20}$/', $code)) {
            $cards = LoyaltyCard::with(['program', 'customer'])->where('serial', $code)->get();
        } elseif (strlen((string) preg_replace('/\D/', '', $code)) >= 8) {
            $phone = Customer::normalizePhone($code, tenant()->country);
            $cards = LoyaltyCard::with(['program', 'customer'])->whereHas('customer', fn ($q) => $q->where('phone', $phone))->get();
        } else {
            return $this->error('invalid_code', __("Scan the QR code, or type the 20-character code or the customer's full phone number."), 422);
        }
        if ($cards->isEmpty()) {
            return $this->error('not_found', __('No card was found with that code or phone number at this business.'), 404);
        }

        return response()->json(['data' => $cards->map(fn (LoyaltyCard $c) => [
            'serial' => $c->serial,
            'customer' => $c->customer->name,
            'phone' => $c->customer->maskedPhone(),
            'program' => $c->program->name,
            'balance_label' => $c->engine()->unit() === 'none' ? null : $c->engine()->formatUnits((int) $c->balance, tenant()->currency),
        ])->values()]);
    }

    public function card(string $serial): JsonResponse
    {
        return response()->json(['data' => $this->present($this->findCard($serial))]);
    }

    public function operate(Request $request, string $serial, string $operation, LoyaltyService $loyalty, CouponService $coupons): JsonResponse
    {
        $card = $this->findCard($serial);
        $branchId = $this->branch($request)->id;
        $data = $request->validate(['reference' => ['required', 'uuid']]);
        // Misma regla que el escáner web: referencia + operación. La app reintenta con la misma referencia si se corta la red.
        $ctx = new OperationContext('app:'.$data['reference'].':'.$operation, 'scanner', $branchId, $request->user()->id);
        $result = $this->perform($request, $card, $operation, $ctx, $loyalty, $coupons);

        return response()->json(['data' => [
            'message' => is_string($result) ? $result : $result->message(),
            'replayed' => ! is_string($result) && $result->replayed,
            'redemption_code' => is_string($result) ? null : $result->redemption?->code,
            'card' => $this->present($this->findCard($card->serial)),
        ]]);
    }

    /** Registrar un cliente nuevo en caja (mismas reglas que el escáner web) y devolver su tarjeta. */
    public function enroll(Request $request, CustomerService $customers, LoyaltyService $loyalty): JsonResponse
    {
        [$card, $message] = $this->enrollAtRegister($request, $this->branch($request), $customers, $loyalty);

        return response()->json(['data' => ['message' => $message, 'card' => $this->present($this->findCard($card->serial))]]);
    }

    /** Revertir un movimiento de la tarjeta: permiso cards.reverse, sucursal del movimiento y motivo (≥ 5 caracteres). */
    public function reverse(Request $request, string $transaction, LoyaltyService $loyalty): JsonResponse
    {
        $tx = LoyaltyTransaction::with('card')->findOrFail($transaction);
        $message = $this->reverseMovement($request, $tx, $this->branch($request)->id, $loyalty);

        return response()->json(['data' => ['message' => $message, 'card' => $this->present($this->findCard($tx->card->serial))]]);
    }

    /** «Validar código de canje»: premio, cliente (nombre completo, teléfono enmascarado), fecha y estado de entrega. */
    public function redemption(string $code): JsonResponse
    {
        return response()->json(['data' => $this->presentRedemption($this->findRedemption($code))]);
    }

    public function deliver(Request $request, string $code): JsonResponse
    {
        $message = $this->deliverRedemption($this->findRedemption($code), $request->user());

        return response()->json(['data' => ['message' => $message] + $this->presentRedemption($this->findRedemption($code))]);
    }

    /** Sucursal enviada por la app: debe ser una de las asignadas al usuario. */
    private function branch(Request $request): Branch
    {
        $id = (int) $request->validate(['branch_id' => ['required', 'integer']])['branch_id'];

        return $request->user()->allowedBranches()->firstWhere('id', $id) ?? abort(403, __("You don't have access to that branch."));
    }

    private function presentRedemption(RewardRedemption $redemption): array
    {
        $customer = $redemption->card->customer;

        return [
            'code' => $redemption->code,
            'reward' => $redemption->reward->name,
            'program' => $redemption->card->program->name,
            'customer' => ['name' => $customer->name, 'phone' => $customer->maskedPhone()],
            'redeemed_at' => $redemption->created_at->toIso8601String(),
            'branch' => $redemption->branch?->name,
            'status' => $redemption->status,
            'status_label' => $redemption->statusLabel(),
            'delivered_at' => $redemption->delivered_at?->toIso8601String(),
            'delivered_by' => $redemption->deliveredBy?->name,
            'can_deliver' => $redemption->status === 'redeemed' && $redemption->delivered_at === null,
        ];
    }

    /**
     * Quién es, qué negocio ve y qué puede hacer. `abilities` decide qué módulos muestra la app; `read_only` (superadmin
     * en modo soporte) oculta toda acción. `web_modules`: pantallas del panel que la app abre con un enlace de un solo uso.
     */
    public function session(User $user): array
    {
        $tenant = tenant();

        return [
            'user' => ['name' => $user->name, 'email' => $user->email, 'role' => $user->roleLabel(), 'is_superadmin' => (bool) $user->is_superadmin],
            'abilities' => $user->is_superadmin ? ($tenant ? self::SUPPORT_ABILITIES : []) : $user->abilityList(),
            'read_only' => (bool) $user->is_superadmin,
            'tenant' => $tenant ? ['id' => $tenant->id, 'name' => $tenant->name, 'currency' => $tenant->currency, 'color' => $tenant->brand_color, 'logo_url' => $tenant->logoUrl(),
                'operational' => (bool) $tenant->subscription?->isOperational(), 'timezone' => $tenant->timezone] : null,
            'support' => $user->is_superadmin && $tenant !== null,
            // Asistente con IA: activo en la plataforma y con «Ver tablero» (el superadmin no lo usa: lo paga el negocio).
            'assistant' => $tenant !== null && ! $user->is_superadmin && $user->hasAbility('dashboard.view') && \App\Assistant\HelpAssistant::available(),
            'branches' => $tenant ? $user->allowedBranches()->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values() : [],
            // Programas activos para «Registrar cliente» en caja.
            'programs' => $tenant ? LoyaltyProgram::where('status', 'active')->orderBy('name')->get(['id', 'name'])->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values() : [],
            'web_modules' => $this->webModules($user, $tenant),
        ];
    }

    /** Lo que el superadmin ve de un negocio en modo soporte: tableros y listas, sin operar ni modificar. */
    public const SUPPORT_ABILITIES = ['dashboard.view', 'reports.view', 'customers.view', 'programs.manage', 'coupons.manage',
        'campaigns.view', 'branches.manage', 'staff.manage', 'audit.view'];

    private function webModules(User $user, ?\App\Models\Tenant $tenant): array
    {
        $platform = $user->is_superadmin && $tenant === null;
        // Páginas de los módulos encendidos (Superadmin › Módulos): la app las muestra también en «Accesos rápidos».
        $modules = array_map(fn ($i) => [$i[0], $i[1], $i[2], $i[3], true], array_merge(...array_values(app(ModuleManager::class)->menu($platform ? 'admin' : 'merchant'))));
        $items = $platform ? [
            ['Branding & SEO', 'admin.branding.edit', 'palette', null], ['Web analytics', 'admin.analytics.overview', 'chart', null],
            ['Apple / Google Wallet', 'admin.wallet', 'wallet', null], ['Queues & jobs', 'admin.jobs', 'server', null],
            ['Countries & currencies', 'admin.locations.index', 'globe', null], ['Updates', 'admin.updates', 'download', null],
            ['Terminal', 'admin.terminal', 'code', null], ['Modules', 'admin.modules', 'puzzle', null], ['Audit log', 'admin.audit', 'shield', null],
            ['Settings', 'admin.settings.edit', 'cog', null], ...$modules,
            ['Full web panel', 'admin.dashboard', 'web', null],
        ] : [
            ['Card designer', 'app.programs.index', 'palette', 'programs.manage'], ['New campaign', 'app.campaigns.create', 'megaphone', 'campaigns.manage'],
            ['Automations', 'app.automations.index', 'bolt', 'campaigns.manage'], ['Referrals', 'app.referrals.index', 'share', 'customers.view'],
            ['Settings', 'app.settings.edit', 'cog', 'settings.manage'], ['Developers', 'app.developers.index', 'code', 'api.manage'],
            ['Plan & billing', 'app.billing', 'credit', 'billing.manage'],
            ...($tenant?->isAgency() ? [['Franchise', 'app.agency.dashboard', 'building', 'agency.manage']] : []),
            ...$modules,
            ['Full web panel', 'app.dashboard', 'web', null],
        ];
        $base = rtrim(url('/'), '/').'/';

        return collect($items)
            // En modo soporte el panel web solo deja consultar (permisos .view).
            ->filter(fn ($i) => \Illuminate\Support\Facades\Route::has($i[1]) && ($i[3] === null
                || ($user->is_superadmin ? str_ends_with($i[3], '.view') : $user->hasAbility($i[3]))))
            ->map(fn ($i) => ['label' => __($i[0]), 'icon' => $i[2], 'path' => Str::after(route($i[1]), $base), 'module' => $i[4] ?? false])
            ->values()->all();
    }

    private function present(LoyaltyCard $card): array
    {
        $engine = $card->engine();
        $program = $card->program;
        $currency = tenant()->currency;
        $units = fn (int $n) => $engine->unit() === 'none' ? null : $engine->formatUnits($n, $currency);
        $fields = $engine->walletFields($card);
        $flat = fn (array $list) => array_values(array_map(fn ($f) => ['label' => (string) $f['label'], 'value' => (string) $f['value']], $list));
        $user = auth()->user();
        $canReverse = $user->hasAbility('cards.reverse');

        return [
            'serial' => $card->serial,
            'usable' => $card->isUsable(),
            'status' => $card->isUsable() ? __('Active') : ($card->expires_at?->isPast() ? __('Expired') : $card->statusLabel()),
            'customer' => ['name' => $card->customer->name, 'phone' => $card->customer->maskedPhone()],
            'program' => [
                'name' => $program->name, 'type' => $program->type, 'type_label' => $engine->label(), 'unit' => $engine->unit(),
                'background' => $program->designValue('background_color'), 'foreground' => $program->designValue('foreground_color'),
                'units_label' => mb_strtolower($program->cfg('uses_label') ?? $program->cfg('service_label') ?? __('uses')),
                'offer_title' => $program->cfg('offer_title'),
                'renew_label' => match ($program->type) {
                    'visits' => __('New pack of :count :service', ['count' => $program->cfg('package_size'), 'service' => mb_strtolower((string) $program->cfg('service_label'))]),
                    'membership' => __('Renew membership for :days days', ['days' => $program->cfg('period_days')]),
                    default => null,
                },
            ],
            'currency' => $currency,
            'balance' => (int) $card->balance,
            'balance_label' => $units((int) $card->balance),
            'primary' => $flat($fields['primary'] ?? []),
            'secondary' => $flat(array_merge($fields['secondary'] ?? [], $fields['auxiliary'] ?? [])),
            'operations' => array_values(array_intersect($engine->operations(), self::OPERATIONS)),
            // Tope del selector de sellos sin monto: el «Máximo de sellos por compra» del programa.
            'max_add_units' => (int) $program->cfg('max_stamps_per_purchase', 5),
            'rewards' => $engine->usesRewards() ? $program->rewards->where('is_active', true)->map(fn ($r) => [
                'id' => $r->id, 'name' => $r->name, 'cost' => (int) $r->cost, 'cost_label' => $units((int) $r->cost),
                'available' => $card->isUsable() && $card->balance >= $r->cost,
            ])->values() : [],
            // Premios de los juegos sin usar: el equipo los aplica como cupón («Aplicar cupón» con el código).
            'prizes' => \App\Marketing\PrizeGames::unused($card)->map(fn ($p) => [
                'label' => $p->prize_label, 'code' => $p->coupon->code,
                'until' => $p->coupon->ends_at->toIso8601String(), 'until_label' => $p->coupon->ends_at->timezone(tenant()->timezone)->format('d/m/Y'),
            ])->values(),
            'transactions' => $card->transactions()->with(['user:id,name', 'branch:id,name', 'reversal:id,reverses_transaction_id'])->latest('id')->limit(5)->get()->map(fn ($tx) => [
                'id' => $tx->id,
                'reversed' => $tx->reversal !== null,
                // Como en el escáner web: permiso «Revertir operaciones» y movimiento de una sucursal del usuario.
                'can_reverse' => $canReverse && $tx->isReversible() && ! $tx->reversal && $user->canAccessBranch($tx->branch_id),
                'description' => $tx->description ?? $tx->typeLabel(),
                'amount_label' => $engine->unit() === 'none' ? null : ($tx->amount > 0 ? '+' : '').$engine->formatUnits((int) $tx->amount, $currency),
                'at' => $tx->created_at->toIso8601String(),
                'by' => $tx->user?->name ?? __('System'),
                'branch' => $tx->branch?->name,
            ]),
        ];
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['error' => ['code' => $code, 'message' => $message]], $status);
    }
}
