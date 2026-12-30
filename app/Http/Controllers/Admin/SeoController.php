<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Seo\SeoReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SeoController extends Controller
{
    private const FILTER_KEYS = ['range', 'from', 'to', 'page_type', 'source', 'search', 'sort', 'dir'];

    public function __construct(private readonly SeoReport $report) {}

    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->only(self::FILTER_KEYS);
        $dateRange = $this->report->resolveRange($filters);

        $viewData = [
            'pages' => $this->report->paginateTable($dateRange['from'], $dateRange['to'], $filters),
            'summary' => $this->report->summary($dateRange['from'], $dateRange['to'], $filters),
            'topPages' => $this->report->topPages($dateRange['from'], $dateRange['to'], $filters),
            'chart' => $this->report->dailyChart($dateRange['from'], $dateRange['to'], $filters),
            'filters' => array_merge($filters, $dateRange),
            'sourceLabels' => SeoReport::SOURCE_LABELS,
            'typeLabels' => SeoReport::TYPE_LABELS,
        ];

        if ($request->ajax() || $request->expectsJson()) {
            $html = Blade::render(
                '<x-admin.seo-report :summary="$summary" :topPages="$topPages" :chart="$chart" :pages="$pages" :filters="$filters" :sourceLabels="$sourceLabels" :typeLabels="$typeLabels" />',
                $viewData
            );

            return response()->json([
                'html' => $html,
                'exportUrl' => route('admin.seo.export', $request->query()),
                'from' => $dateRange['from'],
                'to' => $dateRange['to'],
            ]);
        }

        return view('admin.seo.index', $viewData);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->only(self::FILTER_KEYS);
        $dateRange = $this->report->resolveRange($filters);
        $rows = $this->report->exportRows($dateRange['from'], $dateRange['to'], $filters);
        $filename = "seo-traffic-{$dateRange['from']}-to-{$dateRange['to']}.csv";

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Path',
                'Page Name',
                'Type',
                'Total Views',
                'Unique Visitors',
                'LINE Clicks',
                'CTR (%)',
                'Mobile Views',
                'Desktop Views',
                'Organic',
                'LINE OA',
                'Direct',
                'Social',
                'Referral',
                'Meta Title',
                'Meta Description',
                'Indexable',
            ]);

            foreach ($rows as $row) {
                $views = (int) $row->total_views;
                $clicks = (int) $row->total_line_clicks;
                $ctr = $views > 0 ? round(($clicks / $views) * 100, 1) : 0.0;

                fputcsv($out, [
                    $this->csvSafe((string) $row->path),
                    $this->csvSafe((string) $row->page_label),
                    $this->csvSafe((string) $row->page_type),
                    $views,
                    (int) $row->total_unique,
                    $clicks,
                    $ctr,
                    (int) $row->mobile_views,
                    (int) $row->desktop_views,
                    (int) $row->organic_views,
                    (int) $row->line_views,
                    (int) $row->direct_views,
                    (int) $row->social_views,
                    (int) $row->referral_views,
                    $this->csvSafe((string) ($row->meta_title ?? '')),
                    $this->csvSafe((string) ($row->meta_description ?? '')),
                    $row->is_indexable ? 'Index' : 'Noindex',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Prefix cells starting with spreadsheet formula triggers to prevent CSV formula injection
    private function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
