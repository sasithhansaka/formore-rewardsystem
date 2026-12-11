<?php

namespace App\Loyalty;

use RuntimeException;

class LoyaltyException extends RuntimeException
{
    public function __construct(string $message, public readonly string $errorCode = 'loyalty_error', public readonly int $status = 422)
    {
        parent::__construct($message);
    }
}
