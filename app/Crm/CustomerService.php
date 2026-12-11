<?php

namespace App\Crm;

use App\Billing\PlanLimits;
use App\Events\CustomerCreated;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\LoyaltyTransaction;
use App\Models\Tenant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerService
{
    public function __construct(private PlanLimits $limits) {}

    /** Busca al cliente por teléfono o correo dentro de la empresa. */
    public function find(Tenant $tenant, ?string $phone, ?string $email): ?Customer
    {
        $phone = Customer::normalizePhone($phone, $tenant->country);
        $email = $email ? Str::lower(trim($email)) : null;
        if (! $phone && ! $email) {
            return null;
        }

        return Customer::withoutGlobalScopes()->where('tenant_id', $tenant->id)
            ->where(fn ($q) => $q->when($phone, fn ($q) => $q->orWhere('phone', $phone))->when($email, fn ($q) => $q->orWhere('email', $email)))
            ->first();
    }

    /** @return array{0: Customer, 1: bool} [cliente, creado ahora] — nunca duplica teléfono ni correo. */
    public function findOrCreate(Tenant $tenant, array $data, string $source, ?string $sourceDetail = null): array
    {
        if ($existing = $this->find($tenant, $data['phone'] ?? null, $data['email'] ?? null)) {
            return [$existing, false];
        }
        $this->limits->assertCanAdd($tenant, 'customers');

        $customer = new Customer([
            'name' => trim($data['name']),
            'phone' => Customer::normalizePhone($data['phone'] ?? null, $tenant->country),
            'email' => isset($data['email']) && $data['email'] !== '' ? Str::lower(trim($data['email'])) : null,
            'birthday' => $data['birthday'] ?? null,
            'locale' => $tenant->locale,
            'source' => $source,
            'source_detail' => $sourceDetail ? Str::limit($sourceDetail, 57) : null,
            'branch_id' => $data['branch_id'] ?? null,
            'tags' => $data['tags'] ?? null,
        ]);
        $customer->tenant_id = $tenant->id;

        try {
            $customer->save();
        } catch (UniqueConstraintViolationException) {
            return [$this->find($tenant, $data['phone'] ?? null, $data['email'] ?? null), false]; // alta concurrente
        }

        CustomerCreated::dispatch($customer);

        return [$customer, true];
    }

    public function recordConsent(Customer $customer, string $type, bool $granted, string $source, ?string $ip = null): void
    {
        CustomerConsent::create([
            'tenant_id' => $customer->tenant_id,
            'customer_id' => $customer->id,
            'type' => $type,
            'granted' => $granted,
            'source' => $source,
            'policy_version' => config('loyalty.policy_version'),
            'ip' => $ip,
        ]);

        if (in_array($type, ['marketing_email', 'marketing_whatsapp'], true)) {
            $customer->forceFill([$type => $granted])->save();
        }
    }

    /** Derecho de acceso: todos los datos personales y su actividad. */
    public function exportData(Customer $customer): array
    {
        $customer->load(['consents', 'cards.program', 'purchases.items', 'notes']);

        return [
            'exported_at' => now()->toIso8601String(),
            'customer' => $customer->only(['id', 'name', 'phone', 'email', 'birthday', 'created_at', 'source', 'marketing_email', 'marketing_whatsapp', 'tags', 'custom_fields']),
            'consents' => $customer->consents->map->only(['type', 'granted', 'source', 'policy_version', 'created_at']),
            'cards' => $customer->cards->map(fn ($c) => [
                'program' => $c->program->name, 'serial' => $c->serial, 'status' => $c->status, 'balance' => $c->balance,
                'transactions' => LoyaltyTransaction::withoutGlobalScopes()->where('loyalty_card_id', $c->id)->orderBy('id')
                    ->get(['type', 'amount', 'balance_after', 'description', 'created_at']),
            ]),
            'purchases' => $customer->purchases->map->only(['amount', 'currency', 'discount_amount', 'status', 'purchased_at']),
        ];
    }

    /**
     * Derecho de supresión: elimina los datos personales y conserva el libro mayor (sin datos identificables)
     * para la integridad contable. Las tarjetas se revocan.
     */
    public function anonymize(Customer $customer): void
    {
        DB::transaction(function () use ($customer) {
            $customer->notes()->delete();
            $customer->forceFill([
                'name' => __('Anonymized customer #:id', ['id' => $customer->id]),
                'phone' => null, 'email' => null, 'birthday' => null, 'tags' => null, 'custom_fields' => null, 'source_detail' => null,
                'marketing_email' => false, 'marketing_whatsapp' => false, 'anonymized_at' => now(),
            ])->save();
            $customer->cards()->update(['status' => 'revoked']);
        });
        audit('customer.anonymized', $customer);
    }
}
