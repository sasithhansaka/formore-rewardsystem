<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Customer extends Model
{
    use BelongsToTenant;

    // País => [código de marcación, dígitos del número local]. También lo usa el creador de tarjetas.
    public const CALLING_CODES = [
        'HN' => ['504', 8], 'GT' => ['502', 8], 'SV' => ['503', 8], 'NI' => ['505', 8], 'CR' => ['506', 8],
        'PA' => ['507', 8], 'MX' => ['52', 10], 'CO' => ['57', 10], 'US' => ['1', 10], 'ES' => ['34', 9],
    ];

    /** Origen del registro (customers.source); source_detail lleva la etiqueta ?src=, la caja o la clave API. */
    public const SOURCES = ['public_form' => 'Public form', 'staff' => 'Added by the team', 'api' => 'API', 'import' => 'Imported from a file'];

    protected $attributes = ['marketing_email' => false, 'marketing_whatsapp' => false, 'locale' => 'es', 'source' => 'public_form'];

    // marketing_* y rfm_* no son asignables: se actualizan por CustomerService y RfmService.
    protected $fillable = ['name', 'phone', 'email', 'birthday', 'locale', 'source', 'source_detail', 'branch_id', 'tags', 'custom_fields'];

    protected function casts(): array
    {
        return [
            'birthday' => 'date',
            'tags' => 'array',
            'custom_fields' => 'array', // respuestas a campos personalizados del formulario de inscripción

            'marketing_email' => 'boolean',
            'marketing_whatsapp' => 'boolean',
            'rfm_calculated_at' => 'datetime',
            'anonymized_at' => 'datetime',
            'review_requested_at' => 'datetime', // reseñas de Google: se pide una sola vez (ReviewRequests)
            'review_clicked_at' => 'datetime',
        ];
    }

    public function cards(): HasMany
    {
        return $this->hasMany(LoyaltyCard::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(CustomerConsent::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(CustomerNote::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Normaliza a E.164. Números locales se asumen del país de la empresa. */
    public static function normalizePhone(?string $phone, string $country = 'HN'): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with(trim($phone), '+') || str_starts_with($digits, '00')) {
            return '+'.ltrim($digits, '0');
        }
        [$code, $length] = \App\Onboarding\CreatorCatalog::callingCode($country) ?? self::CALLING_CODES['HN'];

        return strlen($digits) === $length ? '+'.$code.$digits : '+'.$digits;
    }

    /** «Formulario público · instagram» */
    public function sourceLabel(): string
    {
        return implode(' · ', array_filter([__(self::SOURCES[$this->source] ?? $this->source), $this->source_detail]));
    }

    public function maskedPhone(): string
    {
        return $this->phone ? substr($this->phone, 0, 4).' ••••-'.substr($this->phone, -4) : '—';
    }

    /** Nombre parcial para pantallas del cajero: "Ana M." */
    public function maskedName(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name));

        return $parts[0].(isset($parts[1]) ? ' '.Str::upper(mb_substr($parts[1], 0, 1)).'.' : '');
    }

    public function canReceive(string $channel): bool
    {
        return ! $this->anonymized_at && match ($channel) {
            'email' => $this->marketing_email && $this->email,
            'whatsapp' => $this->marketing_whatsapp && $this->phone,
            'wallet' => true, // el cliente controla las notificaciones del pase desde su Wallet
            default => false,
        };
    }
}
