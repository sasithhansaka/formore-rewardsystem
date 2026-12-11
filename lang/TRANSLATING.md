# Translating Fidelia (English source, Spanish translation)

The code is written in **English**. Spanish lives in `lang/es.json` (PHP/Blade) and `lang/js/es.json` (JavaScript).
Default language: `APP_LOCALE` in `.env` or *Superadmin › Settings › Default language*. Users switch with the language
selector (cookie + `users.locale`); each business picks the language of its customer pages, Wallet passes and messages
(`tenants.locale`). Tests run in Spanish (`phpunit.xml`), so a missing translation makes them fail.

## Rules

1. **Write the text in natural US English** and record the original Spanish *exactly* (same punctuation, accents,
   «», ¡¿, capitals and final period) as `"English": "Español"` in the JSON file. Placeholders use Laravel syntax
   (`:name`) on both sides.
2. **Blade:** `{{ __('Save') }}`. Component attributes: `label="Nombre"` → `:label="__('Name')"` (same for
   `placeholder`, `help`, `title`, `aria-label`, `alt`, `description`…). Text with variables:
   `{{ __('Hello, :name', ['name' => $user->name]) }}`.
3. **Inline HTML inside a sentence:** keep the whole sentence as one key and print it with
   `{!! __('Read the <a href=":url">terms</a>.', ['url' => e($url)]) !!}`. Every parameter printed with `{!! !!}` must go
   through `e()` unless it is trusted HTML. Never use `{!! !!}` for text without HTML.
4. **PHP:** `__('…')` for anything a person reads: flash messages, validation messages, exception messages shown to users
   (`LoyaltyException`, `abort(403, …)`), email subjects and bodies, Artisan command output and descriptions, API error
   messages, Wallet pass labels.
5. **Labels in constants/config** (`SubscriptionPlan::FEATURES`, `config('roles')`, `CreatorCatalog::COUNTRIES`…):
   write the values in English and translate where they are shown: `{{ __($label) }}` or a model method that returns
   `__($label)`. Keys used in validation or the database never change.
6. **JavaScript:** `import { t } from './i18n';` (adjust the relative path) and `t('Saved')`, `t('Hi, :name', { name })`.
   Record those strings in the slice's `js-es.json` (they go to `lang/js/es.json`).
7. **Do not translate:** code comments, developer logs (`Log::…`, `report()`), audit action codes, array keys, route
   names, URLs and slugs, database content, CSS classes, test files.
8. One English key = one Spanish text. If two Spanish texts would share the same English (e.g. *Activa*/*Activo*), make
   the English keys different (*Active*/*Enabled*) or use the same Spanish for both.
9. `<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">` instead of `lang="es"`.
10. Never use a key that is exactly the name of a Laravel translation group (`Auth`, `Pagination`, `Passwords`,
    `Validation`): on case-insensitive file systems (Windows) `__()` returns that group's array. Use e.g. `List pagination`.
11. `fallback_locale` is always `en` (config/app.php): the English source text is the fallback, so `trans_choice()` plurals
    work in English even when a Spanish platform default is set.

## Adding a language

From *Superadmin › Languages* (`App\Localization\Languages`, `Admin\LanguageController`): add the language (name and ISO
code), then translate it in the AJAX editor with live preview, or download the `.json` with every text and upload it
translated. The list of texts is the keys of `lang/es.json` + `lang/js/es.json`; added languages are stored in the
`languages` platform setting and their translations in `storage/app/lang/{code}.json` (registered with
`addJsonPath`, never replaced by updates). `available_locales()` = built-in (`en`, `es`) + added. Laravel's group files
(`lang/es/` validation, passwords) are not part of the editor: an added language shows those messages in English.

## Glossary (Spanish → English)

empresa / comercio / negocio → business · superadministrador → superadmin · programa → program · tarjeta → card ·
pase → pass · sellos → stamps · puntos → points · cashback → cashback · descuento por nivel → tier discount ·
cupón → coupon · tarjeta de regalo → gift card · membresía → membership · paquete de visitas → visit pack ·
recompensa → reward · nivel → tier · acreditar → credit · canjear → redeem · revertir → reverse · consumir → use ·
renovar → renew · movimientos → transactions · clientes → customers · referidos → referrals · campañas → campaigns ·
automatizaciones → automations · sucursal → branch · equipo → team · cajero → cashier · gerente de sucursal → branch manager ·
propietario → owner · escáner de caja → cashier scanner · inscripción → sign-up · plan y facturación → plan & billing ·
desarrolladores → developers · marca y SEO → branding & SEO · colas y trabajos → queues & jobs · auditoría → audit log ·
configuración → settings · resumen → overview · modo soporte → support mode · prueba gratis → free trial ·
agencia → agency · subcuenta → sub-account · clasificación → leaderboard · regalo de bienvenida → welcome gift ·
consentimiento → consent · cerrar sesión → log out · iniciar sesión → log in. Spanish *tú* → English *you*.
