<?php

namespace App\Models;

use App\WebAnalytics\PrunedByRetention;
use Illuminate\Database\Eloquent\Model;

/** Clic del mapa de calor: elemento (selector + punto relativo) y coordenadas de la página como respaldo. */
class AnalyticsClick extends Model
{
    use PrunedByRetention;

    public const UPDATED_AT = null;

    protected $fillable = ['path', 'device', 'selector', 'label', 'ox', 'oy', 'x', 'y'];
}
