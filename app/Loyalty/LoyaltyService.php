<?php

namespace App\Loyalty;

use App\Events\CardIssued;
use App\Events\LoyaltyTransactionRecorded;
use App\Events\PurchaseRecorded;
use App\Events\RewardRedeemed;
use App\Events\TierChanged;
use App\Loyalty\Types\CashbackType;
use App\Loyalty\Types\MembershipType;
use App\Models\Customer;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use App\Models\ProgramTier;
use App\Models\Purchase;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Wallet\WalletSyncService;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Único punto de escritura del libro mayor de fidelización.
 *
 * Garantías:
 *  - Cada operación corre en una transacción con la tarjeta bloqueada (SELECT ... FOR UPDATE): las operaciones
 *    concurrentes sobre una misma tarjeta se serializan y el saldo nunca queda negativo.
 *  - Idempotencia: la referencia de la operación es única por empresa. Repetirla devuelve el resultado original.
 *  - Los movimientos son inmutables; las correcciones son reversiones compensatorias auditadas.
 */
class LoyaltyService
{
    public function issueCard(LoyaltyProgram $program, Customer $customer, OperationContext $ctx, int $initialAmount = 0): LoyaltyCard
    {
        if ($program->tenant_id !== $customer->tenant_id) {
            throw new LoyaltyException(__('The customer and the program belong to different businesses.'), 'tenant_mismatch', 403);
        }
        if (! $program->isActive()) {
            throw new LoyaltyException(__('The program is not active.'), 'program_inactive');
        }
        if ($existing = $this->existingCard($program, $customer)) {
            return $existing;
        }

        try {
            $card = DB::transaction(function () use ($program, $customer, $ctx, $initialAmount) {
                $engine = $program->engine();
                $card = new LoyaltyCard([
                    'loyalty_program_id' => $program->id,
                    'customer_id' => $customer->id,
                    'serial' => LoyaltyCard::newSerial(),
                    'public_token' => LoyaltyCard::newPublicToken(),
                    'status' => 'active',
                    'branch_id' => $ctx->branchId,
                    'expires_at' => ($days = $engine->validDays($program)) ? now()->addDays($days) : null,
                ]);
                $card->tenant_id = $program->tenant_id;
                $card->save();
                $card->setRelation('program', $program)->setRelation('customer', $customer);

                $initial = $engine->initialUnits($program) + max(0, $initialAmount);
                // Membresía: el primer periodo empieza al inscribirse, salvo que se cobre aparte (entonces arranca con «Renovar»).
                if ($engine instanceof MembershipType && $program->cfg('uses_on_enroll')) {
                    $initial += $engine->includedUses($card);
                    $card->expires_at = now()->addDays((int) $program->cfg('period_days'));
                }
                if ($initial > 0) {
                    $this->post($card, 'credit', $initial, $ctx->withReference("issue:{$card->id}"), ['description' => __('Opening balance')]);
                }
                if ($program->welcome_bonus > 0 && in_array($engine->key(), ['stamps', 'points', 'cashback'], true)) {
                    $this->post($card, 'bonus', $program->welcome_bonus, $ctx->withReference("welcome:{$card->id}"), ['description' => __('Welcome gift')]);
                }
                $card->save();

                return $card;
            });
        } catch (UniqueConstraintViolationException) {
            return $this->existingCard($program, $customer); // emisión concurrente: gana la primera
        }

        CardIssued::dispatch($card);
        audit('card.issued', $card, ['program_id' => $program->id, 'customer_id' => $customer->id, 'channel' => $ctx->channel]);

        return $card;
    }

    public function recordPurchase(LoyaltyCard $card, int $amount, OperationContext $ctx, ?string $externalReference = null, array $items = []): OperationResult
    {
        if ($amount <= 0) {
            throw new LoyaltyException(__('The purchase amount must be greater than zero.'), 'invalid_amount');
        }
        $this->assertOperation($card, 'purchase');

        $tierChange = null;
        try {
            $result = DB::transaction(function () use ($card, $amount, $ctx, $externalReference, $items, &$tierChange) {
                $card = $this->lock($card);
                if ($tx = $this->replay($card, $ctx)) {
                    return new OperationResult($card, $tx, $tx->purchase, discount: $tx->purchase?->discount_amount ?? 0, replayed: true);
                }
                $this->assertUsable($card);
                $this->guardFrequency($card, $ctx);

                $earn = $card->engine()->earnForPurchase($card, $amount, $ctx);
                $purchase = Purchase::create([
                    'tenant_id' => $card->tenant_id,
                    'customer_id' => $card->customer_id,
                    'loyalty_card_id' => $card->id,
                    'branch_id' => $ctx->branchId,
                    'user_id' => $ctx->userId,
                    'api_key_id' => $ctx->apiKeyId,
                    'amount' => $amount,
                    'currency' => $card->program->tenant->currency,
                    'discount_amount' => $earn->discount,
                    'external_reference' => $externalReference,
                    'channel' => $ctx->channel,
                    'status' => 'completed',
                    'purchased_at' => $ctx->at,
                ]);
                foreach ($items as $item) {
                    $purchase->items()->create($item);
                }

                $card->lifetime_spend += $amount;
                $tierChange = $this->refreshTier($card);
                $tx = $this->post($card, 'earn', $earn->units, $ctx, [
                    'purchase_id' => $purchase->id,
                    'rule_snapshot' => $earn->snapshot + ['amount' => $amount, 'discount' => $earn->discount],
                    'description' => __('Purchase of :amount', ['amount' => money($amount, $purchase->currency)]),
                ]);

                return new OperationResult($card, $tx, $purchase, discount: $earn->discount, newTier: $tierChange && $card->tier ? $card->tier->name : null);
            });
        } catch (UniqueConstraintViolationException) {
            throw new LoyaltyException(__('A purchase with that external reference already exists.'), 'duplicate_purchase', 409);
        }

        if (! $result->replayed) {
            PurchaseRecorded::dispatch($result->purchase);
            $tierChange && TierChanged::dispatch($result->card, ...$tierChange);
        }

        return $result;
    }

    /** Sellos o puntos manuales sin compra (p. ej. "un sello por visita"). Sujeto a las mismas protecciones. */
    public function addUnits(LoyaltyCard $card, int $units, OperationContext $ctx, ?string $description = null): OperationResult
    {
        $description ??= __('Manual credit');
        $this->assertOperation($card, 'add_units');
        $max = (int) $card->program->cfg('max_stamps_per_purchase', 5);
        if ($units < 1 || $units > $max) {
            throw new LoyaltyException(__('You can credit between 1 and :max per operation.', ['max' => $max]), 'invalid_amount');
        }

        return $this->mutate($card, $ctx, function (LoyaltyCard $card) use ($units, $ctx, $description) {
            $this->guardFrequency($card, $ctx);

            return $this->post($card, 'earn', $units, $ctx, ['description' => $description, 'rule_snapshot' => ['type' => 'manual']]);
        });
    }

    /** Bono (cumpleaños, referidos, automatizaciones). Idempotente por referencia; solo sellos, puntos y cashback. */
    public function bonus(LoyaltyCard $card, int $units, OperationContext $ctx, string $description): ?OperationResult
    {
        if ($units <= 0 || ! in_array($card->engine()->key(), ['stamps', 'points', 'cashback'], true)) {
            return null;
        }

        return $this->mutate($card, $ctx, fn (LoyaltyCard $card) => $this->post($card, 'bonus', $units, $ctx, ['description' => $description]));
    }

    /** Carga o recarga de una tarjeta de regalo. */
    public function loadGiftCard(LoyaltyCard $card, int $amount, OperationContext $ctx): OperationResult
    {
        $this->assertOperation($card, 'credit');
        if ($amount <= 0) {
            throw new LoyaltyException(__('The amount must be greater than zero.'), 'invalid_amount');
        }

        return $this->mutate($card, $ctx, function (LoyaltyCard $card) use ($amount, $ctx) {
            $p = $card->program;
            if (! $p->cfg('allow_reload') && $card->lifetime_earned > 0) {
                throw new LoyaltyException(__('This gift card does not allow top-ups.'), 'reload_not_allowed');
            }
            if ($card->balance + $amount > $p->cfg('max_balance')) {
                throw new LoyaltyException(__('The top-up exceeds the maximum allowed balance of :amount.', ['amount' => money($p->cfg('max_balance'), $p->tenant->currency)]), 'max_balance');
            }

            return $this->post($card, 'credit', $amount, $ctx, ['description' => __('Balance top-up')]);
        });
    }

    /** Nuevo paquete de visitas o renovación de membresía. */
    public function renew(LoyaltyCard $card, OperationContext $ctx): OperationResult
    {
        $this->assertOperation($card, 'renew');

        return $this->mutate($card, $ctx, function (LoyaltyCard $card) use ($ctx) {
            $engine = $card->engine();
            if ($engine instanceof MembershipType) {
                // Los usos no acumulan entre periodos: vencen los restantes y se acreditan los del nivel.
                if ($card->balance > 0) {
                    $this->post($card, 'expiration', -$card->balance, $ctx->withReference($ctx->reference.':expire'), ['description' => __('End of period')]);
                }
                $card->expires_at = now()->addDays((int) $card->program->cfg('period_days'));
                $card->status = 'active';

                return $this->post($card, 'credit', $engine->includedUses($card), $ctx, ['description' => __('Membership renewal')]);
            }

            $days = $engine->validDays($card->program);
            $card->expires_at = $days ? now()->addDays($days) : null;
            $card->status = 'active';
            // Con precio de referencia, el paquete cuenta como venta en reportes (y se anula si se revierte).
            $price = (int) $card->program->cfg('package_price');
            $purchase = $price > 0 ? Purchase::create([
                'tenant_id' => $card->tenant_id, 'customer_id' => $card->customer_id, 'loyalty_card_id' => $card->id,
                'branch_id' => $ctx->branchId, 'user_id' => $ctx->userId, 'api_key_id' => $ctx->apiKeyId,
                'amount' => $price, 'currency' => $card->program->tenant->currency, 'discount_amount' => 0,
                'channel' => $ctx->channel, 'status' => 'completed', 'purchased_at' => $ctx->at,
            ]) : null;
            $card->lifetime_spend += $price;

            return $this->post($card, 'credit', (int) $card->program->cfg('package_size'), $ctx, ['description' => __('New pack'), 'purchase_id' => $purchase?->id]);
        }, allowExpired: true);
    }

    /** Consumo: saldo de regalo, cashback aplicado, una visita o un uso de membresía. */
    public function debit(LoyaltyCard $card, int $units, OperationContext $ctx, ?string $description = null, ?int $purchaseAmount = null): OperationResult
    {
        $description ??= __('Usage');
        $this->assertOperation($card, 'debit');
        if ($units <= 0) {
            throw new LoyaltyException(__('The quantity must be greater than zero.'), 'invalid_amount');
        }

        return $this->mutate($card, $ctx, function (LoyaltyCard $card) use ($units, $ctx, $description, $purchaseAmount) {
            $engine = $card->engine();
            if ($engine instanceof CashbackType) {
                if ($purchaseAmount === null || $units > $engine->maxRedeemable($card, $purchaseAmount)) {
                    throw new LoyaltyException(__('The most balance you can apply to this purchase is :amount.', [
                        'amount' => money($engine->maxRedeemable($card, (int) $purchaseAmount), $card->program->tenant->currency),
                    ]), 'redeem_limit');
                }
            }

            return $this->post($card, 'debit', -$units, $ctx, ['description' => $description, 'rule_snapshot' => $purchaseAmount ? ['purchase_amount' => $purchaseAmount] : null]);
        });
    }

    public function redeemReward(LoyaltyCard $card, Reward $reward, OperationContext $ctx): OperationResult
    {
        $this->assertOperation($card, 'redeem');
        if ($reward->loyalty_program_id !== $card->loyalty_program_id || ! $reward->is_active) {
            throw new LoyaltyException(__('The reward is not available for this card.'), 'reward_unavailable');
        }

        $result = DB::transaction(function () use ($card, $reward, $ctx) {
            $card = $this->lock($card);
            if ($tx = $this->replay($card, $ctx)) {
                return new OperationResult($card, $tx, redemption: $tx->redemption?->load('reward'), replayed: true);
            }
            $this->assertUsable($card);

            if ($reward->min_tier_id && ($card->tier?->threshold ?? -1) < $reward->minTier->threshold) {
                throw new LoyaltyException(__('This reward requires the :tier tier.', ['tier' => $reward->minTier->name]), 'tier_required');
            }
            if ($reward->max_per_customer && RewardRedemption::withoutGlobalScopes()->where('loyalty_card_id', $card->id)
                ->where('reward_id', $reward->id)->where('status', 'redeemed')->count() >= $reward->max_per_customer) {
                throw new LoyaltyException(__('The customer has already reached the redemption limit for this reward.'), 'reward_limit');
            }
            if ($card->balance < $reward->cost) {
                throw new LoyaltyException(__('Insufficient balance for this reward.'), 'insufficient_balance');
            }
            if ($reward->stock !== null && Reward::withoutGlobalScopes()->whereKey($reward->id)->where('stock', '>', 0)->decrement('stock') === 0) {
                throw new LoyaltyException(__('The reward is out of stock.'), 'out_of_stock');
            }

            $tx = $this->post($card, 'redeem', -$reward->cost, $ctx, ['description' => __('Redemption: :reward', ['reward' => $reward->name]), 'rule_snapshot' => ['reward_id' => $reward->id, 'cost' => $reward->cost]]);
            $redemption = RewardRedemption::create([
                'tenant_id' => $card->tenant_id,
                'loyalty_card_id' => $card->id,
                'reward_id' => $reward->id,
                'loyalty_transaction_id' => $tx->id,
                'code' => strtoupper(Str::random(8)),
                'status' => 'redeemed',
                'branch_id' => $ctx->branchId,
                'user_id' => $ctx->userId,
            ])->setRelation('reward', $reward);

            return new OperationResult($card, $tx, redemption: $redemption);
        });

        if (! $result->replayed) {
            RewardRedeemed::dispatch($result->redemption);
            audit('reward.redeemed', $result->redemption, ['card_id' => $card->id, 'reward' => $reward->name]);
        }

        return $result;
    }

    /** Usa una tarjeta tipo cupón (un solo uso) sobre una compra y devuelve el descuento a aplicar. */
    public function useCoupon(LoyaltyCard $card, int $purchaseAmount, OperationContext $ctx): OperationResult
    {
        $this->assertOperation($card, 'use_coupon');

        $result = DB::transaction(function () use ($card, $purchaseAmount, $ctx) {
            $card = $this->lock($card);
            if ($tx = $this->replay($card, $ctx)) {
                return new OperationResult($card, $tx, $tx->purchase, discount: $tx->purchase?->discount_amount ?? 0, replayed: true);
            }
            $this->assertUsable($card);
            if ($card->balance < 1) {
                throw new LoyaltyException(__('The coupon has already been used.'), 'coupon_used');
            }
            if ($purchaseAmount < $card->program->cfg('min_purchase')) {
                throw new LoyaltyException(__("The purchase is below the coupon's minimum (:amount).", ['amount' => money($card->program->cfg('min_purchase'), $card->program->tenant->currency)]), 'below_min_purchase');
            }

            $discount = $card->engine()->discountFor($card, $purchaseAmount);
            $purchase = Purchase::create([
                'tenant_id' => $card->tenant_id, 'customer_id' => $card->customer_id, 'loyalty_card_id' => $card->id,
                'branch_id' => $ctx->branchId, 'user_id' => $ctx->userId, 'api_key_id' => $ctx->apiKeyId,
                'amount' => $purchaseAmount, 'currency' => $card->program->tenant->currency, 'discount_amount' => $discount,
                'channel' => $ctx->channel, 'status' => 'completed', 'purchased_at' => $ctx->at,
            ]);
            $card->lifetime_spend += $purchaseAmount;
            $card->status = 'used';
            $tx = $this->post($card, 'redeem', -1, $ctx, ['purchase_id' => $purchase->id, 'description' => __('Coupon used'), 'rule_snapshot' => ['discount' => $discount, 'offer' => $card->program->cfg('offer_title')]]);

            return new OperationResult($card, $tx, $purchase, discount: $discount);
        });

        if (! $result->replayed) {
            PurchaseRecorded::dispatch($result->purchase);
        }

        return $result;
    }

    /** Ajuste manual con motivo (solo roles con cards.reverse). */
    public function adjust(LoyaltyCard $card, int $units, OperationContext $ctx, string $reason): OperationResult
    {
        if ($units === 0 || trim($reason) === '') {
            throw new LoyaltyException(__('An adjustment requires a non-zero quantity and a reason.'), 'invalid_adjustment');
        }

        $result = $this->mutate($card, $ctx, fn (LoyaltyCard $card) => $this->post($card, 'adjustment', $units, $ctx, ['description' => __('Adjustment: :reason', ['reason' => $reason])]), allowExpired: true);
        audit('transaction.adjusted', $result->transaction, ['units' => $units, 'reason' => $reason]);

        return $result;
    }

    /** Reversión compensatoria: nunca borra ni modifica el movimiento original. */
    public function reverse(LoyaltyTransaction $original, OperationContext $ctx, string $reason): OperationResult
    {
        if (! $original->isReversible()) {
            throw new LoyaltyException(__('This type of transaction cannot be reversed.'), 'not_reversible');
        }
        if (trim($reason) === '') {
            throw new LoyaltyException(__('Enter the reason for the reversal.'), 'reason_required');
        }
        $ctx = $ctx->withReference("reversal:{$original->id}");

        $result = DB::transaction(function () use ($original, $ctx, $reason) {
            $card = $this->lock($original->card);
            if ($tx = $this->replay($card, $ctx)) {
                return new OperationResult($card, $tx, replayed: true);
            }

            $amount = -$original->amount;
            if ($card->balance + $amount < 0) {
                throw new LoyaltyException(__('Cannot reverse: the resulting balance would be negative (it was already used). Use a manual adjustment.'), 'insufficient_balance');
            }
            if ($original->amount > 0 && in_array($original->type, ['earn', 'bonus', 'credit'], true)) {
                $card->lifetime_earned = max(0, $card->lifetime_earned - $original->amount);
            }

            $tierChange = null;
            if ($purchase = $original->purchase) {
                $purchase->forceFill(['status' => 'reversed'])->save();
                $card->lifetime_spend = max(0, $card->lifetime_spend - $purchase->amount);
                $tierChange = $this->refreshTier($card);
                if ($card->status === 'used') {
                    $card->status = 'active';
                }
            }
            if ($redemption = $original->redemption) {
                $redemption->forceFill(['status' => 'reversed'])->save();
                Reward::withoutGlobalScopes()->whereKey($redemption->reward_id)->whereNotNull('stock')->increment('stock');
            }

            $tx = $this->post($card, 'reversal', $amount, $ctx, [
                'reverses_transaction_id' => $original->id,
                'purchase_id' => $original->purchase_id,
                'description' => __('Reversal: :reason', ['reason' => $reason]),
            ]);
            $tierChange && TierChanged::dispatch($card, ...$tierChange);

            return new OperationResult($card, $tx);
        });

        if (! $result->replayed) {
            audit('transaction.reversed', $original, ['reversal_id' => $result->transaction->id, 'reason' => $reason]);
        }

        return $result;
    }

    /** Vence el saldo completo de la tarjeta (inactividad o fin de vigencia). */
    public function expire(LoyaltyCard $card, string $reason, bool $markExpired = false): ?OperationResult
    {
        return DB::transaction(function () use ($card, $reason, $markExpired) {
            $card = $this->lock($card);
            if ($markExpired) {
                $card->status = 'expired';
                $card->save();
            }
            if ($card->balance <= 0) {
                return null;
            }
            $ctx = OperationContext::system("expire:{$card->id}:".$card->transactions()->max('id'));
            $tx = $this->post($card, 'expiration', -$card->balance, $ctx, ['description' => $reason]);

            return new OperationResult($card, $tx);
        });
    }

    /** Suma del libro mayor vs. saldo en caché. */
    public function reconcile(LoyaltyCard $card): array
    {
        $ledger = (int) LoyaltyTransaction::withoutGlobalScopes()->where('loyalty_card_id', $card->id)->sum('amount');

        return ['card_id' => $card->id, 'cached' => (int) $card->balance, 'ledger' => $ledger, 'ok' => $ledger === (int) $card->balance];
    }

    // --- Operaciones administrativas (API v1) ----------------------------------------------------------------

    /** Acreditación manual sin compra: puntos y cashback (acumulación) o visitas (abono al paquete). */
    public function grant(LoyaltyCard $card, int $units, OperationContext $ctx, ?string $description = null): OperationResult
    {
        $description ??= __('Manual credit');
        $type = match ($card->engine()->key()) {
            'points', 'cashback' => 'earn',
            'visits' => 'credit',
            default => throw new LoyaltyException(__('Operation not available for :type.', ['type' => mb_strtolower($card->engine()->label())]), 'operation_not_supported'),
        };
        if ($units < 1 || $units > 100000000) {
            throw new LoyaltyException(__('The quantity must be between 1 and 100,000,000.'), 'invalid_amount');
        }

        return $this->mutate($card, $ctx, fn (LoyaltyCard $card) => $this->post($card, $type, $units, $ctx, ['description' => $description, 'rule_snapshot' => ['type' => 'manual']]));
    }

    /** Membresía: repone los usos del periodo hasta los incluidos en el nivel, sin cambiar la vigencia. */
    public function restoreUses(LoyaltyCard $card, OperationContext $ctx): OperationResult
    {
        $engine = $card->engine();
        if (! $engine instanceof MembershipType) {
            throw new LoyaltyException(__('Operation available only for memberships.'), 'operation_not_supported');
        }

        return $this->mutate($card, $ctx, function (LoyaltyCard $card) use ($engine, $ctx) {
            $missing = $engine->includedUses($card) - (int) $card->balance;
            if ($missing <= 0) {
                throw new LoyaltyException(__('The card already has all the uses for the period.'), 'nothing_to_restore');
            }

            return $this->post($card, 'credit', $missing, $ctx, ['description' => __('Uses restored')]);
        });
    }

    /** Estado administrativo: active|suspended|revoked. Revocada y usada son estados finales. No toca el saldo. */
    public function setStatus(LoyaltyCard $card, string $status, string $reason = ''): LoyaltyCard
    {
        if (! in_array($status, ['active', 'suspended', 'revoked'], true)) {
            throw new LoyaltyException(__('Card status not allowed.'), 'invalid_status');
        }
        $from = null;
        $card = DB::transaction(function () use ($card, $status, &$from) {
            $card = $this->lockAdministrable($card, $status);
            if ($status === 'active' && $card->expires_at?->isPast()) {
                throw new LoyaltyException(__('The card has expired: send a future expires_at.'), 'card_expired');
            }
            $from = $card->status;
            $card->status = $status;
            $card->save();

            return $card;
        });
        if ($from !== $status) {
            audit($status === 'revoked' ? 'card.revoked' : 'card.status_changed', $card, ['from' => $from, 'to' => $status, 'reason' => $reason]);
            app(WalletSyncService::class)->cardChanged($card);
        }

        return $card;
    }

    /** Fija la fecha de vencimiento (null = sin vencimiento). Una tarjeta vencida con fecha futura vuelve a quedar activa. */
    public function setExpiration(LoyaltyCard $card, ?CarbonInterface $expiresAt): LoyaltyCard
    {
        $card = DB::transaction(function () use ($card, $expiresAt) {
            $card = $this->lockAdministrable($card);
            $card->expires_at = $expiresAt;
            if ($card->status === 'expired' && ($expiresAt === null || $expiresAt->isFuture())) {
                $card->status = 'active';
            }
            $card->save();

            return $card;
        });
        audit('card.expiration_set', $card, ['expires_at' => $expiresAt?->toIso8601String()]);
        app(WalletSyncService::class)->cardChanged($card);

        return $card;
    }

    /**
     * Asigna un nivel manualmente (null = sin nivel). En membresías `periodDays` reinicia el periodo desde hoy.
     * Si el programa sube de nivel automáticamente por gasto, la siguiente compra puede recalcularlo.
     */
    public function setTier(LoyaltyCard $card, ?ProgramTier $tier, ?int $periodDays = null): LoyaltyCard
    {
        if (! $card->engine()->usesTiers()) {
            throw new LoyaltyException(__('This program does not use tiers.'), 'operation_not_supported');
        }
        if ($tier && $tier->loyalty_program_id !== $card->loyalty_program_id) {
            throw new LoyaltyException(__("The tier does not belong to the card's program."), 'tier_mismatch');
        }
        $from = null;
        $card = DB::transaction(function () use ($card, $tier, $periodDays, &$from) {
            $card = $this->lockAdministrable($card);
            $from = $card->program_tier_id;
            $card->program_tier_id = $tier?->id;
            $card->setRelation('tier', $tier);
            if ($periodDays && $card->engine() instanceof MembershipType) {
                $card->expires_at = now()->addDays($periodDays);
                $card->status = $card->status === 'expired' ? 'active' : $card->status;
            }
            $card->save();

            return $card;
        });
        if ($from !== $tier?->id) {
            TierChanged::dispatch($card, $from, $tier?->id);
        }
        audit('card.tier_set', $card, ['from' => $from, 'to' => $tier?->id, 'period_days' => $periodDays]);
        app(WalletSyncService::class)->cardChanged($card);

        return $card;
    }

    // ---------------------------------------------------------------------------------------------------------

    private function lockAdministrable(LoyaltyCard $card, ?string $target = null): LoyaltyCard
    {
        $card = $this->lock($card);
        if (in_array($card->status, ['revoked', 'used'], true) && $card->status !== $target) {
            throw new LoyaltyException(__('The card is :status and can no longer be changed.', ['status' => mb_strtolower($card->statusLabel())]), 'card_final_state');
        }

        return $card;
    }

    private function mutate(LoyaltyCard $card, OperationContext $ctx, callable $operation, bool $allowExpired = false): OperationResult
    {
        return DB::transaction(function () use ($card, $ctx, $operation, $allowExpired) {
            $card = $this->lock($card);
            if ($tx = $this->replay($card, $ctx)) {
                return new OperationResult($card, $tx, replayed: true);
            }
            if (! $allowExpired) {
                $this->assertUsable($card);
            } elseif (in_array($card->status, ['revoked', 'suspended'], true)) {
                throw new LoyaltyException(__('The card is :status.', ['status' => mb_strtolower($card->statusLabel())]), 'card_inactive');
            } else {
                $this->assertNotArchived($card);
            }

            return new OperationResult($card, $operation($card));
        });
    }

    private function post(LoyaltyCard $card, string $type, int $amount, OperationContext $ctx, array $attributes = []): LoyaltyTransaction
    {
        $balance = $card->balance + $amount;
        if ($balance < 0) {
            throw new LoyaltyException(__('Insufficient balance. Available: :balance.', ['balance' => $card->engine()->formatUnits($card->balance, $card->program->tenant->currency)]), 'insufficient_balance');
        }

        try {
            $tx = LoyaltyTransaction::create($attributes + [
                'tenant_id' => $card->tenant_id,
                'loyalty_card_id' => $card->id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $balance,
                'reference' => $ctx->reference,
                'branch_id' => $ctx->branchId,
                'user_id' => $ctx->userId,
                'api_key_id' => $ctx->apiKeyId,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new LoyaltyException(__('Duplicate operation: the reference has already been used.'), 'duplicate_reference', 409);
        }

        $card->balance = $balance;
        if ($amount > 0 && in_array($type, ['earn', 'bonus', 'credit'], true)) {
            $card->lifetime_earned += $amount;
        }
        $card->last_activity_at = now();
        $card->save();

        LoyaltyTransactionRecorded::dispatch($tx);

        return $tx;
    }

    private function lock(LoyaltyCard $card): LoyaltyCard
    {
        $program = $card->program->loadMissing('rules', 'rewards', 'tiers', 'tenant');
        $locked = LoyaltyCard::withoutGlobalScopes()->whereKey($card->getKey())->lockForUpdate()->firstOrFail();
        $locked->setRelation('program', $program);
        $locked->setRelation('customer', $card->relationLoaded('customer') ? $card->customer : $card->customer()->withoutGlobalScopes()->first());
        $locked->setRelation('tier', $program->tiers->firstWhere('id', $locked->program_tier_id));

        return $locked;
    }

    private function replay(LoyaltyCard $card, OperationContext $ctx): ?LoyaltyTransaction
    {
        $tx = LoyaltyTransaction::withoutGlobalScopes()->where('tenant_id', $card->tenant_id)->where('reference', $ctx->reference)->first();
        if ($tx && $tx->loyalty_card_id !== $card->id) {
            throw new LoyaltyException(__('The reference was already used in another operation.'), 'reference_conflict', 409);
        }

        return $tx;
    }

    private function existingCard(LoyaltyProgram $program, Customer $customer): ?LoyaltyCard
    {
        return LoyaltyCard::withoutGlobalScopes()->where('loyalty_program_id', $program->id)->where('customer_id', $customer->id)->first();
    }

    private function assertOperation(LoyaltyCard $card, string $operation): void
    {
        if (! in_array($operation, $card->engine()->operations(), true)) {
            throw new LoyaltyException(__('Operation not available for :type.', ['type' => mb_strtolower($card->engine()->label())]), 'operation_not_supported');
        }
    }

    private function assertUsable(LoyaltyCard $card): void
    {
        $this->assertNotArchived($card);
        if (! $card->isUsable()) {
            throw new LoyaltyException(__('The card is not active (:status).', ['status' => mb_strtolower($card->expires_at?->isPast() ? __('Expired') : $card->statusLabel())]), 'card_inactive');
        }
        if (! $card->program->tenant->subscription?->isOperational()) {
            throw new LoyaltyException(__("The business's subscription is not active."), 'subscription_inactive', 402);
        }
    }

    /** Un programa archivado queda congelado (solo se revierten movimientos) hasta que se restaura en el panel. */
    private function assertNotArchived(LoyaltyCard $card): void
    {
        if ($card->program->status === 'archived') {
            throw new LoyaltyException(__('The program is archived: restore it to use its cards again.'), 'program_archived');
        }
    }

    /** Protección contra escaneos repetidos y abuso: espera mínima y tope diario de acumulaciones por tarjeta. */
    private function guardFrequency(LoyaltyCard $card, OperationContext $ctx): void
    {
        if (! in_array($ctx->channel, ['scanner', 'staff'], true)) {
            return; // la API se protege con external_reference e Idempotency-Key
        }
        $tenant = $card->program->tenant;
        $earns = LoyaltyTransaction::withoutGlobalScopes()->where('loyalty_card_id', $card->id)->where('type', 'earn');

        $cooldown = (int) $tenant->setting('operations.scan_cooldown_seconds');
        $last = (clone $earns)->latest('id')->value('created_at');
        if ($cooldown > 0 && $last && now()->diffInSeconds($last, true) < $cooldown) {
            throw new LoyaltyException(__('This card already earned less than :seconds seconds ago. If this is a different purchase, wait a few seconds.', ['seconds' => $cooldown]), 'scan_cooldown', 429);
        }

        $maxPerDay = (int) $tenant->setting('operations.max_earn_operations_per_day');
        $today = now($tenant->timezone);
        if ($maxPerDay > 0 && (clone $earns)->whereBetween('created_at', [$today->copy()->startOfDay()->utc(), $today->copy()->endOfDay()->utc()])->count() >= $maxPerDay) {
            throw new LoyaltyException(__('The card reached the maximum of :max earnings per day.', ['max' => $maxPerDay]), 'daily_limit', 429);
        }
    }

    /** @return array{0: ?int, 1: ?int}|null [nivel anterior, nivel nuevo] si cambió. */
    private function refreshTier(LoyaltyCard $card): ?array
    {
        $engine = $card->engine();
        if (! $engine->usesTiers() || ($engine instanceof MembershipType && ! $card->program->cfg('auto_tier_by_spend'))) {
            return null;
        }
        $tier = $card->program->tiers->filter(fn ($t) => $t->threshold <= $card->lifetime_spend)->sortByDesc('threshold')->first();
        if ($tier?->id === $card->program_tier_id) {
            return null;
        }
        $from = $card->program_tier_id;
        $card->program_tier_id = $tier?->id;
        $card->setRelation('tier', $tier);

        return [$from, $tier?->id];
    }
}
