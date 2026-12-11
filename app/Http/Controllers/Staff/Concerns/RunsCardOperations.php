<?php

namespace App\Http\Controllers\Staff\Concerns;

use App\Crm\CustomerService;
use App\Loyalty\CouponService;
use App\Loyalty\LoyaltyException;
use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Loyalty\OperationResult;
use App\Models\Branch;
use App\Models\Coupon;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use App\Models\Reward;
use App\Models\RewardRedemption;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Operaciones de caja con los mismos campos para el escáner web y la app de escaneo (api/staff/v1):
 * amount y purchase_amount en la moneda de la empresa, units, reward_id, code.
 */
trait RunsCardOperations
{
    public const OPERATIONS = ['purchase', 'add_units', 'redeem', 'debit', 'credit', 'renew', 'use_coupon', 'coupon_code'];

    /** coupon_code devuelve el texto del resultado; el resto, el resultado de la operación. */
    protected function perform(Request $request, LoyaltyCard $card, string $operation, OperationContext $ctx, LoyaltyService $loyalty, CouponService $coupons): OperationResult|string
    {
        $money = fn (string $field) => (int) round(((float) $request->validate([$field => ['required', 'numeric', 'min:0.01', 'max:10000000']])[$field]) * 100);

        return match ($operation) {
            'purchase' => $loyalty->recordPurchase($card, $money('amount'), $ctx),
            'add_units' => $loyalty->addUnits($card, (int) $request->validate(['units' => ['required', 'integer', 'min:1', 'max:30']])['units'], $ctx),
            'redeem' => $loyalty->redeemReward($card, Reward::where('loyalty_program_id', $card->loyalty_program_id)->findOrFail($request->integer('reward_id')), $ctx),
            'credit' => $loyalty->loadGiftCard($card, $money('amount'), $ctx),
            'renew' => $loyalty->renew($card, $ctx),
            'use_coupon' => $loyalty->useCoupon($card, $money('amount'), $ctx),
            'debit' => $card->engine()->unit() === 'money'
                ? $loyalty->debit($card, $money('amount'), $ctx, __('Spend at register'), $request->filled('purchase_amount') ? $money('purchase_amount') : null)
                : $loyalty->debit($card, (int) $request->validate(['units' => ['required', 'integer', 'min:1', 'max:100']])['units'], $ctx, __('Use at register')),
            'coupon_code' => $this->applyCoupon($request, $card, $ctx, $coupons, $loyalty),
        };
    }

    /**
     * Con record_purchase, la compra se registra en la tarjeta por el monto ya descontado, en la misma transacción
     * (si la compra se rechaza, el cupón no se consume) y con la misma referencia: reenviar no duplica ninguno de los dos.
     */
    private function applyCoupon(Request $request, LoyaltyCard $card, OperationContext $ctx, CouponService $coupons, LoyaltyService $loyalty): string
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40'], 'amount' => ['required', 'numeric', 'min:0.01'], 'record_purchase' => ['boolean']]);
        $coupon = Coupon::where('code', Str::upper(trim($data['code'])))->first() ?? throw new LoyaltyException(__('The coupon code does not exist.'), 'coupon_not_found');
        $withPurchase = $request->boolean('record_purchase') && in_array('purchase', $card->engine()->operations(), true);

        return DB::transaction(function () use ($coupons, $loyalty, $coupon, $card, $data, $ctx, $withPurchase) {
            [$redemption, $replayed] = $coupons->redeem($coupon, $card->customer, (int) round($data['amount'] * 100), $ctx);
            $replace = ['code' => $coupon->code, 'discount' => money($redemption->discount_amount), 'product' => $coupon->name];
            $text = ($replayed ? __('(Already applied)').' ' : '').($coupon->discount_type === 'product'
                ? __('Coupon :code applied: :discount discount · Hand over: :product.', $replace)
                : __('Coupon :code applied: :discount discount.', $replace));
            $net = $redemption->purchase_amount - $redemption->discount_amount;
            if ($withPurchase && $net > 0) {
                $text .= ' '.__('Purchase of :amount recorded.', ['amount' => money($net)]).' '.$loyalty->recordPurchase($card, $net, $ctx)->message();
            }

            return $text;
        });
    }

    /** Reversión desde caja (escáner web y app): permiso cards.reverse, movimiento de una sucursal propia y motivo. */
    protected function reverseMovement(Request $request, LoyaltyTransaction $transaction, int $branchId, LoyaltyService $loyalty): string
    {
        abort_unless($request->user()->hasAbility('cards.reverse'), 403, __("You don't have permission to reverse transactions."));
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:200']], [], ['reason' => __('reason')]);
        abort_unless($request->user()->canAccessBranch($transaction->branch_id), 403, __('The transaction belongs to another branch.'));
        $result = $loyalty->reverse($transaction, new OperationContext('reversal', 'staff', $branchId, $request->user()->id), $data['reason']);

        return $result->replayed ? __('This transaction had already been reversed.')
            : __('Transaction reversed. Current balance: :balance.', ['balance' => $result->card->engine()->formatUnits((int) $result->card->balance, tenant()->currency)]);
    }

    /** @return array{0: LoyaltyCard, 1: string} Alta de cliente en caja (escáner web y app) con su consentimiento. */
    protected function enrollAtRegister(Request $request, Branch $branch, CustomerService $customers, LoyaltyService $loyalty): array
    {
        $data = $request->validate([
            'loyalty_program_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9+\s\-()]+$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'consent' => ['accepted'],
            'marketing_whatsapp' => ['boolean'],
        ], ['consent.accepted' => __('Confirm that the customer accepted the terms and the processing of their data.')]);
        $program = LoyaltyProgram::where('status', 'active')->findOrFail($data['loyalty_program_id']);

        [$customer, $created] = $customers->findOrCreate(tenant(), $data + ['branch_id' => $branch->id], 'staff', __('Register: :branch', ['branch' => $branch->name]));
        if ($created) {
            foreach (['terms' => true, 'privacy' => true, 'marketing_whatsapp' => $request->boolean('marketing_whatsapp')] as $type => $granted) {
                $customers->recordConsent($customer, $type, $granted, 'staff', $request->ip());
            }
        }
        $card = $loyalty->issueCard($program, $customer, new OperationContext('enroll:'.$program->id.':'.$customer->id, 'staff', $branch->id, $request->user()->id));

        return [$card, $created ? __('Customer registered and card issued.') : __('The customer already existed; using their card.')];
    }

    /** Código de canje de 8 caracteres (el que el cliente presenta para recibir su premio). */
    protected function findRedemption(string $code): RewardRedemption
    {
        return RewardRedemption::with(['reward', 'card.customer', 'card.program', 'deliveredBy:id,name', 'branch:id,name'])
            ->where('code', Str::upper(trim($code)))->first()
            ?? throw new LoyaltyException(__('There is no redemption with that code at this business.'), 'redemption_not_found', 404);
    }

    /** Marca el premio como entregado una sola vez (atómico: dos cajeros no pueden entregarlo dos veces). */
    protected function deliverRedemption(RewardRedemption $redemption, User $user): string
    {
        if ($redemption->status === 'reversed') {
            throw new LoyaltyException(__('This redemption was reversed: do not hand over the reward.'), 'redemption_reversed');
        }
        $updated = RewardRedemption::whereKey($redemption->id)->where('status', 'redeemed')->whereNull('delivered_at')
            ->update(['delivered_at' => now(), 'delivered_by' => $user->id]);
        if (! $updated) {
            throw new LoyaltyException(__('This reward had already been handed over.'), 'already_delivered', 409);
        }
        audit('reward.delivered', $redemption, ['code' => $redemption->code]);

        return __('Reward ":reward" marked as handed over.', ['reward' => $redemption->reward->name]);
    }

    /**
     * El QR del pase lleva el serial de la tarjeta. Un enlace (el QR de inscripción del local u otro) no identifica
     * a ningún cliente: en vez de buscarlo como código o teléfono, se le explica al cajero qué escaneó.
     */
    protected function notACardMessage(string $code): ?string
    {
        $code = trim($code);
        if (! preg_match('#^https?://#i', $code)) {
            return null;
        }

        return str_contains((string) parse_url($code, PHP_URL_PATH), '/c/')
            ? __("That's the store's sign-up QR code: it lets a new customer get their card. To add or redeem, scan the QR code on the customer's pass (in their Apple Wallet or Google Wallet).")
            : __("That QR code isn't from a customer card. Scan the QR code on the customer's pass (in their Apple Wallet or Google Wallet).");
    }

    protected function findCard(string $serial): LoyaltyCard
    {
        return LoyaltyCard::with(['program.tenant.subscription', 'program.rewards', 'program.tiers', 'program.rules', 'customer', 'tier'])
            ->where('serial', Str::upper($serial))->firstOrFail();
    }
}
