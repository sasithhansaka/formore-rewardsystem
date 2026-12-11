<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    // Módulo opcional de la edición con licencia: si la carpeta app/Licensing no está, no se carga.
    ...array_filter([App\Licensing\LicensingServiceProvider::class], 'class_exists'),
];
