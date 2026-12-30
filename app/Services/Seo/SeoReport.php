<?php

namespace App\Services\Seo;

use App\Models\SeoPage;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SeoReport
{
    public const SORTABLE_COLUMNS = [
        'total_views',
        'total_unique',
        'total_line_clicks',
        'organic_views',
        'line_views',
        'social_views',
        'direct_views',
        'path',
        'updated_at',
    ];

    public const SOURCE_LABELS = [
        'organic' => 'Google / Organic',
        'line' => 'LINE OA',
        'direct' => 'เข้าชมโดยตรง (Direct)',
        'social' => 'Social Media',
        'referral' => 'ลิงก์ภายนอก (Referral)',
    ];

    public const TYPE_LABELS = [
        'landing' => 'หน้าแรก',
        'rooms' => 'ห้องพัก',
        'rooms_detail' => 'เฉพาะห้องพักรายห้อง (1–10+)',
        'articles' => 'บทความ',
        'gallery' => 'แกลเลอรี',
        'contact' => 'ติดต่อเรา',
        'other' => 'อื่นๆ',
    ];

    /**
     * คำนวณช่วงวันที่จาก Preset หรือ Custom Range
     *
     * @param  array<string, mixed>  $filters
     * @return array{range: string, from: string, to: string}
     */
    public function resolveRange(array $filters): array
    {
        $requested = (string) ($filters['range'] ?? '7d');
        $range = in_array($requested, ['today', '7d', '30d', 'custom'], true)
            ? $requested
            : '7d';

        $today = Carbon::today();

        return match ($range) {
            'today' => ['range' => 'today', 'from' => $today->toDateString(), 'to' => $today->toDateString()],
            '30d' => ['range' => '30d', 'from' => $today->copy()->subDays(29)->toDateString(), 'to' => $today->toDateString()],
            'custom' => $this->resolveCustomRange($filters, $today),
            default => ['range' => '7d', 'from' => $today->copy()->subDays(6)->toDateString(), 'to' => $today->toDateString()],
        };
    }

    /**
     * คำนวณช่วงเวลาก่อนหน้าที่มีความยาวเท่ากัน เพื่อเทียบ % ขึ้น/ลง
     *
     * @return array{from: string, to: string}
     */
    public function previousRange(string $from, string $to): array
    {
        $start = Carbon::parse($from);
        $end = Carbon::parse($to);
        $days = $start->diffInDays($end) + 1;

        $prevTo = $start->copy()->subDay();
        $prevFrom = $prevTo->copy()->subDays($days - 1);

        return ['from' => $prevFrom->toDateString(), 'to' => $prevTo->toDateString()];
    }

    /**
     * สรุป KPI ภาพรวม พร้อม % เปรียบเทียบช่วงก่อนหน้า และอัตราคลิก LINE (CTR %)
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function summary(string $from, string $to, array $filters): array
    {
        $prevRange = $this->previousRange($from, $to);
        $currentTotals = $this->aggregatePeriod($from, $to, $filters, true);
        $prevTotals = $this->aggregatePeriod($prevRange['from'], $prevRange['to'], $filters, false);

        $totalViews = (int) ($currentTotals->total_views ?? 0);
        $totalUnique = (int) ($currentTotals->total_unique ?? 0);
        $totalClicks = (int) ($currentTotals->total_line_clicks ?? 0);
        $mobileViews = (int) ($currentTotals->mobile_views ?? 0);
        $desktopViews = (int) ($currentTotals->desktop_views ?? 0);

        $prevViews = (int) ($prevTotals->total_views ?? 0);
        $prevUnique = (int) ($prevTotals->total_unique ?? 0);
        $prevClicks = (int) ($prevTotals->total_line_clicks ?? 0);

        $pages = $this->applyPageFilters(DB::table('seo_pages'), $filters)
            ->select(['meta_title', 'meta_description', 'og_image', 'is_indexable'])
            ->get();

        $optimizedCount = $pages->filter(function (object $row): bool {
            $page = new SeoPage([
                'meta_title' => $row->meta_title,
                'meta_description' => $row->meta_description,
                'og_image' => $row->og_image,
                'is_indexable' => (bool) $row->is_indexable,
            ]);

            return $page->healthSummary()['status'] === 'good';
        })->count();

        return [
            'total_views' => $totalViews,
            'total_unique' => $totalUnique,
            'total_line_clicks' => $totalClicks,
            'ctr_percent' => $totalViews > 0 ? round(($totalClicks / $totalViews) * 100, 1) : 0.0,
            'views_delta' => $this->calcDelta($totalViews, $prevViews),
            'unique_delta' => $this->calcDelta($totalUnique, $prevUnique),
            'clicks_delta' => $this->calcDelta($totalClicks, $prevClicks),
            'mobile_percent' => $totalViews > 0 ? (int) round(($mobileViews / $totalViews) * 100) : 0,
            'desktop_percent' => $totalViews > 0 ? (int) round(($desktopViews / $totalViews) * 100) : 0,
            'total_pages' => $pages->count(),
            'optimized_pages' => $optimizedCount,
            'prev_from' => $prevRange['from'],
            'prev_to' => $prevRange['to'],
        ];
    }

    /**
     * ข้อมูล Top 5 หน้ายอดนิยม พร้อม % เปรียบเทียบช่วงก่อนหน้า
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, object>
     */
    public function topPages(string $from, string $to, array $filters, int $limit = 5): Collection
    {
        $topFilters = array_merge($filters, ['sort' => 'total_views', 'dir' => 'desc']);
        $top = $this->baseQuery($from, $to, $topFilters)->limit($limit)->get();

        if ($top->isEmpty()) {
            return $top;
        }

        $prevRange = $this->previousRange($from, $to);
        $source = trim((string) ($filters['source'] ?? ''));
        $statsTable = DB::getTablePrefix().'seo_daily_stats';

        $prevViewsById = DB::table('seo_daily_stats')
            ->whereIn('seo_page_id', $top->pluck('id')->all())
            ->whereBetween('stat_date', [$prevRange['from'], $prevRange['to']])
            ->when($source !== '', fn ($q) => $q->where('source', $source))
            ->select('seo_page_id')
            ->selectRaw("COALESCE(SUM({$statsTable}.views), 0) as total_views")
            ->groupBy('seo_page_id')
            ->pluck('total_views', 'seo_page_id');

        return $top->map(function (object $row) use ($prevViewsById): object {
            $views = (int) $row->total_views;
            $clicks = (int) $row->total_line_clicks;
            $prevViews = (int) ($prevViewsById[$row->id] ?? 0);

            $row->delta_percent = $this->calcDelta($views, $prevViews);
            $row->ctr_percent = $views > 0 ? round(($clicks / $views) * 100, 1) : 0.0;

            return $row;
        });
    }

    /**
     * สร้างชุดข้อมูลรายวัน + พิกัดกราฟ SVG แบบ Multi-Line สำหรับทั้งโหมด Views และแยกช่องทาง
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dailyChart(string $from, string $to, array $filters): array
    {
        $source = trim((string) ($filters['source'] ?? ''));
        $statsTable = DB::getTablePrefix().'seo_daily_stats';

        $dailyQuery = DB::table('seo_daily_stats')
            ->join('seo_pages', 'seo_pages.id', '=', 'seo_daily_stats.seo_page_id')
            ->whereBetween('seo_daily_stats.stat_date', [$from, $to])
            ->when($source !== '', fn ($q) => $q->where('seo_daily_stats.source', $source));

        $dailyRows = $this->applyPageFilters($dailyQuery, $filters)
            ->select('seo_daily_stats.stat_date')
            ->selectRaw("
                COALESCE(SUM({$statsTable}.views), 0) as views,
                COALESCE(SUM({$statsTable}.unique_visitors), 0) as unique_visitors,
                COALESCE(SUM({$statsTable}.line_clicks), 0) as line_clicks,
                COALESCE(SUM(CASE WHEN {$statsTable}.source = 'organic' THEN {$statsTable}.views ELSE 0 END), 0) as organic,
                COALESCE(SUM(CASE WHEN {$statsTable}.source = 'line' THEN {$statsTable}.views ELSE 0 END), 0) as line,
                COALESCE(SUM(CASE WHEN {$statsTable}.source = 'social' THEN {$statsTable}.views ELSE 0 END), 0) as social,
                COALESCE(SUM(CASE WHEN {$statsTable}.source = 'direct' THEN {$statsTable}.views ELSE 0 END), 0) as direct
            ")
            ->groupBy('seo_daily_stats.stat_date')
            ->orderBy('seo_daily_stats.stat_date')
            ->get()
            ->keyBy(fn (object $r) => substr((string) $r->stat_date, 0, 10));

        $period = CarbonPeriod::create($from, $to);
        $points = [];

        foreach ($period as $date) {
            $dateStr = $date->toDateString();
            $row = $dailyRows->get($dateStr);
            $points[] = [
                'date' => $dateStr,
                'label' => $date->format('d M'),
                'views' => (int) ($row->views ?? 0),
                'unique' => (int) ($row->unique_visitors ?? 0),
                'line_clicks' => (int) ($row->line_clicks ?? 0),
                'organic' => (int) ($row->organic ?? 0),
                'line' => (int) ($row->line ?? 0),
                'social' => (int) ($row->social ?? 0),
                'direct' => (int) ($row->direct ?? 0),
            ];
        }

        $trafficMax = $this->niceMax(collect($points)->flatMap(fn (array $p) => [$p['views'], $p['unique'], $p['line_clicks']])->max() ?? 0);
        $sourceMax = $this->niceMax(collect($points)->flatMap(fn (array $p) => [$p['organic'], $p['line'], $p['social'], $p['direct']])->max() ?? 0);

        return [
            'points' => $points,
            'traffic_max' => $trafficMax,
            'source_max' => $sourceMax,
            'traffic_paths' => [
                'views' => $this->buildSvgSeries($points, 'views', $trafficMax),
                'unique' => $this->buildSvgSeries($points, 'unique', $trafficMax),
                'line_clicks' => $this->buildSvgSeries($points, 'line_clicks', $trafficMax),
            ],
            'source_paths' => [
                'organic' => $this->buildSvgSeries($points, 'organic', $sourceMax),
                'line' => $this->buildSvgSeries($points, 'line', $sourceMax),
                'social' => $this->buildSvgSeries($points, 'social', $sourceMax),
                'direct' => $this->buildSvgSeries($points, 'direct', $sourceMax),
            ],
        ];
    }

    /**
     * ดึงข้อมูล DataTable แบบแบ่งหน้า
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateTable(string $from, string $to, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->baseQuery($from, $to, $filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * ดึงข้อมูลทั้งหมดตามตัวกรองสำหรับ Export CSV
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, object>
     */
    public function exportRows(string $from, string $to, array $filters): Collection
    {
        return $this->baseQuery($from, $to, $filters)->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function aggregatePeriod(string $from, string $to, array $filters, bool $includeDevices): ?object
    {
        $source = trim((string) ($filters['source'] ?? ''));
        $statsTable = DB::getTablePrefix().'seo_daily_stats';

        $deviceSelect = $includeDevices
            ? ", COALESCE(SUM(CASE WHEN {$statsTable}.device = 'mobile' THEN {$statsTable}.views ELSE 0 END), 0) as mobile_views"
              .", COALESCE(SUM(CASE WHEN {$statsTable}.device = 'desktop' THEN {$statsTable}.views ELSE 0 END), 0) as desktop_views"
            : '';

        $query = DB::table('seo_daily_stats')
            ->join('seo_pages', 'seo_pages.id', '=', 'seo_daily_stats.seo_page_id')
            ->whereBetween('seo_daily_stats.stat_date', [$from, $to])
            ->when($source !== '', fn ($q) => $q->where('seo_daily_stats.source', $source))
            ->selectRaw("
                COALESCE(SUM({$statsTable}.views), 0) as total_views,
                COALESCE(SUM({$statsTable}.unique_visitors), 0) as total_unique,
                COALESCE(SUM({$statsTable}.line_clicks), 0) as total_line_clicks{$deviceSelect}
            ");

        return $this->applyPageFilters($query, $filters)->first();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyPageFilters(Builder $query, array $filters): Builder
    {
        $pageType = trim((string) ($filters['page_type'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));

        return $query
            ->when($pageType === 'rooms_detail', function ($q): void {
                $q->where('seo_pages.page_type', 'rooms')
                    ->where('seo_pages.path', '!=', '/rooms');
            })
            ->when($pageType !== '' && $pageType !== 'rooms_detail', fn ($q) => $q->where('seo_pages.page_type', $pageType))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('seo_pages.path', 'like', '%'.$search.'%')
                        ->orWhere('seo_pages.page_label', 'like', '%'.$search.'%')
                        ->orWhere('seo_pages.meta_title', 'like', '%'.$search.'%');
                });
            });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseQuery(string $from, string $to, array $filters): Builder
    {
        $source = trim((string) ($filters['source'] ?? ''));

        $requestedSort = (string) ($filters['sort'] ?? 'total_views');
        $sort = in_array($requestedSort, self::SORTABLE_COLUMNS, true)
            ? $requestedSort
            : 'total_views';
        $direction = strtolower((string) ($filters['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $statsTable = DB::getTablePrefix().'seo_daily_stats';

        $query = DB::table('seo_pages')
            ->leftJoin('seo_daily_stats', function ($join) use ($from, $to, $source): void {
                $join->on('seo_daily_stats.seo_page_id', '=', 'seo_pages.id')
                    ->whereBetween('seo_daily_stats.stat_date', [$from, $to])
                    ->when($source !== '', fn ($q) => $q->where('seo_daily_stats.source', $source));
            })
            ->select([
                'seo_pages.id',
                'seo_pages.path',
                'seo_pages.page_type',
                'seo_pages.page_label',
                'seo_pages.meta_title',
                'seo_pages.meta_description',
                'seo_pages.og_image',
                'seo_pages.is_indexable',
                'seo_pages.updated_at',
            ])
            ->selectRaw("
                COALESCE(SUM({$statsTable}.views), 0) as total_views,
                COALESCE(SUM({$statsTable}.unique_visitors), 0) as total_unique,
                COALESCE(SUM({$statsTable}.line_clicks), 0) as total_line_clicks,
                COALESCE(SUM(CASE WHEN {$statsTable}.device = 'mobile' THEN {$statsTable}.views ELSE 0 END), 0) as mobile_views,
                COALESCE(SUM(CASE WHEN {$statsTable}.device = 'desktop' THEN {$statsTable}.views ELSE 0 END), 0) as desktop_views,
                COALESCE(SUM(CASE WHEN {$statsTable}.source = 'organic' THEN {$statsTable}.views ELSE 0 END), 0) as organic_views,
                COALESCE(SUM(CASE WHEN {$statsTable}.source = 'line' THEN {$statsTable}.views ELSE 0 END), 0) as line_views,
                COALESCE(SUM(CASE WHEN {$statsTable}.source = 'direct' THEN {$statsTable}.views ELSE 0 END), 0) as direct_views,
                COALESCE(SUM(CASE WHEN {$statsTable}.source = 'social' THEN {$statsTable}.views ELSE 0 END), 0) as social_views,
                COALESCE(SUM(CASE WHEN {$statsTable}.source = 'referral' THEN {$statsTable}.views ELSE 0 END), 0) as referral_views
            ");

        return $this->applyPageFilters($query, $filters)
            ->groupBy([
                'seo_pages.id',
                'seo_pages.path',
                'seo_pages.page_type',
                'seo_pages.page_label',
                'seo_pages.meta_title',
                'seo_pages.meta_description',
                'seo_pages.og_image',
                'seo_pages.is_indexable',
                'seo_pages.updated_at',
            ])
            ->orderBy(
                match ($sort) {
                    'path' => 'seo_pages.path',
                    'updated_at' => 'seo_pages.updated_at',
                    default => $sort,
                },
                $direction
            );
    }

    private function calcDelta(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function niceMax(int $rawMax): int
    {
        if ($rawMax <= 10) {
            return 10;
        }

        return (int) (ceil($rawMax / 10) * 10);
    }

    /**
     * แปลงชุดข้อมูลตัวเลขเป็นพิกัดจุดและ Smooth SVG Cubic Bezier Path
     *
     * @param  array<int, array<string, mixed>>  $points
     * @return array{path: string, dots: array<int, array{x: float, y: float, value: int}>}
     */
    private function buildSvgSeries(array $points, string $key, int $maxVal): array
    {
        $left = 44.0;
        $right = 624.0;
        $top = 16.0;
        $bottom = 186.0;
        $width = $right - $left;
        $height = $bottom - $top;
        $count = count($points);

        if ($count === 0) {
            return ['path' => '', 'dots' => []];
        }

        $dots = [];
        foreach ($points as $idx => $point) {
            $x = $count === 1 ? $left + ($width / 2) : $left + ($idx * ($width / ($count - 1)));
            $val = (int) ($point[$key] ?? 0);
            $ratio = $maxVal > 0 ? min(1, max(0, $val / $maxVal)) : 0;
            $y = $bottom - ($ratio * $height);

            $dots[] = [
                'x' => round($x, 1),
                'y' => round($y, 1),
                'value' => $val,
            ];
        }

        if ($count === 1) {
            $d = sprintf('M %.1f %.1f L %.1f %.1f', $left, $dots[0]['y'], $right, $dots[0]['y']);

            return ['path' => $d, 'dots' => $dots];
        }

        $d = sprintf('M %.1f %.1f', $dots[0]['x'], $dots[0]['y']);
        for ($i = 0; $i < $count - 1; $i++) {
            $p0 = $dots[$i];
            $p1 = $dots[$i + 1];
            $cx = round(($p0['x'] + $p1['x']) / 2, 1);
            $d .= sprintf(' C %.1f %.1f, %.1f %.1f, %.1f %.1f', $cx, $p0['y'], $cx, $p1['y'], $p1['x'], $p1['y']);
        }

        return ['path' => $d, 'dots' => $dots];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{range: string, from: string, to: string}
     */
    private function resolveCustomRange(array $filters, Carbon $today): array
    {
        $fromRaw = (string) ($filters['from'] ?? '');
        $toRaw = (string) ($filters['to'] ?? '');

        try {
            $from = $fromRaw !== '' ? Carbon::parse($fromRaw)->toDateString() : $today->copy()->subDays(6)->toDateString();
            $to = $toRaw !== '' ? Carbon::parse($toRaw)->toDateString() : $today->toDateString();
        } catch (\Throwable) {
            return ['range' => '7d', 'from' => $today->copy()->subDays(6)->toDateString(), 'to' => $today->toDateString()];
        }

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return ['range' => 'custom', 'from' => $from, 'to' => $to];
    }
}
