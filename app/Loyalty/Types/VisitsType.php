<?php

namespace App\Loyalty\Types;

use App\Models\LoyaltyCard;

/** Paquete prepagado de visitas o servicios: cada visita descuenta una unidad. */
class VisitsType extends ProgramType
{
    public function key(): string
    {
        return 'visits';
    }

    public function label(): string
    {
        return __('Subscription / visit pack');
    }

    public function description(): string
    {
        return __('A prepaid pack (e.g. 10 sessions). Each visit uses one.');
    }

    public function unit(): string
    {
        return 'visits';
    }

    public function fields(): array
    {
        return [
            'package_size' => ['label' => __('Visits per pack'), 'type' => 'int', 'default' => 10, 'min' => 1, 'max' => 500],
            'package_price' => ['label' => __('Pack price (each renewal counts as a sale; 0 = do not record)'), 'type' => 'money', 'default' => 0],
            'valid_days' => ['label' => __('Pack validity in days (0 = no expiration)'), 'type' => 'int', 'default' => 90, 'max' => 3650],
            'service_label' => ['label' => __('Service name'), 'type' => 'text', 'default' => __('Sessions'), 'required' => true],
        ];
    }

    public function operations(): array
    {
        return ['debit', 'renew'];
    }

    public function walletFields(LoyaltyCard $card): array
    {
        return [
            'primary' => [$this->field('available', __('Visits left'), $card->balance)],
            'secondary' => [$this->field('service', __('Service'), $card->program->cfg('service_label'))],
            'auxiliary' => [$this->field('expires', __('Expires'), $card->expires_at?->format('d/m/Y') ?? __('No expiration'))],
        ];
    }
}
