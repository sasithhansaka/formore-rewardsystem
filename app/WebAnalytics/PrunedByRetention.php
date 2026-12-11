<?php

namespace App\WebAnalytics;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;

/** Las tablas de analítica se borran solas (model:prune diario) al pasar los días de conservación de Ajustes. */
trait PrunedByRetention
{
    use MassPrunable;

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(Visit::retentionDays()));
    }
}
