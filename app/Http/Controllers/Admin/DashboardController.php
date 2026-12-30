<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Booking\BookingReportService;
use App\Services\Seo\SeoReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly BookingReportService $bookingReport,
        private readonly SeoReport $seoReport,
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeAdmin('viewAny', Booking::class);

        $filters = $request->only(['range', 'from', 'to']);
        $dashboard = $this->bookingReport->getDashboardMetrics($filters, $this->seoReport);

        return view('admin.dashboard', [
            'dashboard' => $dashboard,
            'filters' => array_merge($filters, $dashboard['period']),
        ]);
    }
}
