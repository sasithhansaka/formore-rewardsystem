<?php

namespace App\Loyalty;

/** Resultado del cálculo de una compra: unidades a acreditar, descuento a aplicar y reglas usadas. */
final class EarnResult
{
    public function __construct(
        public readonly int $units = 0,
        public readonly int $discount = 0,
        public readonly array $snapshot = [],
    ) {}
}
