<?php

namespace App\Wallet;

use RuntimeException;

class WalletException extends RuntimeException
{
    /** Código de excepción: faltan credenciales; reintentar no sirve. */
    public const NOT_CONFIGURED = 1;
}
