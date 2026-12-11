<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Updates\UpdateException;
use App\Updates\Updater;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Superadmin › Actualizaciones: subir update_X.Y.Z.zip para actualizar sin FTP (archivos, migraciones y cachés). */
class UpdateController extends Controller
{
    public function index()
    {
        return view('admin.updates', [
            'version' => platform_version(config('app.update_root') ?: base_path()),
            'history' => array_slice((array) platform_setting('update_history', []), 0, 10),
            'maxUpload' => $this->maxUploadMb(),
        ]);
    }

    public function upload(Request $request)
    {
        $request->validate(['package' => ['required', 'file', 'mimes:zip', 'max:'.($this->maxUploadMb() * 1024)]],
            ['package.mimes' => __('Upload the update_X.Y.Z.zip file.')], ['package' => __('update package')]);

        $lock = Cache::lock('platform-update', 900);
        if (! $lock->get()) {
            return $this->failed($request, __('An update is already in progress. Wait for it to finish.'), 409);
        }
        @set_time_limit(900);
        $zip = $request->file('package')->getRealPath();
        try {
            $result = (new Updater(config('app.update_root') ?: base_path()))->apply($zip);
        } catch (UpdateException $e) {
            return $this->failed($request, $e->getMessage());
        } finally {
            $lock->release();
        }

        $entry = ['from' => $result['from'], 'to' => $result['to'], 'files' => $result['files'], 'deleted' => $result['deleted'],
            'backup' => basename($result['backup']), 'at' => now()->toIso8601String(), 'by' => $request->user()->email];
        PlatformSetting::put('update_history', array_slice([$entry, ...(array) platform_setting('update_history', [])], 0, 20));
        audit('platform.updated', null, $entry);

        $message = __('Fidelia was updated from version :from to :to: :files files replaced and migrations applied.', [
            'from' => $result['from'], 'to' => $result['to'], 'files' => $result['files'],
        ]);

        // La ventana de progreso (resources/js/update-progress.js) pide JSON; sin JavaScript, el formulario recarga la página.
        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => $message, 'version' => $result['to']])
            : redirect()->route('admin.updates')->with('success', $message);
    }

    private function failed(Request $request, string $message, int $status = 422)
    {
        return $request->expectsJson() ? response()->json(['ok' => false, 'message' => $message], $status) : back()->with('error', $message);
    }

    /** Lo que PHP deja subir (upload_max_filesize y post_max_size), en MB. */
    private function maxUploadMb(): int
    {
        $bytes = fn (string $v) => (int) $v * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower(substr(trim($v), -1))] ?? 1);

        return max(1, intdiv(min($bytes((string) ini_get('upload_max_filesize')), $bytes((string) ini_get('post_max_size'))), 1048576));
    }
}
