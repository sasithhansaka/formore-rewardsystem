<?php

namespace App\Marketing;

use App\Jobs\RunAutomation;
use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Models\AutomationExecution;
use App\Models\AutomationRule;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\Purchase;
use App\Models\Tenant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Automatizaciones: disparador → condiciones → acción, con retraso, enfriamiento y máximo por cliente.
 * Cada disparo tiene una clave de deduplicación: el mismo evento nunca ejecuta dos veces la misma regla.
 */
class AutomationEngine
{
    public function __construct(private MessageSender $sender, private LoyaltyService $loyalty) {}

    public function trigger(string $trigger, Customer $customer, ?LoyaltyCard $card, string $dedupeKey): int
    {
        $rules = AutomationRule::withoutGlobalScopes()->with('tenant.subscription.plan')
            ->where('tenant_id', $customer->tenant_id)->where('trigger', $trigger)->where('is_active', true)->get();

        return $rules->filter(fn (AutomationRule $rule) => $this->schedule($rule, $customer, $card, $dedupeKey))->count();
    }

    public function schedule(AutomationRule $rule, Customer $customer, ?LoyaltyCard $card, string $dedupeKey): ?AutomationExecution
    {
        if (! $rule->tenant->hasFeature('automations') || ! $rule->tenant->subscription?->isOperational() || ! $this->matches($rule, $customer, $card)) {
            return null;
        }

        $previous = AutomationExecution::withoutGlobalScopes()->where('automation_rule_id', $rule->id)
            ->where('customer_id', $customer->id)->whereIn('status', ['scheduled', 'done']);
        if ($rule->max_per_customer && (clone $previous)->count() >= $rule->max_per_customer) {
            return null;
        }
        if ($rule->cooldown_days && (clone $previous)->where('created_at', '>=', now()->subDays($rule->cooldown_days))->exists()) {
            return null;
        }

        try {
            $execution = AutomationExecution::create([
                'tenant_id' => $rule->tenant_id,
                'automation_rule_id' => $rule->id,
                'customer_id' => $customer->id,
                'loyalty_card_id' => $card?->id,
                'dedupe_key' => mb_substr($dedupeKey, 0, 100),
                'status' => 'scheduled',
                'scheduled_for' => now()->addMinutes($rule->delay_minutes),
            ]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }

        RunAutomation::dispatch($execution->id)->delay($execution->scheduled_for);

        return $execution;
    }

    public function execute(AutomationExecution $execution): void
    {
        // Reserva atómica: si dos workers toman la misma ejecución, solo uno la procesa.
        if (AutomationExecution::withoutGlobalScopes()->whereKey($execution->id)->where('status', 'scheduled')->update(['status' => 'running']) === 0) {
            return;
        }
        $execution->load(['rule' => fn ($q) => $q->withoutGlobalScopes(), 'customer' => fn ($q) => $q->withoutGlobalScopes()->with('tenant'), 'card' => fn ($q) => $q->withoutGlobalScopes()]);
        $rule = $execution->rule;
        $config = $rule->action_config;

        if (! $rule->is_active) {
            $result = ['status' => 'skipped', 'reason' => 'rule_disabled'];
        } elseif ($rule->action === 'grant_bonus') {
            $card = $execution->card ?? $execution->customer->cards()->where('status', 'active')->latest('id')->first();
            $op = $card ? $this->loyalty->bonus($card, (int) ($config['amount'] ?? 0), OperationContext::system("automation:{$execution->id}"), $rule->name) : null;
            $result = $op ? ['status' => 'sent'] : ['status' => 'skipped', 'reason' => 'no_eligible_card'];
        } else {
            $result = $this->sender->send($execution->customer, $config['channel'], $config['subject'] ?? null, $config['message'], $execution->card, $rule->isMarketing());
        }

        $execution->forceFill([
            'status' => match ($result['status']) {
                'sent' => 'done', 'failed' => 'failed', default => 'skipped'
            },
            'result' => $result['status'] === 'sent' ? 'sent' : ($result['reason'] ?? $result['status']),
            'channel' => $config['channel'] ?? null,
            'executed_at' => now(),
        ])->save();
    }

    /** Disparadores por tiempo (cumpleaños, inactividad, saldo por vencer). Programado cada hora. */
    public function runTimeTriggers(): array
    {
        $stats = ['birthday' => 0, 'inactive' => 0, 'points_expiring' => 0, 'birthday_bonus' => 0];

        Tenant::with(['subscription.plan', 'subscription.agencySubscription'])->get()->filter(fn (Tenant $t) => $t->subscription?->isOperational())->each(function (Tenant $tenant) use (&$stats) {
            $today = now($tenant->timezone);
            $birthdays = Customer::withoutGlobalScopes()->where('tenant_id', $tenant->id)->whereNull('anonymized_at')
                ->whereMonth('birthday', $today->month)->whereDay('birthday', $today->day);

            // Bono de cumpleaños configurado en el programa (idempotente por referencia en el libro mayor).
            LoyaltyProgram::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('status', 'active')->where('birthday_bonus', '>', 0)->get()
                ->each(function (LoyaltyProgram $program) use ($birthdays, $today, &$stats) {
                    LoyaltyCard::withoutGlobalScopes()->with('program')->where('loyalty_program_id', $program->id)->where('status', 'active')
                        ->whereIn('customer_id', (clone $birthdays)->select('id'))->each(function (LoyaltyCard $card) use ($program, $today, &$stats) {
                            $op = $this->loyalty->bonus($card, $program->birthday_bonus, OperationContext::system("birthday:{$card->id}:{$today->year}"), __('Birthday gift'));
                            $op && ! $op->replayed && $stats['birthday_bonus']++;
                        });
                });

            $rules = AutomationRule::withoutGlobalScopes()->with('tenant.subscription.plan')->where('tenant_id', $tenant->id)->where('is_active', true)
                ->whereIn('trigger', ['birthday', 'inactive', 'points_expiring'])->get();

            foreach ($rules as $rule) {
                $days = max(1, (int) ($rule->trigger_config['days'] ?? 30));
                match ($rule->trigger) {
                    'birthday' => (clone $birthdays)->each(function (Customer $c) use ($rule, $today, &$stats) {
                        $this->schedule($rule, $c, null, "birthday:{$today->year}") && $stats['birthday']++;
                    }),
                    'inactive' => $this->inactiveCustomers($tenant, $days)->each(function ($row) use ($rule, &$stats) {
                        $customer = Customer::withoutGlobalScopes()->find($row->customer_id);
                        $this->schedule($rule, $customer, null, 'inactive:'.substr((string) $row->last_purchase, 0, 10)) && $stats['inactive']++;
                    }),
                    'points_expiring' => $this->expiringCards($tenant, $days)->each(function (LoyaltyCard $card) use ($rule, &$stats) {
                        $this->schedule($rule, $card->customer, $card, 'expiring:'.$card->last_activity_at?->toDateString()) && $stats['points_expiring']++;
                    }),
                };
            }
        });

        return $stats;
    }

    public function matches(AutomationRule $rule, Customer $customer, ?LoyaltyCard $card): bool
    {
        $c = $rule->conditions ?? [];
        if (! empty($c['segments']) && ! in_array($customer->rfm_segment, $c['segments'], true)) {
            return false;
        }
        if (! empty($c['loyalty_program_id'])) {
            $inProgram = $card ? $card->loyalty_program_id === (int) $c['loyalty_program_id']
                : $customer->cards()->where('loyalty_program_id', $c['loyalty_program_id'])->exists();
            if (! $inProgram) {
                return false;
            }
        }
        if (! empty($c['min_balance']) && (! $card || $card->balance < (int) $c['min_balance'])) {
            return false;
        }

        return true;
    }

    /** Clientes cuya última compra fue hace al menos N días (una vez por episodio de inactividad). */
    private function inactiveCustomers(Tenant $tenant, int $days)
    {
        return Purchase::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('status', 'completed')->whereNotNull('customer_id')
            ->groupBy('customer_id')->havingRaw('MAX(purchased_at) <= ?', [now()->subDays($days)])
            ->havingRaw('MAX(purchased_at) > ?', [now()->subDays($days + 30)]) // ventana: no reactivar eternamente
            ->select('customer_id', DB::raw('MAX(purchased_at) as last_purchase'))->limit(5000)->get();
    }

    /** Tarjetas con saldo que vence por inactividad dentro de N días. */
    private function expiringCards(Tenant $tenant, int $days)
    {
        return LoyaltyCard::withoutGlobalScopes()->with(['customer' => fn ($q) => $q->withoutGlobalScopes(), 'program'])
            ->where('loyalty_cards.tenant_id', $tenant->id)->where('status', 'active')->where('balance', '>', 0)
            ->whereHas('program', fn ($q) => $q->withoutGlobalScopes()->whereIn('type', ['points', 'cashback']))
            ->get()
            ->filter(function (LoyaltyCard $card) use ($days) {
                $expDays = (int) $card->program->cfg('expiration_days');
                if ($expDays <= 0 || ! $card->last_activity_at) {
                    return false;
                }
                $expiresAt = $card->last_activity_at->copy()->addDays($expDays);

                return $expiresAt->isFuture() && $expiresAt->lte(now()->addDays($days));
            });
    }
}
