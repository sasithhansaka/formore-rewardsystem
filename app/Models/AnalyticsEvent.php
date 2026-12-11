<?php

namespace App\Models;

use App\WebAnalytics\PrunedByRetention;
use Illuminate\Database\Eloquent\Model;

/** Clic de contacto o enlace externo en el sitio público. */
class AnalyticsEvent extends Model
{
    use PrunedByRetention;

    public const UPDATED_AT = null;

    /** Únicos nombres que se guardan. cta: window.siteEvento('cta', 'texto del botón') desde cualquier página. */
    public const NAMES = [
        'whatsapp' => 'WhatsApp',
        'phone' => 'Call',
        'email' => 'Email',
        'outbound' => 'External link',
        'cta' => 'Featured button',
    ];

    protected $fillable = ['name', 'label', 'path', 'visitor'];
}
