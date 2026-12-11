<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\WebAnalytics\ExcelReport;
use App\WebAnalytics\Report;
use App\WebAnalytics\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Analítica web del sitio público: Resumen, Mapa de calor, Ajustes y Excel (solo superadministración). */
class WebAnalyticsController extends Controller
{
    public function overview(Request $request)
    {
        $r = Report::fromRequest($request);

        return view('admin.analytics.overview', [
            'r' => $r,
            'cards' => $r->cards(),
            'daily' => $r->daily(),
            'devices' => $r->devices(),
            'pages' => $r->pages(),
            'sources' => $r->sources(),
            'campaigns' => $r->campaigns(),
            'browsers' => $r->browsers(),
            'systems' => $r->systems(),
            'countries' => $r->countries(),
            'hours' => $r->hours(),
            'events' => $r->events(),
            'enabled' => Visit::enabled(),
        ]);
    }

    public function heatmap(Request $request)
    {
        $r = Report::fromRequest($request);
        $device = is_string($request->query('device')) && array_key_exists($request->query('device'), Report::DEVICES) ? $request->query('device') : 'desktop';
        $pages = $r->heatmapPages($device);
        // Solo páginas de la lista (todas son del sitio medible): el visor nunca abre una URL arbitraria.
        $path = is_string($request->query('path')) ? $request->query('path') : ''; // ?path[]= no rompe la página
        $path = isset($pages[$path]) ? $path : (string) array_key_first($pages);

        return view('admin.analytics.heatmap', [
            'r' => $r,
            'device' => $device,
            'pages' => $pages,
            'path' => $path,
            'pageUrl' => url($path),
            'points' => $r->points($path, $device),
            'clicks' => $r->clickCount($path, $device),
            'elements' => $r->elements($path, $device),
            'views' => $r->viewsOf($path, $device),
            'enabled' => Visit::enabled(),
        ]);
    }

    public function settings()
    {
        return view('admin.analytics.settings', ['enabled' => Visit::enabled(), 'retention' => Visit::retentionDays()]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'retention_days' => ['required', 'integer', 'min:30', 'max:1095'],
        ]);
        PlatformSetting::put(Visit::ENABLED, (bool) $data['enabled']);
        PlatformSetting::put(Visit::RETENTION, (int) $data['retention_days']);
        audit('platform.web_analytics_updated', null, ['enabled' => (bool) $data['enabled'], 'retention_days' => (int) $data['retention_days']]);

        return back()->with('success', __('Web analytics settings saved.'));
    }

    public function export(Request $request): StreamedResponse
    {
        $report = new ExcelReport(Report::fromRequest($request), (string) $request->user()->name);

        return response()->streamDownload(fn () => $report->write(), $report->filename(),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
