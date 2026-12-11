<?php

namespace App\Loyalty;

use App\Models\LoyaltyCard;
use App\Models\LoyaltyTransaction;
use App\Models\Purchase;
use App\Models\RewardRedemption;

final class OperationResult
{
    public function __construct(
        public readonly LoyaltyCard $card,
        public readonly ?LoyaltyTransaction $transaction,
        public readonly ?Purchase $purchase = null,
        public readonly ?RewardRedemption $redemption = null,
        public readonly int $discount = 0,
        public readonly bool $replayed = false,
        public readonly ?string $newTier = null,
    ) {}

    /** Resumen para mostrar al cajero. */
    public function message(): string
    {
        $engine = $this->card->engine();
        $currency = $this->card->program->tenant->currency;
        $tx = $this->transaction;

        $text = match (true) {
            $this->redemption !== null => __('Redemption recorded: :reward. Code :code.', ['reward' => $this->redemption->reward->name, 'code' => $this->redemption->code]),
            $tx === null => __('Operation recorded.'),
            $tx->amount > 0 => __('Credited: +:units.', ['units' => $engine->formatUnits($tx->amount, $currency)]),
            $tx->amount < 0 => __('Deducted: :units.', ['units' => $engine->formatUnits(-$tx->amount, $currency)]),
            default => __('Purchase recorded.'),
        };
        if ($this->discount > 0) {
            $text .= ' '.__('Discount to apply: :amount.', ['amount' => money($this->discount, $currency)]);
        }
        if ($engine->unit() !== 'none') {
            $text .= ' '.__('Balance: :balance.', ['balance' => $engine->formatUnits($this->card->balance, $currency)]);
        }
        // La compra que cruza el umbral se calcula con el nivel anterior; el nuevo rige desde la siguiente.
        if ($this->newTier !== null) {
            $text .= ' '.__('Moved up to the :tier tier! Its benefits apply from the next purchase.', ['tier' => $this->newTier]);
        }

        return ($this->replayed ? __('(Operation already recorded)').' ' : '').$text;
    }
}
