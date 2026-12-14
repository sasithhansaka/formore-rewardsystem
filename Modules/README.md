# Fidelia modules

Modules extend Fidelia without editing the core application. Each module lives in `Modules/<Name>/` and has a `module.json` file at its root.

## Create and package a module

Run `php artisan module:make Inventory` to create a starter module. Edit the generated manifest, service provider, controller, route, translations, views, and migrations. The module name must start with a capital letter and contain only letters and numbers.

Run `php artisan module:package Inventory` to create a ZIP in `storage/app/modules/`. Upload that ZIP from **Superadmin → Modules**. Installed modules are disabled by default; enable them in the Modules screen after reviewing their contents.

## Manifest fields

- `name` and `version` are required. `requires` can set the minimum Fidelia version.
- `providers` lists service providers under the `Modules\\<Name>\\` namespace.
- `menu` can add links to the admin or merchant panel. Each link names a registered route and may specify a section, icon, permission, and active-route pattern.
- `abilities` adds module permissions to the team permission list. Use a module-specific prefix, such as `inventory.view`.
- `features` adds module-specific plan features, such as `inventory`.
- `title`, `description`, `author`, and `image` provide listing details. Text fields can be strings or language maps.

The generated starter files under `app/Modules/stubs/` show the expected route, provider, controller, and view structure. A module's migrations run when that module is enabled. Keep its buyer documentation outside the package; `module:package` omits `tests/`, `docs/`, `documentation/`, and hidden files.
