<?php

namespace App\WebAnalytics;

use App\Models\AnalyticsEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Locale;
use Throwable;

/**
 * Cifras de Analítica web para un periodo (Resumen, Mapa de calor y Excel). Todo sale de consultas directas a las
 * tablas analytics_*: nada se estima. El visitante es un hash diario, así que "visitantes únicos" de un periodo es la
 * suma de los únicos de cada día (no se sigue a nadie entre días). Los días y horas son de Honduras (Visit::TZ).
 */
class Report
{
    /** Etiquetas en inglés (PERIODS y DEVICES): se muestran con __(). */
    public const PERIODS = [
        'hoy' => 'Today',
        '7' => '7 days',
        '30' => '30 days',
        '90' => '90 days',
        'rango' => 'Date range',
    ];

    /** Mapa de calor: nombre y pantalla (ancho x alto en px) con que se muestra la página. */
    public const DEVICES = [
        'desktop' => ['Computer', 1366, 768],
        'tablet' => ['Tablet', 820, 1180],
        'mobile' => ['Mobile', 390, 844],
    ];

    public const ROWS = 100;

    public readonly string $period;

    public readonly CarbonImmutable $from;

    public readonly CarbonImmutable $to;

    public readonly int $days;

    public function __construct(string $period = '30', ?string $from = null, ?string $to = null)
    {
        $today = CarbonImmutable::today(Visit::TZ);
        $this->period = array_key_exists($period, self::PERIODS) ? $period : '30';

        [$start, $end] = match ($this->period) {
            'hoy' => [$today, $today],
            'rango' => self::range($from, $to) ?? [$today->subDays(29), $today],
            default => [$today->subDays((int) $this->period - 1), $today],
        };
        $this->from = $start->startOfDay();
        $this->to = $end->endOfDay();
        $this->days = (int) $this->from->diffInDays($this->to->startOfDay()) + 1;
    }

    /** ?periodo=7|30|90|hoy|rango&desde=Y-m-d&hasta=Y-m-d */
    public static function fromRequest(Request $request): self
    {
        $q = fn (string $k) => is_string($request->query($k)) ? $request->query($k) : null;

        return new self($q('periodo') ?? '30', $q('desde'), $q('hasta'));
    }

    /** Rango escrito a mano: fechas válidas, en orden, sin futuro y de hasta 3 años. */
    private static function range(?string $from, ?string $to): ?array
    {
        if (! $from || ! $to || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            return null;
        }
        try {
            $f = CarbonImmutable::createFromFormat('!Y-m-d', $from, Visit::TZ);
            $t = CarbonImmutable::createFromFormat('!Y-m-d', $to, Visit::TZ);
        } catch (Throwable) {
            return null;
        }
        if (! $f || ! $t || $f->format('Y-m-d') !== $from || $t->format('Y-m-d') !== $to) {
            return null;
        }
        $today = CarbonImmutable::today(Visit::TZ);
        [$f, $t] = [min($f, $today), min($t, $today)];
        if ($f > $t) {
            [$f, $t] = [$t, $f];
        }

        return [max($f, $t->subYears(3)), $t];
    }

    /** Parámetros del filtro, para enlaces (exportar, mapa de calor). */
    public function params(): array
    {
        return $this->period === 'rango'
            ? ['periodo' => 'rango', 'desde' => $this->from->toDateString(), 'hasta' => $this->to->toDateString()]
            : ['periodo' => $this->period];
    }

    public function rangeText(): string
    {
        $f = $this->from->format('d/m/Y');
        $t = $this->to->format('d/m/Y');

        return $f === $t ? $f : $f.' – '.$t;
    }

    /** El periodo inmediatamente anterior, de la misma duración. */
    public function previous(): self
    {
        return new self('rango', $this->from->subDays($this->days)->toDateString(), $this->from->subDay()->toDateString());
    }

    // ---------------------------------------------------------------- resumen

    /** Cifras del periodo sin formato. null = sin datos para calcularla (no se muestra 0 inventado). */
    public function summary(): array
    {
        $agg = $this->views()->selectRaw('COUNT(*) v, COUNT(DISTINCT visitor) u')->first();
        $read = $this->views()->whereNotNull('duration')->selectRaw('AVG(duration) seg, AVG(scroll) scroll')->first();
        // Rebote: visitantes del día que vieron una sola página.
        $perVisitor = $this->views()->selectRaw('COUNT(*) c')->groupBy('visitor');
        $bounce = DB::query()->fromSub($perVisitor, 't')->selectRaw('COUNT(*) total, COALESCE(SUM(CASE WHEN c = 1 THEN 1 ELSE 0 END), 0) bounces')->first();
        $visits = (int) $agg->v;
        $visitors = (int) $agg->u;

        return [
            'visits' => $visits,
            'visitors' => $visitors,
            'pages_per_visitor' => $visitors > 0 ? $visits / $visitors : null,
            'bounce' => (int) $bounce->total > 0 ? (int) $bounce->bounces / (int) $bounce->total * 100 : null,
            'seconds' => $read->seg !== null ? (float) $read->seg : null,
            'scroll' => $read->scroll !== null ? (float) $read->scroll : null,
            'events' => $this->eventRows()->selectRaw('name, COUNT(*) n')->groupBy('name')->pluck('n', 'name')->map(fn ($n) => (int) $n)->all(),
        ];
    }

    /** Tarjetas del Resumen: valor del periodo, del anterior y variación (%). */
    public function cards(): array
    {
        $now = $this->summary();
        $before = $this->previous()->summary();
        $card = fn (string $k) => [
            'value' => $now[$k],
            'previous' => $before[$k],
            'change' => $now[$k] !== null && $before[$k] ? round(($now[$k] - $before[$k]) / $before[$k] * 100, 1) : null,
        ];

        return ['visits' => $card('visits'), 'visitors' => $card('visitors'), 'pages_per_visitor' => $card('pages_per_visitor'),
            'seconds' => $card('seconds'), 'bounce' => $card('bounce'), 'scroll' => $card('scroll'), 'summary' => $now, 'previous' => $before];
    }

    /** Páginas vistas y visitantes por día (con 0 en los días sin datos). [Y-m-d => [visits, visitors]] */
    public function daily(): array
    {
        $days = [];
        for ($d = $this->from; $d <= $this->to; $d = $d->addDay()) {
            $days[$d->toDateString()] = ['visits' => 0, 'visitors' => 0];
        }
        $expr = $this->local('date');
        foreach ($this->views()->selectRaw("{$expr} d, COUNT(*) v, COUNT(DISTINCT visitor) u")->groupByRaw($expr)->get() as $r) {
            if (isset($days[$r->d])) {
                $days[$r->d] = ['visits' => (int) $r->v, 'visitors' => (int) $r->u];
            }
        }

        return $days;
    }

    /** Visitantes por dispositivo. [desktop => n, ...] de mayor a menor. */
    public function devices(): array
    {
        return $this->views()->selectRaw('device, COUNT(DISTINCT visitor) u')->groupBy('device')->orderByDesc('u')
            ->pluck('u', 'device')->map(fn ($n) => (int) $n)->all();
    }

    public function pages(): array
    {
        return $this->views()->groupBy('path')
            ->selectRaw('path, MAX(title) title, COUNT(*) v, COUNT(DISTINCT visitor) u, AVG(duration) seg, AVG(scroll) scroll')
            ->orderByDesc('v')->limit(self::ROWS)->get()
            ->map(fn ($r) => [
                'title' => self::pageTitle((string) $r->title, $r->path), 'path' => $r->path, 'visits' => (int) $r->v, 'visitors' => (int) $r->u,
                'seconds' => $r->seg !== null ? (float) $r->seg : null, 'scroll' => $r->scroll !== null ? (float) $r->scroll : null,
            ])->all();
    }

    /** De dónde llegan (dominio), por visitantes. "Directo": quien no trajo ningún dominio en todo el día. */
    public function sources(): array
    {
        $rows = $this->views()->whereNotNull('referrer')->groupBy('referrer')->selectRaw('referrer k, COUNT(DISTINCT visitor) u')
            ->orderByDesc('u')->limit(self::ROWS)->get()->map(fn ($r) => ['label' => $r->k, 'visitors' => (int) $r->u])->all();
        $direct = $this->views()->distinct()->count('visitor') - $this->views()->whereNotNull('referrer')->distinct()->count('visitor');
        if ($direct > 0) {
            $rows[] = ['label' => __('Direct or unknown'), 'visitors' => $direct];
        }
        usort($rows, fn ($a, $b) => $b['visitors'] <=> $a['visitors']);

        return array_slice($rows, 0, self::ROWS);
    }

    public function campaigns(): array
    {
        return $this->views()->whereNotNull('utm_source')->groupBy('utm_source', 'utm_medium', 'utm_campaign')
            ->selectRaw('utm_source, utm_medium, utm_campaign, COUNT(DISTINCT visitor) u, COUNT(*) v')
            ->orderByDesc('u')->limit(self::ROWS)->get()
            ->map(fn ($r) => ['source' => $r->utm_source, 'medium' => $r->utm_medium ?? '—', 'campaign' => $r->utm_campaign ?? '—', 'visitors' => (int) $r->u, 'visits' => (int) $r->v])
            ->all();
    }

    public function browsers(): array
    {
        return $this->byVisitors('browser');
    }

    public function systems(): array
    {
        return $this->byVisitors('os');
    }

    public function countries(): array
    {
        return array_map(fn ($r) => $r + ['name' => self::countryName($r['label'])], $this->byVisitors('country'));
    }

    /** Páginas vistas por hora de Honduras, 0..23. */
    public function hours(): array
    {
        $hours = array_fill(0, 24, 0);
        $expr = $this->local('hour');
        foreach ($this->views()->selectRaw("{$expr} h, COUNT(*) v")->groupByRaw($expr)->get() as $r) {
            $hours[(int) $r->h] = (int) $r->v;
        }

        return $hours;
    }

    /** Clics de contacto y enlaces externos agrupados por acción y destino. */
    public function events(): array
    {
        return $this->eventRows()->groupBy('name', 'label')
            ->selectRaw('name, label, COUNT(*) total, COUNT(DISTINCT visitor) u')
            ->orderByDesc('total')->limit(self::ROWS)->get()
            ->map(fn ($r) => ['action' => isset(AnalyticsEvent::NAMES[$r->name]) ? __(AnalyticsEvent::NAMES[$r->name]) : $r->name, 'name' => $r->name, 'label' => $r->label ?: '—', 'total' => (int) $r->total, 'visitors' => (int) $r->u])
            ->all();
    }

    // ---------------------------------------------------------- mapa de calor

    /**
     * Páginas para elegir en el mapa de calor: las principales del sitio (aunque aún no tengan clics) y cualquier
     * otra con visitas o clics en el periodo. [path => [title, clicks]], primero las de más clics.
     */
    public function heatmapPages(string $device): array
    {
        $clicks = $this->clicks($device)->groupBy('path')->selectRaw('path, COUNT(*) n')->orderByDesc('n')->limit(self::ROWS)->pluck('n', 'path');
        $paths = $clicks->keys()->merge($this->views()->distinct()->limit(self::ROWS)->pluck('path'))
            ->merge(array_map(fn ($r) => route($r, [], false), ['landing', 'agency', 'docs.api', 'guides']))->unique();
        $pages = [];
        foreach ($paths as $path) {
            $pages[$path] = ['title' => self::pageTitle('', $path), 'clicks' => (int) ($clicks[$path] ?? 0)];
        }
        uasort($pages, fn ($a, $b) => [$b['clicks'], $a['title']] <=> [$a['clicks'], $b['title']]);

        return $pages;
    }

    /** Puntos del mapa (los 5000 más recientes). */
    public function points(string $path, string $device): array
    {
        return $this->clicks($device)->where('path', $path)->orderByDesc('id')->limit(5000)
            ->get(['selector as s', 'ox', 'oy', 'x', 'y'])
            ->map(fn ($p) => ['s' => $p->s, 'ox' => $p->ox !== null ? (int) $p->ox : null, 'oy' => $p->oy !== null ? (int) $p->oy : null, 'x' => (int) $p->x, 'y' => (int) $p->y])
            ->all();
    }

    public function clickCount(string $path, string $device): int
    {
        return $this->clicks($device)->where('path', $path)->count();
    }

    /** Elementos con más clics de la página. */
    public function elements(string $path, string $device): array
    {
        $base = $this->clicks($device)->where('path', $path)->whereNotNull('selector');
        $rows = (clone $base)->groupBy('selector')->selectRaw('selector, COUNT(*) total')->orderByDesc('total')->limit(15)->get();
        $labels = self::topLabels($base, ['selector'], $rows);

        return $rows->map(fn ($r) => ['selector' => $r->selector, 'text' => $labels[$r->selector] ?? $r->selector, 'type' => self::elementType($r->selector), 'total' => (int) $r->total])
            ->all();
    }

    public function viewsOf(string $path, string $device): int
    {
        return $this->views()->where('path', $path)->where('device', $device)->count();
    }

    /** Para el Excel: clics por página, dispositivo y elemento. */
    public function clicksByElement(int $limit = 500): array
    {
        $base = DB::table('analytics_clicks')->whereBetween('created_at', $this->utc())->whereNotNull('selector');
        $rows = (clone $base)->groupBy('path', 'device', 'selector')->selectRaw('path, device, selector, COUNT(*) total')
            ->orderByDesc('total')->limit($limit)->get();
        $labels = self::topLabels($base, ['path', 'device', 'selector'], $rows);

        return $rows
            ->map(fn ($r) => ['path' => $r->path, 'device' => isset(self::DEVICES[$r->device]) ? __(self::DEVICES[$r->device][0]) : $r->device, 'element' => $labels[$r->path.'|'.$r->device.'|'.$r->selector] ?? $r->selector,
                'type' => self::elementType($r->selector), 'clicks' => (int) $r->total])
            ->all();
    }

    /** "…>h3:nth-of-type(1)" o "a#crear" -> tipo legible. */
    public static function elementType(string $selector): string
    {
        $last = substr((string) strrchr('>'.$selector, '>'), 1);
        preg_match('/^([a-z][a-z0-9]*)/', $last, $m);

        return __(match ($m[1] ?? '') {
            'a' => 'Link',
            'button', 'summary' => 'Button',
            'img', 'picture', 'video', 'figure', 'svg' => 'Image',
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6' => 'Heading',
            'input', 'select', 'textarea', 'label' => 'Form',
            'p', 'span', 'strong', 'small', 'li' => 'Text',
            default => 'Block',
        });
    }

    // ---------------------------------------------------------------- formato

    public static function duration(?float $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }
        $s = max(0, (int) round($seconds));

        return intdiv($s, 60).':'.str_pad((string) ($s % 60), 2, '0', STR_PAD_LEFT);
    }

    /** "Precios · Fidelia" -> "Precios"; "/" -> "Inicio". */
    /** Nombre de la página: el que arma el servidor para esa ruta (un título enviado por el navegador se ignora). */
    public static function pageTitle(string $title, string $path): string
    {
        return Visit::title($path) ?? $path;
    }

    /**
     * Texto más frecuente de cada elemento (con MAX, un solo clic falso podría renombrarlo en los reportes).
     * $keys: columnas que identifican el elemento; devuelve ["col1|col2…" => texto].
     */
    private static function topLabels(Builder $base, array $keys, \Illuminate\Support\Collection $rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }
        $query = (clone $base)->whereNotNull('label');
        foreach ($keys as $key) {
            $query->whereIn($key, $rows->pluck($key)->unique()->values()->all());
        }
        $labels = [];
        foreach ($query->groupBy([...$keys, 'label'])->selectRaw(implode(', ', $keys).', label, COUNT(*) c')->orderByDesc('c')->get() as $r) {
            $labels[implode('|', array_map(fn ($k) => $r->{$k}, $keys))] ??= $r->label;
        }

        return $labels;
    }

    public static function countryName(?string $code): string
    {
        if (! $code || ! preg_match('/^[A-Z]{2}$/', $code)) {
            return __('Unknown');
        }
        $flag = mb_chr(0x1F1E6 + ord($code[0]) - 65).mb_chr(0x1F1E6 + ord($code[1]) - 65);

        return $flag.' '.((class_exists(Locale::class) ? Locale::getDisplayRegion('-'.$code, app()->getLocale()) : '') ?: $code);
    }

    // -------------------------------------------------------------- consultas

    /** El periodo en UTC, como se guarda. */
    public function utc(): array
    {
        return [$this->from->utc(), $this->to->utc()];
    }

    private function views(): Builder
    {
        return DB::table('analytics_page_views')->whereBetween('created_at', $this->utc());
    }

    private function eventRows(): Builder
    {
        return DB::table('analytics_events')->whereBetween('created_at', $this->utc());
    }

    private function clicks(string $device): Builder
    {
        return DB::table('analytics_clicks')->where('device', $device)->whereBetween('created_at', $this->utc());
    }

    /** [label, visitors] agrupado por una columna (null = "Desconocido" en la vista). */
    private function byVisitors(string $column): array
    {
        return $this->views()->groupBy($column)->selectRaw("{$column} k, COUNT(DISTINCT visitor) u")->orderByDesc('u')->limit(self::ROWS)->get()
            ->map(fn ($r) => ['label' => $r->k, 'visitors' => (int) $r->u])->all();
    }

    // ponytail: desfase fijo (correcto para America/Tegucigalpa, sin horario de verano), como DashboardMetrics.
    private function local(string $part): string
    {
        $minutes = (int) round(CarbonImmutable::now(Visit::TZ)->utcOffset());

        if (DB::connection()->getDriverName() === 'sqlite') {
            return $part === 'date' ? "date(created_at, '{$minutes} minutes')" : "CAST(strftime('%H', created_at, '{$minutes} minutes') AS INTEGER)";
        }

        return $part === 'date' ? "DATE(DATE_ADD(created_at, INTERVAL {$minutes} MINUTE))" : "HOUR(DATE_ADD(created_at, INTERVAL {$minutes} MINUTE))";
    }
}
