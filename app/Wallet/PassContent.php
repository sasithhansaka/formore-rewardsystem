<?php

namespace App\Wallet;

use App\Models\Branch;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;

/** Contenido común de un pase (campos, colores, textos) a partir de la tarjeta y el diseño del programa. */
class PassContent
{
    /** Fuentes de design.field_1/field_2 y su etiqueta por defecto. */
    public const FIELD_SOURCES = [
        'default' => 'Based on the type', 'progress' => 'Progress', 'rewards' => 'Rewards', 'balance' => 'Balance',
        'tier' => 'Tier', 'name' => 'Name', 'phone' => 'Phone', 'email' => 'Email', 'birthday' => 'Birthday',
        'none' => "Don't show",
    ];

    public static function for(LoyaltyCard $card): array
    {
        $card->loadMissing('program.tenant', 'program.rewards', 'program.tiers', 'customer', 'tier');

        // Etiquetas del pase en el idioma de la empresa (lo pide también el iPhone, sin sesión ni cookie).
        return with_locale($card->program->tenant->locale, fn () => static::build($card));
    }

    private static function build(LoyaltyCard $card): array
    {
        $program = $card->program;
        $links = static::links($program);
        $termsUrl = static::httpsUrl($program->designValue('terms_url'));

        $back = array_values(array_filter([
            $program->description ? ['key' => 'description', 'label' => __('Description'), 'value' => $program->description] : null,
            $program->designValue('back_text') ? ['key' => 'about', 'label' => __('Information'), 'value' => $program->designValue('back_text')] : null,
            $program->terms ? ['key' => 'terms', 'label' => __('Conditions'), 'value' => $program->terms] : null,
            $termsUrl ? ['key' => 'terms_url', 'label' => __('Terms and conditions'), 'value' => $termsUrl] : null,
            ...array_map(fn ($l, $i) => ['key' => 'link_'.($i + 1), 'label' => $l['label'], 'value' => $l['url']], $links, array_keys($links)),
            // Reseñas de Google (Configuración › Reseñas de Google): el enlace pasa por la tarjeta para contar el toque.
            \App\Marketing\ReviewRequests::url($program->tenant) ? ['key' => 'review', 'label' => __('Review us on Google'), 'value' => route('public.card.review', $card->public_token)] : null,
            ['key' => 'card', 'label' => __('View my card'), 'value' => $card->publicUrl()],
            ['key' => 'serial', 'label' => __('Card number'), 'value' => $card->serial],
        ]));

        return [
            'organization' => $program->tenant->name,
            'program' => $program->name,
            'logo_text' => $program->designValue('logo_text') ?: $program->tenant->name,
            'background' => $program->designValue('background_color'),
            'foreground' => $program->designValue('foreground_color'),
            'label' => $program->designValue('label_color'),
            'logo_path' => $program->designValue('logo_path') ?: $program->tenant->logo_path,
            'icon_path' => $program->designValue('icon_path'),
            'strip_path' => $program->designValue('strip_path'),
            'fields' => static::fields($card),
            'back' => $back,
            'links' => $links,
            'terms_url' => $termsUrl,
            'message' => $card->wallet_message ?: $program->designValue('header_message'),
            'barcode' => $card->serial,
            'barcode_format' => $program->designValue('barcode_format') === 'pdf417' ? 'pdf417' : 'qr',
            'expires_at' => $card->expires_at,
            'voided' => in_array($card->status, ['revoked', 'used', 'expired'], true) || ($card->expires_at?->isPast() ?? false),
            'locations' => Branch::withoutGlobalScopes()->where('tenant_id', $card->tenant_id)->where('is_active', true)
                ->whereNotNull('latitude')->whereNotNull('longitude')->limit(10)->get(['name', 'latitude', 'longitude'])
                ->map(fn ($b) => ['latitude' => $b->latitude, 'longitude' => $b->longitude, 'relevantText' => __("You're near :branch", ['branch' => $b->name])])->all(),
        ];
    }

    /**
     * Campos visibles del pase (primary/secondary/auxiliary[/progress]) con las personalizaciones del diseño aplicadas:
     * design.field_1/field_2 ({source, label}) reemplazan el 1.er y 2.º campo secundario.
     * Fuente única para Apple, Google y la vista previa del panel.
     */
    public static function fields(LoyaltyCard $card): array
    {
        $fields = $card->engine()->walletFields($card);
        $secondary = $fields['secondary'] ?? [];
        $out = [];

        foreach (['field_1', 'field_2'] as $i => $slot) {
            $cfg = $card->program->designValue($slot);
            $source = is_array($cfg) && isset(self::FIELD_SOURCES[$cfg['source'] ?? '']) ? $cfg['source'] : 'default';
            $label = is_array($cfg) && is_string($cfg['label'] ?? null) && trim($cfg['label']) !== '' ? mb_substr(trim($cfg['label']), 0, 20) : null;

            if ($source === 'default') {
                if (isset($secondary[$i])) {
                    $out[] = $label ? array_replace($secondary[$i], ['label' => $label]) : $secondary[$i];
                }
            } elseif ($source !== 'none') {
                $value = static::sourceValue($card, $source, $fields);
                // Nombre o progreso iguales al principal (p. ej. el nombre en membresías): no se repiten, solo le cambian
                // la etiqueta. En sellos el principal baja al frente (primaryNotShown) y ya se deduplica allí.
                $dup = $card->program->type === 'stamps' || ! in_array($source, ['name', 'progress'], true) ? false
                    : array_search($value, array_map('strval', array_column($fields['primary'] ?? [], 'value')), true);
                if ($dup !== false) {
                    $fields['primary'][$dup]['label'] = $label ?? $fields['primary'][$dup]['label'];

                    continue;
                }
                $out[] = ['key' => $slot, 'label' => $label ?? __(self::FIELD_SOURCES[$source]), 'value' => $value];
            }
        }
        $fields['secondary'] = array_merge($out, array_slice($secondary, 2));

        return $fields;
    }

    /**
     * Campos principales cuyo valor no repite ya un campo secundario. En sellos la imagen muestra el progreso y el
     * principal ("3 / 10") baja junto a Dato 1/Dato 2: si uno de ellos ya es el progreso, no se muestra dos veces.
     */
    public static function primaryNotShown(array $fields): array
    {
        $shown = array_map('strval', array_column($fields['secondary'] ?? [], 'value'));

        return array_values(array_filter($fields['primary'] ?? [], fn ($f) => ! in_array((string) $f['value'], $shown, true)));
    }

    /** Valor de una fuente de campo. Los datos personales siempre van enmascarados. */
    public static function sourceValue(LoyaltyCard $card, string $source, array $fields): string
    {
        $program = $card->program;
        $customer = $card->customer;

        return (string) match ($source) {
            'progress' => isset($fields['progress']) ? "{$fields['progress']['current']} / {$fields['progress']['target']}" : ($fields['primary'][0]['value'] ?? '—'),
            'rewards' => $program->type === 'stamps'
                ? intdiv(max(0, $card->balance), max(1, (int) $program->cfg('stamps_target')))
                : $program->rewards->where('is_active', true)->where('cost', '<=', $card->balance)->count(),
            'balance' => $card->engine()->formatUnits((int) $card->balance, $program->tenant?->currency),
            'tier' => $card->tier?->name ?? '—',
            'name' => $customer?->maskedName() ?: '—',
            'phone' => $customer?->maskedPhone() ?? '—',
            'email' => $customer?->email ? mb_substr(strstr($customer->email, '@', true), 0, 2).'•••'.strstr($customer->email, '@') : '—',
            'birthday' => $customer?->birthday?->format('d/m') ?? '—',
            default => '—',
        };
    }

    /** design.links válidos (solo https, máx. 5). */
    private static function links(LoyaltyProgram $program): array
    {
        $links = [];
        foreach ((array) $program->designValue('links') as $l) {
            $url = is_array($l) ? static::httpsUrl($l['url'] ?? null) : null;
            $label = is_array($l) && is_string($l['label'] ?? null) ? mb_substr(trim($l['label']), 0, 30) : '';
            if ($url && $label !== '') {
                $links[] = ['label' => $label, 'url' => $url];
            }
        }

        return array_slice($links, 0, 5);
    }

    private static function httpsUrl(mixed $url): ?string
    {
        return is_string($url) && str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    /** "#1E1B4B" → "rgb(30,27,75)" (formato exigido por Apple). */
    public static function rgb(string $hex): string
    {
        [$r, $g, $b] = sscanf(ltrim($hex, '#'), '%02x%02x%02x');

        return "rgb({$r},{$g},{$b})";
    }
}
