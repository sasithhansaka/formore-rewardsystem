<?php

namespace App\Models;

use App\WebAnalytics\PrunedByRetention;
use Illuminate\Database\Eloquent\Model;

/** Página vista del sitio público (analítica propia, sin IP ni cookies). */
class AnalyticsPageView extends Model
{
    use PrunedByRetention;

    public const UPDATED_AT = null;

    protected $fillable = [
        'uid', 'path', 'title', 'referrer', 'device', 'country', 'browser', 'os', 'lang',
        'utm_source', 'utm_medium', 'utm_campaign', 'duration', 'scroll', 'clicks', 'visitor',
    ];
}
