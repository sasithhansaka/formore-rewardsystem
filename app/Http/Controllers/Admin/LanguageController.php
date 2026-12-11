<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Localization\AutoTranslator;
use App\Localization\Languages;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Superadmin › Idiomas: agregar idiomas a la plataforma y traducirlos desde el panel. El editor busca y guarda cada texto
 * por AJAX y muestra una vista previa de la página elegida en ese idioma, que se actualiza al guardar.
 */
class LanguageController extends Controller
{
    private const PER_PAGE = 30;

    /** Páginas que el editor puede mostrar en la vista previa: etiqueta => ruta. */
    public const PREVIEW_PAGES = [
        'Platform overview' => 'admin.dashboard',
        'Businesses' => 'admin.tenants.index',
        'Plans' => 'admin.plans.index',
        'Settings' => 'admin.settings.edit',
        'Website home' => 'landing',
        'Changelog' => 'changelog',
    ];

    public function index()
    {
        return view('admin.languages.index', [
            'languages' => collect(Languages::custom())->map(fn ($name, $code) => [
                'code' => $code, 'name' => $name, 'builtIn' => false, 'active' => isset(Languages::active()[$code]),
                'progress' => Languages::progress($code), 'default' => default_locale() === $code,
            ])->values(),
            'total' => count(Languages::sources()),
        ]);
    }

    public function create()
    {
        return view('admin.languages.create');
    }

    public function store(Request $request)
    {
        // «pt-br» o «PT_br» → «pt_BR» (la forma que usa Laravel).
        $code = str_replace('-', '_', trim((string) $request->input('code')));
        $request->merge(['code' => str_contains($code, '_') ? strtolower(strtok($code, '_')).'_'.strtoupper((string) strtok('')) : strtolower($code)]);
        $data = $request->validate([
            'code' => ['required', 'regex:/^[a-z]{2,3}(_[A-Z]{2})?$/', Rule::notIn(array_keys(available_locales()))],
            'name' => ['required', 'string', 'max:40'],
            'file' => ['nullable', 'file', 'extensions:json', 'max:5120'],
        ], [
            'code.regex' => __('Use the ISO 639-1 language code, e.g. fr, de or pt_BR.'),
            'code.not_in' => __('That language already exists.'),
        ], ['code' => __('Language code'), 'name' => __('name'), 'file' => __('translations file')]);
        // Un archivo dañado no crea el idioma a medias: se revisa antes de agregarlo.
        $values = $request->hasFile('file') ? $this->readJson($request) : null;

        Languages::add($data['code'], trim($data['name']));
        audit('platform.language_added', null, ['code' => $data['code'], 'name' => $data['name']]);
        $redirect = redirect()->route('admin.languages.edit', $data['code']);

        return $values === null
            ? $redirect->with('success', __('Language :name added. Translate its texts below; anything left untranslated is shown in English.', ['name' => trim($data['name'])]))
            : $this->imported($redirect, $data['code'], $values);
    }

    /** Formulario (panel lateral) para cambiar el nombre visible de un idioma agregado. */
    public function rename(string $code)
    {
        abort_unless(Languages::isCustom($code), 404);

        return view('admin.languages.rename', ['code' => $code, 'name' => Languages::custom()[$code]]);
    }

    public function update(Request $request, string $code)
    {
        abort_unless(Languages::isCustom($code), 404);
        $data = $request->validate(['name' => ['required', 'string', 'max:40']], [], ['name' => __('name')]);
        Languages::rename($code, trim($data['name']));
        audit('platform.language_renamed', null, ['code' => $code, 'name' => $data['name']]);

        return redirect()->route('admin.languages.index')->with('success', __('Language saved.'));
    }

    /** Visible u oculto: un idioma oculto se sigue traduciendo, pero no sale en los selectores ni en la app. */
    public function status(string $code)
    {
        abort_unless(Languages::isCustom($code), 404);
        $active = ! isset(Languages::active()[$code]);
        if (! $active && default_locale() === $code) {
            return redirect()->route('admin.languages.index')
                ->with('error', __('It is the platform’s default language. Choose another one as default first.'));
        }
        Languages::setActive($code, $active);
        audit('platform.language_'.($active ? 'shown' : 'hidden'), null, ['code' => $code]);

        return redirect()->route('admin.languages.index')->with('success', $active
            ? __(':name is now visible in the language selectors and in the app.', ['name' => Languages::custom()[$code]])
            : __(':name is hidden. You can keep translating it.', ['name' => Languages::custom()[$code]]));
    }

    /** Idioma por defecto de la plataforma (visitantes, usuarios y empresas nuevas): el mismo de Superadmin › Configuración. */
    public function makeDefault(string $code)
    {
        if (! isset(available_locales()[$code])) {
            return redirect()->route('admin.languages.index')->with('error', __('Make the language visible before using it as default.'));
        }
        \App\Models\PlatformSetting::put('default_locale', $code);
        audit('platform.default_locale', null, ['code' => $code]);

        return redirect()->route('admin.languages.index')->with('success', __(':name is now the default language.', ['name' => available_locales()[$code]]));
    }

    /** Sube un .json traducido fuera del panel (el que da «Descargar .json», u otro con el mismo formato). */
    public function upload(Request $request, string $code)
    {
        abort_unless(Languages::isCustom($code), 404);
        $request->validate(['file' => ['required', 'file', 'extensions:json', 'max:5120']], [], ['file' => __('translations file')]);

        return $this->imported(redirect()->route('admin.languages.edit', $code), $code, $this->readJson($request));
    }

    public function edit(string $code)
    {
        abort_unless(Languages::isCustom($code), 404);

        return view('admin.languages.edit', [
            'code' => $code,
            'name' => Languages::custom()[$code],
            'progress' => Languages::progress($code),
            'active' => isset(Languages::active()[$code]),
            'engines' => AutoTranslator::engines(),
            'engine' => AutoTranslator::defaultEngine(),
            'pages' => collect(self::PREVIEW_PAGES)->filter(fn ($route) => \Illuminate\Support\Facades\Route::has($route))
                ->mapWithKeys(fn ($route, $label) => [route($route, ['preview_locale' => $code]) => __($label)])->all(),
        ]);
    }

    /** Textos del editor por AJAX: búsqueda en inglés, español o la traducción; estado; 30 por página. */
    public function strings(Request $request, string $code): JsonResponse
    {
        abort_unless(Languages::isCustom($code), 404);
        $search = mb_strtolower(trim((string) $request->query('q', '')));
        $status = in_array($request->query('status'), ['missing', 'done'], true) ? $request->query('status') : 'all';
        $translations = Languages::translations($code);

        $rows = collect(Languages::sources())
            ->map(fn ($spanish, $key) => ['key' => (string) $key, 'es' => $spanish, 'value' => $translations[$key] ?? ''])
            ->filter(fn ($row) => match ($status) {
                'missing' => $row['value'] === '',
                'done' => $row['value'] !== '',
                default => true,
            })
            ->filter(fn ($row) => $search === '' || str_contains(mb_strtolower($row['key'].' '.$row['es'].' '.$row['value']), $search))
            ->values();
        $pages = max(1, (int) ceil($rows->count() / self::PER_PAGE));
        $page = min($pages, max(1, (int) $request->query('page', 1)));

        return response()->json([
            'rows' => $rows->forPage($page, self::PER_PAGE)->values(),
            'page' => $page,
            'pages' => $pages,
            'matches' => $rows->count(),
        ] + $this->stats($code));
    }

    /** Guarda un texto por AJAX; vacío lo quita. Responde el avance para actualizarlo sin recargar. */
    public function updateString(Request $request, string $code): JsonResponse
    {
        abort_unless(Languages::isCustom($code), 404);
        $data = $request->validate(['key' => ['required', 'string'], 'value' => ['nullable', 'string', 'max:5000']]);
        abort_unless(array_key_exists($data['key'], Languages::sources()), 422, __('That text does not exist.'));
        $value = (string) ($data['value'] ?? '');

        if (trim($value) !== '' && $problem = Languages::problem($data['key'], $value)) {
            return response()->json(['message' => $problem, 'errors' => ['value' => [$problem]]], 422);
        }
        Languages::put($code, $data['key'], $value);

        return response()->json(['message' => trim($value) === '' ? __('Translation removed: it shows in English.') : __('Saved')] + $this->stats($code));
    }

    /** Botón del globo de una fila: traduce ese texto con el motor elegido y lo guarda. */
    public function autoTranslate(Request $request, string $code): JsonResponse
    {
        abort_unless(Languages::isCustom($code), 404);
        $data = $request->validate(['key' => ['required', 'string'], 'engine' => ['nullable', Rule::in(array_keys(AutoTranslator::engines()))]]);
        abort_unless(array_key_exists($data['key'], Languages::sources()), 422, __('That text does not exist.'));

        try {
            $value = AutoTranslator::translate([$data['key']], $code, $data['engine'] ?? AutoTranslator::defaultEngine())[$data['key']] ?? null;
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
        if ($value === null) {
            return response()->json(['message' => __('It could not be translated automatically. Write it by hand.')], 422);
        }
        Languages::put($code, $data['key'], $value);

        return response()->json(['value' => $value, 'message' => __('Translated automatically')] + $this->stats($code));
    }

    /**
     * «Traducir todo»: cada llamada traduce el siguiente lote de textos que faltan (40) y responde cuántos quedan; el
     * editor la repite hasta terminar. `skip` son los que no se pudieron traducir en esta pasada (no se reintentan).
     */
    public function autoTranslateAll(Request $request, string $code): JsonResponse
    {
        abort_unless(Languages::isCustom($code), 404);
        $data = $request->validate([
            'engine' => ['nullable', Rule::in(array_keys(AutoTranslator::engines()))],
            'skip' => ['nullable', 'array'], 'skip.*' => ['string'],
        ]);
        $skip = array_flip($data['skip'] ?? []);
        $missing = array_values(array_filter(array_keys(Languages::sources()),
            fn ($key) => ! isset($skip[$key]) && ! array_key_exists($key, Languages::translations($code)) && trim((string) $key) !== ''));
        $batch = array_slice($missing, 0, 40);

        try {
            $results = $batch ? AutoTranslator::translate($batch, $code, $data['engine'] ?? AutoTranslator::defaultEngine()) : [];
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
        $ok = array_filter($results, fn ($value) => $value !== null);
        if ($ok) {
            Languages::import($code, $ok);
        }

        return response()->json([
            'translated_now' => count($ok),
            'failed' => array_keys(array_diff_key($results, $ok)),
            'remaining' => count($missing) - count($batch),
            'done' => count($missing) <= count($batch),
        ] + $this->stats($code));
    }

    /**
     * Todos los textos en un .json (inglés => traducción, vacío si falta), para traducir fuera del panel y volver a
     * subirlo; también sirve de respaldo.
     */
    public function download(string $code)
    {
        abort_unless(Languages::isCustom($code), 404);
        $json = json_encode(Languages::template($code), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";

        return response()->streamDownload(fn () => print ($json), "fidelia-{$code}.json", ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    /** Quien lo tenía elegido vuelve al idioma por defecto. El de la plataforma no se borra hasta elegir otro. */
    public function destroy(string $code)
    {
        abort_unless(Languages::isCustom($code), 404);
        if (default_locale() === $code) {
            return redirect()->route('admin.languages.index')
                ->with('error', __('It is the platform’s default language. Choose another one in Superadmin › Settings first.'));
        }

        Tenant::withoutGlobalScopes()->where('locale', $code)->update(['locale' => default_locale()]);
        User::withoutGlobalScopes()->where('locale', $code)->update(['locale' => null]);
        $name = Languages::custom()[$code];
        Languages::remove($code);
        audit('platform.language_deleted', null, ['code' => $code, 'name' => $name]);

        return redirect()->route('admin.languages.index')->with('success', __('Language :name deleted.', ['name' => $name]));
    }

    /** El .json subido como «texto en inglés => traducción»; si no lo es, vuelve al formulario con el error. */
    private function readJson(Request $request): array
    {
        $values = json_decode((string) file_get_contents($request->file('file')->getRealPath()), true);
        if (! is_array($values) || array_is_list($values)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'file' => __('The file is not a valid translations .json: it must contain "English text": "translation" pairs, like the one from Download .json.'),
            ]);
        }

        return $values;
    }

    /** Importa y cuenta lo que entró y lo que no (con los primeros motivos), para mostrarlo al volver al editor. */
    private function imported(\Illuminate\Http\RedirectResponse $redirect, string $code, array $values)
    {
        [$count, $skipped] = Languages::import($code, $values);
        audit('platform.language_imported', null, ['code' => $code, 'imported' => $count, 'skipped' => count($skipped)]);
        $redirect->with('success', trans_choice(':count text imported.|:count texts imported.', $count));

        if ($skipped) {
            $examples = collect($skipped)->take(3)->map(fn ($reason, $key) => '“'.\Illuminate\Support\Str::limit($key, 60).'”: '.$reason)->implode(' · ');
            $redirect->with('warning', trans_choice(':count text was skipped.|:count texts were skipped.', count($skipped)).' '.$examples);
        }

        return $redirect;
    }

    private function stats(string $code): array
    {
        [$done, $total, $percent] = Languages::progress($code);

        return ['translated' => $done, 'total' => $total, 'percent' => $percent];
    }
}
