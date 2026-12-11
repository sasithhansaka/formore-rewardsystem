<?php

namespace App\Assistant;

use RuntimeException;

/** El proveedor de IA no respondió (clave inválida, sin saldo, caída o red). El usuario ve un mensaje genérico. */
class AssistantUnavailable extends RuntimeException {}
