<?php

namespace App\Loyalty;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Quién, dónde y con qué referencia se ejecuta una operación.
 * `reference` es la clave de idempotencia: repetir una operación con la misma referencia no la duplica.
 */
final class OperationContext
{
    public readonly CarbonImmutable $at;

    public function __construct(
        public readonly string $reference,
        public readonly string $channel = 'staff', // scanner|staff|api|system|public
        public readonly ?int $branchId = null,
        public readonly ?int $userId = null,
        public readonly ?int $apiKeyId = null,
        ?CarbonImmutable $at = null,
    ) {
        if ($reference === '' || strlen($reference) > 100) {
            throw new LoyaltyException(__('Invalid operation reference.'), 'invalid_reference');
        }
        $this->at = $at ?? CarbonImmutable::now();
    }

    public static function system(string $reference): self
    {
        return new self($reference, 'system');
    }

    public function withReference(string $reference): self
    {
        return new self($reference, $this->channel, $this->branchId, $this->userId, $this->apiKeyId, $this->at);
    }

    public static function newReference(string $prefix = 'op'): string
    {
        return $prefix.':'.Str::uuid();
    }
}
