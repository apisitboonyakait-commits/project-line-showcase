<?php

namespace App\Http\Middleware;

use App\Services\Seo\SeoTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackSeoTraffic
{
    public function __construct(private readonly SeoTracker $tracker) {}

    /**
     * บันทึกยอดเข้าชมหน้าสาธารณะหลังจากตอบกลับสำเร็จโดยไม่กระทบ Response หลัก
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->tracker->shouldTrack($request, $response->getStatusCode())) {
            $this->tracker->recordVisit($request);
        }

        return $response;
    }
}
