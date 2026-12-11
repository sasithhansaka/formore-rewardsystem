<?php

namespace App\WebAnalytics;

use App\Models\AnalyticsEvent;
use Carbon\CarbonImmutable;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Reporte de Analítica web en Excel: un resumen con la comparación contra el periodo anterior y una hoja por cada
 * detalle del Resumen. Lo que llega del sitio público (títulos, orígenes, utm, textos de botones) se escribe SIEMPRE
 * como texto: nunca se interpreta como fórmula.
 */
final class ExcelReport
{
    private const INT = '#,##0';

    private const DEC = '0.0';

    private const PCT = '0.0%';

    private const MIN = '[m]:ss';

    private const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    private Writer $writer;

    private bool $first = true;

    public function __construct(private readonly Report $r, private readonly string $author = '') {}

    public function filename(): string
    {
        return __('web-analytics_:from_to_:to.xlsx', ['from' => $this->r->from->format('Y-m-d'), 'to' => $this->r->to->format('Y-m-d')]);
    }

    public function write(string $target = 'php://output'): void
    {
        $this->writer = new Writer;
        $this->writer->setCreator(platform_name());
        $this->writer->openToFile($target);

        $this->summary();
        $this->daily();
        $this->sheet('Pages', 'Most viewed pages', ['#', 'Page', 'Path', 'Page views', 'Visitors', 'Average time', 'Read depth'],
            array_map(fn ($p, $i) => [$i + 1, $p['title'], $p['path'], $p['visits'], $p['visitors'], self::minutes($p['seconds']), self::pct($p['scroll'])],
                $pages = $this->r->pages(), array_keys($pages)),
            [6, 36, 36, 14, 12, 13, 10], [null, null, null, self::INT, self::INT, self::MIN, '0%']);
        $this->sheet('Sources', 'Where visitors come from', ['Origin', 'Visitors'],
            array_map(fn ($s) => [$s['label'], $s['visitors']], $this->r->sources()), [40, 12], [null, self::INT]);
        $this->sheet('Campaigns', 'Campaigns (links with UTM)', ['UTM source', 'Medium', 'Campaign', 'Visitors', 'Page views'],
            array_map(fn ($c) => [$c['source'], $c['medium'], $c['campaign'], $c['visitors'], $c['visits']], $this->r->campaigns()),
            [22, 18, 32, 12, 14], [null, null, null, self::INT, self::INT]);
        $this->sheet('Devices', 'Visitors by device', ['Device', 'Visitors'],
            array_map(fn ($k, $n) => [isset(Report::DEVICES[$k]) ? __(Report::DEVICES[$k][0]) : $k, $n], array_keys($d = $this->r->devices()), $d), [20, 12], [null, self::INT]);
        $this->sheet('Browsers', 'Browsers', ['Browser', 'Visitors'],
            array_map(fn ($b) => [$b['label'] ?? __('Unknown'), $b['visitors']], $this->r->browsers()), [24, 12], [null, self::INT]);
        $this->sheet('Systems', 'Operating systems', ['System', 'Visitors'],
            array_map(fn ($b) => [$b['label'] ?? __('Unknown'), $b['visitors']], $this->r->systems()), [24, 12], [null, self::INT]);
        $this->sheet('Countries', 'Countries (reported by Cloudflare; the IP is not stored)', ['Country', 'Code', 'Visitors'],
            array_map(fn ($c) => [$c['name'], $c['label'] ?? '—', $c['visitors']], $this->r->countries()), [32, 10, 12], [null, null, self::INT]);
        $this->sheet('By hour', 'Page views by hour (Honduras time)', ['Hour', 'Page views'],
            array_map(fn ($h, $v) => [sprintf('%02d:00 – %02d:59', $h, $h), $v], array_keys($h = $this->r->hours()), $h), [16, 14], [null, self::INT]);
        $this->sheet('Clicks', 'Contact and external link clicks', ['Action', 'Detail', 'Times', 'Visitors'],
            array_map(fn ($e) => [$e['action'], $e['label'], $e['total'], $e['visitors']], $this->r->events()), [20, 60, 10, 12], [null, null, self::INT, self::INT]);
        $this->sheet('Heatmap', 'Most clicked elements per page', ['Page', 'Device', 'Element', 'Type', 'Clicks'],
            array_map(fn ($c) => [$c['path'], $c['device'], $c['element'], $c['type'], $c['clicks']], $this->r->clicksByElement()),
            [30, 14, 54, 14, 10], [null, null, null, null, self::INT]);

        $this->writer->close();
    }

    private function summary(): void
    {
        $c = $this->r->cards();
        $bold = (new Style)->setFontBold();
        $this->start('Overview', 'Public website analytics', [34, 18, 18, 12]);
        foreach ([
            'Period' => $this->r->rangeText().' ('.trans_choice(':count day|:count days', $this->r->days).')',
            'Compared with' => __(':range (previous period of the same length)', ['range' => $this->r->previous()->rangeText()]),
            'Generated' => $this->author !== ''
                ? __(':date (Honduras time) by :author', ['date' => now(Visit::TZ)->format('d/m/Y H:i'), 'author' => $this->author])
                : __(':date (Honduras time)', ['date' => now(Visit::TZ)->format('d/m/Y H:i')]),
            'Data source' => __('First-party measurement of the public website, without cookies or third parties. The IP is not stored.'),
        ] as $label => $value) {
            $this->writer->addRow(new Row([$this->cell(__($label), $bold), $this->cell($value)]));
        }
        $this->writer->addRow(new Row([]));
        $this->writer->addRow(new Row(array_map(fn ($h) => $this->cell(__($h), $bold), ['Metric', 'This period', 'Previous period', 'Change'])));

        $change = (new Style)->setFormat('+0.0%;-0.0%;0.0%');
        $metric = function (string $label, string $k, string $fmt, ?callable $v = null) use ($c, $change) {
            $v ??= fn ($x) => $x;
            $style = (new Style)->setFormat($fmt);
            $this->writer->addRow(new Row([
                $this->cell(__($label)), $this->cell($v($c[$k]['value']), $style), $this->cell($v($c[$k]['previous']), $style),
                $this->cell($c[$k]['change'] !== null ? $c[$k]['change'] / 100 : null, $change),
            ]));
        };
        $metric('Page views', 'visits', self::INT);
        $metric('Unique visitors (per day)', 'visitors', self::INT);
        $metric('Pages per visitor', 'pages_per_visitor', self::DEC);
        $metric('Bounce (viewed a single page)', 'bounce', self::PCT, self::pct(...));
        $metric('Average time on page', 'seconds', self::MIN, self::minutes(...));
        $metric('Average read depth (how far they scroll)', 'scroll', self::PCT, self::pct(...));
        $int = (new Style)->setFormat(self::INT);
        foreach (AnalyticsEvent::NAMES as $name => $label) {
            $this->writer->addRow(new Row([$this->cell(__('Clicks: :label', ['label' => __($label)])), $this->cell($c['summary']['events'][$name] ?? 0, $int), $this->cell($c['previous']['events'][$name] ?? 0, $int)]));
        }
    }

    private function daily(): void
    {
        $rows = [];
        foreach ($this->r->daily() as $date => $d) {
            $day = CarbonImmutable::parse($date, Visit::TZ);
            $rows[] = [$day->format('d/m/Y'), __(self::DAYS[$day->dayOfWeek]), $d['visits'], $d['visitors']];
        }
        $this->sheet('By day', 'Page views and visitors by day', ['Date', 'Day', 'Page views', 'Visitors'], $rows, [12, 12, 14, 12], [null, null, self::INT, self::INT]);
    }

    /** Hoja con título, encabezados en negrita y una fila por dato (formatos por columna). */
    private function sheet(string $name, string $title, array $headers, array $rows, array $widths, array $formats): void
    {
        $this->start($name, $title, $widths);
        $bold = (new Style)->setFontBold();
        $this->writer->addRow(new Row(array_map(fn ($h) => $this->cell(__($h), $bold), $headers)));
        $styles = array_map(fn ($f) => $f ? (new Style)->setFormat($f) : null, $formats);
        foreach ($rows as $row) {
            $this->writer->addRow(new Row(array_map(fn ($v, $i) => $this->cell($v, $styles[$i] ?? null), $row, array_keys($row))));
        }
        if (! $rows) {
            $this->writer->addRow(new Row([$this->cell(__('No data in this period.'))]));
        }
    }

    private function start(string $name, string $title, array $widths): void
    {
        $sheet = $this->first ? $this->writer->getCurrentSheet() : $this->writer->addNewSheetAndMakeItCurrent();
        $this->first = false;
        $sheet->setName(__($name));
        foreach ($widths as $i => $w) {
            $sheet->setColumnWidth($w, $i + 1);
        }
        $this->writer->addRow(new Row([$this->cell(__($title), (new Style)->setFontBold()->setFontSize(14))]));
        $this->writer->addRow(new Row([$this->cell($this->r->rangeText().' · '.platform_name())]));
        $this->writer->addRow(new Row([]));
    }

    /** Textos siempre como texto (un "=..." del sitio no se vuelve fórmula); números como números; null vacío. */
    private function cell(mixed $value, ?Style $style = null): Cell
    {
        return match (true) {
            $value === null => new Cell\EmptyCell(null, $style),
            is_int($value), is_float($value) => new Cell\NumericCell($value, $style),
            default => new Cell\StringCell((string) $value, $style),
        };
    }

    private static function pct(?float $v): ?float
    {
        return $v !== null ? $v / 100 : null;
    }

    private static function minutes(?float $seconds): ?float
    {
        return $seconds !== null ? $seconds / 86400 : null;
    }
}
