<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    App\Modules\ModuleServiceProvider::class, // Modules/: los módulos que se suben en Superadmin › Módulos
    // Módulo opcional de la edición con licencia: si la carpeta app/Licensing no está, no se carga.
    ...array_filter([App\Licensing\LicensingServiceProvider::class], 'class_exists'),
];
