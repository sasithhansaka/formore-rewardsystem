<?php

namespace App\Referrals;

use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Marketing\AutomationEngine;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\Purchase;
use App\Models\ReferralCode;
use App\Models\ReferralEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Referidos: el invitado se registra con el código del cliente y ambos reciben su premio solo cuando el invitado
 * hace su primera compra válida. Se rechazan autorreferidos, clientes existentes, exceso de invitaciones y
 * ráfagas desde la misma IP. Configuración en loyalty_programs.config.referral.
 */
class ReferralService
{
    public const DEFAULTS = ['enabled' => false, 'referrer_reward' => 1, 'referred_reward' => 1, 'max_per_referrer' => 10, 'min_purchase' => 0];

    public function __construct(private LoyaltyService $loyalty) {}

    public static function settings(LoyaltyProgram $program): array
    {
        return ($program->config['referral'] ?? []) + self::DEFAULTS;
    }

    public function isEnabled(LoyaltyProgram $program): bool
    {
        return self::settings($program)['enabled'] && in_array($program->type, ['stamps', 'points', 'cashback'], true)
            && $program->tenant->hasFeature('referrals');
    }

    public function codeFor(LoyaltyCard $card): ReferralCode
    {
        $existing = ReferralCode::withoutGlobalScopes()->where('customer_id', $card->customer_id)->where('loyalty_program_id', $card->loyalty_program_id)->first();
        if ($existing) {
            return $existing;
        }
        for ($i = 0; $i < 5; $i++) {
            try {
                return ReferralCode::create(['tenant_id' => $card->tenant_id, 'customer_id' => $card->customer_id, 'loyalty_program_id' => $card->loyalty_program_id,
                    'code' => strtoupper(Str::random(7))]);
            } catch (UniqueConstraintViolationException) {
                // colisión de código: reintenta
            }
        }
        throw new \RuntimeException('No se pudo generar un código de referido.');
    }

    /** Registra la invitación al inscribirse. Devuelve el evento (pendiente o rechazado con motivo) o null si no aplica. */
    public function register(string $code, Customer $referred, LoyaltyProgram $program, bool $isNewCustomer, ?string $ip): ?ReferralEvent
    {
        if (! $this->isEnabled($program)) {
            return null;
        }
        $referralCode = ReferralCode::withoutGlobalScopes()->with(['customer' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('tenant_id', $program->tenant_id)->where('code', strtoupper(trim($code)))->first();
        if (! $referralCode || $referralCode->loyalty_program_id !== $program->id) {
            return null;
        }

        $referrer = $referralCode->customer;
        $settings = self::settings($program);
        $ipHash = $ip ? hash('sha256', $ip.config('app.key')) : null;

        $reason = match (true) {
            $referrer->id === $referred->id
                || ($referrer->phone && $referrer->phone === $referred->phone)
                || ($referrer->email && $referrer->email === $referred->email) => 'self_referral',
            ! $isNewCustomer => 'existing_customer',
            ReferralEvent::withoutGlobalScopes()->where('referrer_customer_id', $referrer->id)->where('status', '!=', 'rejected')->count() >= $settings['max_per_referrer'] => 'limit_reached',
            $ipHash && ReferralEvent::withoutGlobalScopes()->where('referral_code_id', $referralCode->id)->where('ip_hash', $ipHash)
                ->where('created_at', '>=', now()->subDay())->count() >= 3 => 'suspicious_ip',
            default => null,
        };

        try {
            $event = ReferralEvent::create([
                'tenant_id' => $program->tenant_id,
                'referral_code_id' => $referralCode->id,
                'referrer_customer_id' => $referrer->id,
                'referred_customer_id' => $referred->id,
                'status' => $reason ? 'rejected' : 'pending',
                'reject_reason' => $reason,
                'ip_hash' => $ipHash,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null; // ya fue referido antes
        }
        audit('referral.registered', $event, ['status' => $event->status, 'reason' => $reason], $program->tenant_id);

        return $event;
    }

    /** Tras una compra válida del invitado, premia a ambos (idempotente por referencia). */
    public function qualify(Purchase $purchase): ?ReferralEvent
    {
        if (! $purchase->customer_id || $purchase->status !== 'completed') {
            return null;
        }

        $event = DB::transaction(function () use ($purchase) {
            $event = ReferralEvent::withoutGlobalScopes()->where('tenant_id', $purchase->tenant_id)
                ->where('referred_customer_id', $purchase->customer_id)->where('status', 'pending')->lockForUpdate()->first();
            if (! $event) {
                return null;
            }
            $program = $event->code()->withoutGlobalScopes()->first()->program()->withoutGlobalScopes()->with('tenant.subscription.plan')->first();
            $settings = self::settings($program);
            if ($purchase->amount < $settings['min_purchase'] || ! $this->isEnabled($program)) {
                return null;
            }

            $cards = LoyaltyCard::withoutGlobalScopes()->with('program')->where('loyalty_program_id', $program->id)
                ->whereIn('customer_id', [$event->referrer_customer_id, $event->referred_customer_id])->get()->keyBy('customer_id');
            if ($card = $cards->get($event->referrer_customer_id)) {
                $this->loyalty->bonus($card, (int) $settings['referrer_reward'], OperationContext::system("referral:{$event->id}:referrer"), __('Reward for referring a friend'));
            }
            if ($card = $cards->get($event->referred_customer_id)) {
                $this->loyalty->bonus($card, (int) $settings['referred_reward'], OperationContext::system("referral:{$event->id}:referred"), __('Welcome reward for being invited'));
            }
            $event->forceFill(['status' => 'rewarded', 'qualifying_purchase_id' => $purchase->id, 'rewarded_at' => now()])->save();

            return $event;
        });

        if ($event) {
            $referrer = Customer::withoutGlobalScopes()->find($event->referrer_customer_id);
            app(AutomationEngine::class)->trigger('referral_rewarded', $referrer, null, "referral:{$event->id}");
        }

        return $event;
    }
}
