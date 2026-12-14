<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\ModuleCatalog;
use App\Modules\ModuleException;
use App\Modules\ModuleManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Superadmin › Módulos: pestañas Instalados (encender, apagar, eliminar) y Disponibles (a la venta, de ModuleCatalog),
 * y la página para subir el .zip de un módulo. Guía: Modules/README.md.
 */
class ModuleController extends Controller
{
    public function __construct(private ModuleManager $modules) {}

    public function index(Request $request, ModuleCatalog $catalog)
    {
        $tab = $request->query('tab') === 'available' ? 'available' : 'installed';

        return view('admin.modules', [
            'tab' => $tab,
            'modules' => $this->modules->all(),
            'manager' => $this->modules,
            'catalog' => $tab === 'available' ? $catalog->get() : null, // solo esta pestaña consulta el servidor
        ]);
    }

    public function install()
    {
        $folder = $this->modules->path();

        return view('admin.modules-install', [
            'writable' => is_dir($folder) ? is_writable($folder) : is_writable(dirname($folder)),
            'maxUpload' => upload_limit_mb(),
        ]);
    }

    /** La imagen de module.json ("image"), servida desde la carpeta del módulo. */
    public function image(string $name)
    {
        $module = $this->modules->all()[$name] ?? null;
        $file = $module && $module['image'] ? realpath($module['path'].'/'.$module['image']) : false;
        abort_unless($file && str_starts_with($file, realpath($module['path']).DIRECTORY_SEPARATOR) && is_file($file), 404);

        return response()->file($file, ['Cache-Control' => 'private, max-age=3600']);
    }

    public function upload(Request $request)
    {
        $request->validate(['package' => ['required', 'file', 'mimes:zip', 'max:'.(upload_limit_mb() * 1024)]],
            ['package.mimes' => __('Upload the module’s .zip file.')], ['package' => __('module package')]);

        $lock = Cache::lock('platform-modules', 300);
        if (! $lock->get()) {
            return $this->failed($request, __('A module is already being installed. Wait for it to finish.'), 409);
        }
        try {
            $result = $this->modules->install($request->file('package')->getRealPath());
        } catch (ModuleException $e) {
            return $this->failed($request, $e->getMessage());
        } finally {
            $lock->release();
        }
        $module = $result['module'];
        audit('platform.module_installed', null, ['module' => $module['name'], 'version' => $module['version'], 'from' => $result['from']]);

        $message = match (true) {
            $result['from'] === null => __(':module :version was installed. Turn it on to use it.', ['module' => ModuleManager::text($module['title']), 'version' => $module['version']]),
            $result['from'] === $module['version'] => __(':module :version was installed again.', ['module' => ModuleManager::text($module['title']), 'version' => $module['version']]),
            $module['enabled'] => __(':module was updated from :from to :version and its migrations were applied.', ['module' => ModuleManager::text($module['title']), 'from' => $result['from'], 'version' => $module['version']]),
            default => __(':module was updated from :from to :version.', ['module' => ModuleManager::text($module['title']), 'from' => $result['from'], 'version' => $module['version']]),
        };

        // La ventana de progreso (resources/js/update-progress.js) pide JSON y, al continuar, abre la lista de instalados.
        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => $message, 'redirect' => route('admin.modules')])
            : redirect()->route('admin.modules')->with('success', $message);
    }

    private function failed(Request $request, string $message, int $status = 422)
    {
        return $request->expectsJson() ? response()->json(['ok' => false, 'message' => $message], $status) : back()->with('error', $message);
    }

    public function status(Request $request, string $name)
    {
        $on = $request->boolean('enabled');
        try {
            $module = $on ? $this->modules->enable($name) : $this->modules->disable($name);
        } catch (ModuleException $e) {
            return back()->with('error', $e->getMessage());
        }
        audit($on ? 'platform.module_enabled' : 'platform.module_disabled', null, ['module' => $name, 'version' => $module['version']]);

        return back()->with('success', $on
            ? __(':module is on.', ['module' => ModuleManager::text($module['title'])])
            : __(':module is off. Its data stays in the database.', ['module' => ModuleManager::text($module['title'])]));
    }

    public function destroy(string $name)
    {
        try {
            $module = $this->modules->find($name);
            $this->modules->delete($name);
        } catch (ModuleException $e) {
            return back()->with('error', $e->getMessage());
        }
        audit('platform.module_deleted', null, ['module' => $name, 'version' => $module['version']]);

        return back()->with('success', __(':module was deleted. Its tables stay in the database.', ['module' => ModuleManager::text($module['title'])]));
    }
}
