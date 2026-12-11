<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Models\Tenant;
use App\Onboarding\CreatorCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Países y monedas que los comercios pueden elegir (configuración y creador de tarjetas). Los incluidos están en
 * CreatorCatalog; los que el superadministrador agrega o edita se guardan en platform_settings (extra_countries,
 * extra_currencies). Editar uno incluido guarda una versión propia que se puede restablecer.
 */
class LocationController extends Controller
{
    private const KEYS = ['country' => 'extra_countries', 'currency' => 'extra_currencies'];

    public function index()
    {
        return view('admin.locations', $this->tables() + ['zones' => $this->zones()]);
    }

    public function edit(string $type, string $code)
    {
        $list = $type === 'country' ? CreatorCatalog::countries() : CreatorCatalog::currencies();
        abort_unless(isset($list[$code]), 404);
        $calling = $type === 'country' ? CreatorCatalog::callingCode($code) : null;

        return view('admin.locations-edit', [
            'type' => $type,
            'code' => $code,
            'item' => $type === 'country'
                ? $list[$code] + ['dial' => $calling[0] ?? '', 'digits' => $calling[1] ?? '']
                : ['name' => trim(preg_replace('/\s*\(' . preg_quote($code, '/') . '\)$/', '', __($list[$code])))],
            'builtIn' => isset(($type === 'country' ? CreatorCatalog::COUNTRIES : CreatorCatalog::CURRENCIES)[$code]),
            'currencies' => CreatorCatalog::currencies(),
            'zones' => $this->zones(),
        ]);
    }

    public function storeCurrency(Request $request)
    {
        $request->merge(['currency_code' => strtoupper(trim((string) $request->input('currency_code')))]);
        $data = $request->validate([
            'currency_code' => ['required', 'regex:/^[A-Z]{3}$/', Rule::notIn(array_keys(CreatorCatalog::currencies()))],
            'currency_name' => ['required', 'string', 'max:60'],
        ], ['currency_code.not_in' => __('That currency already exists.'), 'currency_code.regex' => __('Use the 3-letter ISO 4217 code, e.g. CAD.')],
            ['currency_code' => __('ISO code'), 'currency_name' => __('name')]);

        $this->save('currency', $data['currency_code'], trim($data['currency_name']).' ('.$data['currency_code'].')');

        return $this->done($request, __('Currency :code added.', ['code' => $data['currency_code']]));
    }

    public function storeCountry(Request $request)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $this->validateCountry($request, [
            'code' => ['required', 'regex:/^[A-Z]{2}$/', Rule::notIn(array_keys(CreatorCatalog::countries()))],
        ]);

        $this->save('country', $data['code'], $this->country($data));

        return $this->done($request, __('Country :code added.', ['code' => $data['code']]));
    }

    public function update(Request $request, string $type, string $code)
    {
        abort_unless(isset(($type === 'country' ? CreatorCatalog::countries() : CreatorCatalog::currencies())[$code]), 404);

        if ($type === 'country') {
            $this->save('country', $code, $this->country($this->validateCountry($request)));
        } else {
            $data = $request->validate(['currency_name' => ['required', 'string', 'max:60']], [], ['currency_name' => __('name')]);
            $this->save('currency', $code, trim($data['currency_name']).' ('.$code.')');
        }

        return $request->expectsJson() ? $this->done($request, __(':code saved.', ['code' => $code]))
            : redirect()->route('admin.locations.index')->with('success', __(':code saved.', ['code' => $code]));
    }

    /**
     * Agregado: se quita si ninguna empresa ni país lo usa (sus montos y teléfonos dependen de él).
     * Incluido y editado: se restablece el original.
     */
    public function destroy(Request $request, string $type, string $code)
    {
        $custom = (array) platform_setting(self::KEYS[$type], []);
        abort_unless(isset($custom[$code]), 404);
        $builtIn = isset(($type === 'country' ? CreatorCatalog::COUNTRIES : CreatorCatalog::CURRENCIES)[$code]);

        if (! $builtIn) {
            $inUse = Tenant::where($type, $code)->exists()
                || ($type === 'currency' && collect(CreatorCatalog::countries())->contains('currency', $code));
            if ($inUse) {
                return $this->done($request, __(':code is in use by a business or a country and cannot be removed.', ['code' => $code]), false);
            }
        }

        unset($custom[$code]);
        PlatformSetting::put(self::KEYS[$type], $custom);
        audit('platform.'.$type.($builtIn ? '_reset' : '_removed'), null, ['code' => $code]);

        return $this->done($request, $builtIn ? __(':code restored to its original values.', ['code' => $code]) : __(':code removed.', ['code' => $code]));
    }

    /**
     * Quitar de la lista un país o moneda incluido: deja de ofrecerse a las empresas, pero se puede restablecer. No se quita
     * si una empresa lo usa (o, una moneda, si algún país de la lista la usa) ni si es el último que queda.
     */
    public function hide(Request $request, string $type, string $code)
    {
        $builtIn = $type === 'country' ? CreatorCatalog::COUNTRIES : CreatorCatalog::CURRENCIES;
        $list = $type === 'country' ? CreatorCatalog::countries() : CreatorCatalog::currencies();
        abort_unless(isset($builtIn[$code], $list[$code]), 404);

        if (Tenant::where($type, $code)->exists() || ($type === 'currency' && collect(CreatorCatalog::countries())->contains('currency', $code))) {
            return $this->done($request, __(':code is in use by a business or a country and cannot be removed.', ['code' => $code]), false);
        }
        if (count($list) === 1) {
            return $this->done($request, __('Keep at least one in the list.'), false);
        }

        $key = $type === 'country' ? 'hidden_countries' : 'hidden_currencies';
        PlatformSetting::put($key, array_values(array_unique([...CreatorCatalog::hidden($type), $code])));
        audit('platform.'.$type.'_hidden', null, ['code' => $code]);

        return $this->done($request, __(':code removed. You can restore it at the end of the list.', ['code' => $code]));
    }

    /** Vuelve a ofrecer un país o moneda incluido que se había quitado. */
    public function restore(Request $request, string $type, string $code)
    {
        abort_unless(in_array($code, CreatorCatalog::hidden($type), true), 404);

        $key = $type === 'country' ? 'hidden_countries' : 'hidden_currencies';
        PlatformSetting::put($key, array_values(array_diff(CreatorCatalog::hidden($type), [$code])));
        audit('platform.'.$type.'_restored', null, ['code' => $code]);

        return $this->done($request, __(':code is back in the list.', ['code' => $code]));
    }

    /** Con AJAX (panel lateral) responde las tablas ya actualizadas y las monedas para el selector; si no, vuelve atrás. */
    private function done(Request $request, string $message, bool $ok = true)
    {
        if (! $request->expectsJson()) {
            return back()->with($ok ? 'success' : 'error', $message);
        }

        return response()->json([
            'message' => $message,
            'html' => view('admin.partials.locations-tables', $this->tables())->render(),
            'currencies' => collect(CreatorCatalog::currencies())->map(fn ($label) => __($label))->all(),
        ], $ok ? 200 : 422);
    }

    private function tables(): array
    {
        return [
            'countries' => CreatorCatalog::countries(),
            'currencies' => CreatorCatalog::currencies(),
            'customCountries' => (array) platform_setting('extra_countries', []),
            'customCurrencies' => (array) platform_setting('extra_currencies', []),
            'hiddenCountries' => collect(CreatorCatalog::hidden('country'))->mapWithKeys(fn ($c) => [$c => __(CreatorCatalog::COUNTRIES[$c]['name'] ?? $c)])->all(),
            'hiddenCurrencies' => collect(CreatorCatalog::hidden('currency'))->mapWithKeys(fn ($c) => [$c => __(CreatorCatalog::CURRENCIES[$c] ?? $c)])->all(),
        ];
    }

    private function validateCountry(Request $request, array $extraRules = []): array
    {
        $request->merge(['dial' => ltrim(trim((string) $request->input('dial')), '+')]);

        return $request->validate($extraRules + [
            'name' => ['required', 'string', 'max:60'],
            'currency' => ['required', Rule::in(array_keys(CreatorCatalog::currencies()))],
            'timezone' => ['required', 'timezone:all'],
            'dial' => ['required', 'regex:/^[1-9]\d{0,3}$/'],
            'digits' => ['required', 'integer', 'min:4', 'max:15'],
        ], ['code.not_in' => __('That country already exists.'), 'code.regex' => __('Use the 2-letter ISO 3166 code, e.g. CA.')],
            ['code' => __('ISO code'), 'name' => __('name'), 'currency' => __('currency'), 'timezone' => __('time zone'), 'dial' => __('calling code'), 'digits' => __('digits')]);
    }

    private function country(array $data): array
    {
        return ['name' => trim($data['name']), 'currency' => $data['currency'], 'timezone' => $data['timezone'], 'dial' => $data['dial'], 'digits' => (int) $data['digits']];
    }

    private function save(string $type, string $code, array|string $value): void
    {
        PlatformSetting::put(self::KEYS[$type], array_replace((array) platform_setting(self::KEYS[$type], []), [$code => $value]));
        audit('platform.'.$type.'_saved', null, ['code' => $code, 'value' => $value]);
    }

    private function zones(): array
    {
        return collect(\DateTimeZone::listIdentifiers())->mapWithKeys(fn ($z) => [$z => str_replace('_', ' ', $z)])->all();
    }
}
