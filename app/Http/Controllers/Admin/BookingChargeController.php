<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBookingChargeRequest;
use App\Models\Booking;
use App\Models\BookingCharge;
use App\Services\Booking\BookingService;
use App\Services\Booking\PrivateSlipStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookingChargeController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly PrivateSlipStorageService $storage,
    ) {}

    public function store(StoreBookingChargeRequest $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('update', $booking);

        $charge = $this->bookingService->addCharge(
            $booking,
            $request->validated(),
            $request->file('evidence'),
            auth('admin')->id()
        );

        return $this->respondAction(
            $request,
            "บันทึกรายการ \"{$charge->title_snapshot}\" (+฿".number_format((float) $charge->total_price, 2).') และอัปเดตใบแจ้งยอดแล้ว',
            ['charge_id' => $charge->id],
            'admin.bookings.index',
            ['open_booking' => $booking->id],
        );
    }

    public function destroy(Request $request, Booking $booking, BookingCharge $bookingCharge): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('update', $booking);

        $title = $bookingCharge->title_snapshot;
        $this->bookingService->removeCharge($booking, $bookingCharge, auth('admin')->id());

        return $this->respondAction(
            $request,
            "ลบรายการ \"{$title}\" และอัปเดตใบแจ้งยอดแล้ว",
            [],
            'admin.bookings.index',
            ['open_booking' => $booking->id],
        );
    }

    public function evidencePreview(BookingCharge $bookingCharge): BinaryFileResponse
    {
        $booking = $bookingCharge->booking()->select(['id'])->firstOrFail();
        $this->authorizeAdmin('view', $booking);

        return $this->storage->fileResponse($bookingCharge->evidence_path);
    }
}
