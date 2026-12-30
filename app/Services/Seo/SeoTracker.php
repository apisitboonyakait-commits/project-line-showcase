<?php

namespace App\Services\Seo;

use App\Models\SeoDailyStat;
use App\Models\SeoPage;
use App\Support\SchemaCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SeoTracker
{
    private const BOT_KEYWORDS = [
        'bot',
        'crawl',
        'spider',
        'slurp',
        'lighthouse',
        'headless',
        'curl/',
        'wget/',
        'postman',
        'python-requests',
        'go-http-client',
    ];

    /**
     * ตรวจว่า Request นี้ควรถูกนับเป็น Traffic สาธารณะหรือไม่
     */
    public function shouldTrack(Request $request, int $statusCode): bool
    {
        if (! $request->isMethod('GET') || $statusCode !== 200 || $request->expectsJson() || $request->boolean('visual_edit')) {
            return false;
        }

        $path = $this->normalizePath($request);

        if ($this->isExcludedPath($path) || $this->isBot((string) $request->userAgent())) {
            return false;
        }

        return SchemaCheck::hasTable('seo_pages') && SchemaCheck::hasTable('seo_daily_stats');
    }

    public function recordVisit(Request $request): void
    {
        $path = $this->normalizePath($request);
        $isUnique = $this->markSessionVisited($request, $path, now()->toDateString());
        $increments = ['views' => 1];
        if ($isUnique) {
            $increments['unique_visitors'] = 1;
        }

        $this->incrementStat($path, $request, $increments);
    }

    public function recordLineClick(string $rawPath, Request $request): void
    {
        $path = $this->normalizeRawPath(parse_url($rawPath, PHP_URL_PATH) ?: '/');

        if ($this->isExcludedPath($path) || $this->isBot((string) $request->userAgent())) {
            return;
        }

        if (! SchemaCheck::hasTable('seo_pages') || ! SchemaCheck::hasTable('seo_daily_stats')) {
            return;
        }

        $this->incrementStat($path, $request, ['line_clicks' => 1]);
    }

    public function normalizePath(Request $request): string
    {
        return $this->normalizeRawPath($request->path());
    }

    private function normalizeRawPath(string $raw): string
    {
        return $raw === '/' ? '/' : '/'.ltrim($raw, '/');
    }

    /**
     * @param  array<string, int>  $increments
     */
    private function incrementStat(string $path, Request $request, array $increments): void
    {
        $pageType = $this->detectPageType($path);
        $pageLabel = $this->detectPageLabel($path, $pageType);
        $source = $this->detectSource($request);
        $device = $this->detectDevice($request);
        $today = now()->toDateString();

        DB::transaction(function () use ($path, $pageType, $pageLabel, $today, $source, $device, $increments): void {
            $page = SeoPage::query()->firstOrCreate(
                ['path' => $path],
                [
                    'page_type' => $pageType,
                    'page_label' => $pageLabel,
                    'is_indexable' => true,
                ]
            );

            $stat = SeoDailyStat::query()->firstOrCreate(
                [
                    'seo_page_id' => $page->id,
                    'stat_date' => $today,
                    'source' => $source,
                    'device' => $device,
                ],
                [
                    'views' => 0,
                    'unique_visitors' => 0,
                    'line_clicks' => 0,
                ]
            );

            $stat->incrementEach($increments);
        });
    }

    private function isExcludedPath(string $path): bool
    {
        $prefixes = ['/admin', '/dashboard', '/login', '/logout', '/password', '/lang', '/up', '/_boost', '/storage'];

        foreach ($prefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return $path === '/sitemap.xml' || str_contains($path, '.');
    }

    private function isBot(string $userAgent): bool
    {
        $ua = strtolower($userAgent);

        if ($ua === '') {
            return false;
        }

        foreach (self::BOT_KEYWORDS as $keyword) {
            if (str_contains($ua, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function detectPageType(string $path): string
    {
        return match (true) {
            $path === '/' => 'landing',
            str_starts_with($path, '/rooms') => 'rooms',
            str_starts_with($path, '/articles') => 'articles',
            str_starts_with($path, '/gallery') => 'gallery',
            str_starts_with($path, '/contact') => 'contact',
            default => 'other',
        };
    }

    private function detectPageLabel(string $path, string $pageType): string
    {
        return match ($path) {
            '/' => 'หน้าแรก (Landing Page)',
            '/rooms' => 'รายการห้องพักทั้งหมด',
            '/articles' => 'บทความและเรื่องราว',
            '/gallery' => 'แกลเลอรีบรรยากาศ',
            '/contact' => 'ติดต่อเรา & เกี่ยวกับโรงแรม',
            default => match ($pageType) {
                'rooms' => 'รายละเอียดห้องพัก: '.basename($path),
                'articles' => 'อ่านบทความ: '.basename($path),
                default => $path,
            },
        };
    }

    private function detectSource(Request $request): string
    {
        $utm = strtolower(trim((string) $request->query('utm_source', '')));
        if ($utm !== '') {
            return match (true) {
                str_contains($utm, 'line') => 'line',
                in_array($utm, ['google', 'bing', 'yahoo', 'organic'], true) => 'organic',
                in_array($utm, ['facebook', 'instagram', 'tiktok', 'twitter', 'x', 'social'], true) => 'social',
                default => 'referral',
            };
        }

        $referer = (string) $request->headers->get('referer', '');
        $host = strtolower((string) parse_url($referer, PHP_URL_HOST));

        if ($host === '' || $host === strtolower($request->getHost())) {
            return 'direct';
        }

        return match (true) {
            str_contains($host, 'google.') || str_contains($host, 'bing.') || str_contains($host, 'yahoo.') => 'organic',
            str_contains($host, 'line.me') || str_contains($host, 'liff') => 'line',
            str_contains($host, 'facebook.') || str_contains($host, 'fb.') || str_contains($host, 'instagram.') || str_contains($host, 'tiktok.') || str_contains($host, 't.co') => 'social',
            default => 'referral',
        };
    }

    private function detectDevice(Request $request): string
    {
        $ua = strtolower((string) $request->userAgent());

        return match (true) {
            str_contains($ua, 'ipad') || str_contains($ua, 'tablet') => 'tablet',
            str_contains($ua, 'mobile') || str_contains($ua, 'iphone') || str_contains($ua, 'android') => 'mobile',
            default => 'desktop',
        };
    }

    private function markSessionVisited(Request $request, string $path, string $today): bool
    {
        if (! $request->hasSession()) {
            return true;
        }

        $sessionKey = 'seo_visited.'.$today;
        $visited = $request->session()->get($sessionKey, []);

        if (in_array($path, $visited, true)) {
            return false;
        }

        $visited[] = $path;
        $request->session()->put($sessionKey, $visited);

        return true;
    }
}
