<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApprovePaymentRequest;
use App\Http\Requests\Admin\StoreSlipRequest;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Services\Admin\ImageUploadService;
use App\Services\Booking\BookingPaymentService;
use App\Services\Booking\PrivateSlipStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookingPaymentController extends Controller
{
    public function __construct(
        private readonly BookingPaymentService $paymentService,
        private readonly PrivateSlipStorageService $storage,
    ) {}

    public function storeSlip(StoreSlipRequest $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('create', [BookingPayment::class, $booking]);

        $payment = $this->paymentService->submitSlip(
            $booking,
            $request->file('slip'),
            $request->validated(),
            auth('admin')->id()
        );

        $isWarning = $payment->status === BookingPayment::STATUS_FAILED_PRECHECK;
        $message = $isWarning
            ? 'สลิปไม่ผ่านการคัดกรองเบื้องต้น: '.($payment->reject_reason ?: 'ไม่ใช่ภาพสลิปโอนเงิน')
            : 'อัปโหลดสลิปเรียบร้อยแล้ว ('.$payment->statusLabel().')';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'warning' => $isWarning,
                'payment_id' => $payment->id,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('admin.bookings.index', ['open_booking' => $booking->id])
            ->with($isWarning ? 'warning' : 'status', $message);
    }

    public function storeManual(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('create', [BookingPayment::class, $booking]);

        $validated = $request->validate([
            'payment_type' => ['required', 'string', Rule::in([
                BookingPayment::TYPE_DEPOSIT,
                BookingPayment::TYPE_BALANCE,
                BookingPayment::TYPE_FULL,
                BookingPayment::TYPE_REFUND,
            ])],
            'method' => ['required', 'string', 'in:transfer,cash,card'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'trans_ref' => ['nullable', 'string', 'max:120'],
            'sender_name' => ['nullable', 'string', 'max:150'],
            'sender_bank' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:255'],
            'receipt' => ['nullable', ...ImageUploadService::validationRules()],
        ]);

        $payment = $this->paymentService->recordManualPayment(
            $booking,
            $validated,
            (int) auth('admin')->id(),
            $request->file('receipt')
        );
        $label = $payment->payment_type === BookingPayment::TYPE_REFUND ? 'บันทึกการคืนเงิน' : 'บันทึกรับชำระเงิน';
        $message = "{$label} ฿".number_format((float) $payment->amount, 2).' เรียบร้อยแล้ว';

        return $this->respondAction(
            $request,
            $message,
            ['payment_id' => $payment->id],
            'admin.bookings.index',
            ['open_booking' => $booking->id],
        );
    }

    public function approve(ApprovePaymentRequest $request, BookingPayment $bookingPayment): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('approve', $bookingPayment);

        $approved = $this->paymentService->approvePayment(
            $bookingPayment,
            $request->validated(),
            (int) auth('admin')->id()
        );

        return $this->respondAction(
            $request,
            'อนุมัติสลิปยอด ฿'.number_format((float) $approved->amount, 2).' เรียบร้อยแล้ว',
            [],
            'admin.bookings.index',
            ['open_booking' => $bookingPayment->booking_id],
        );
    }

    public function reject(Request $request, BookingPayment $bookingPayment): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('reject', $bookingPayment);

        $validated = $request->validate([
            'reject_reason' => ['required', 'string', 'max:255'],
        ]);

        $this->paymentService->rejectPayment(
            $bookingPayment,
            $validated['reject_reason'],
            (int) auth('admin')->id()
        );

        return $this->respondAction(
            $request,
            'ปฏิเสธสลิปเรียบร้อยแล้ว',
            [],
            'admin.bookings.index',
            ['open_booking' => $bookingPayment->booking_id],
        );
    }

    public function slipPreview(BookingPayment $bookingPayment): BinaryFileResponse
    {
        $this->authorizeAdmin('viewSlip', $bookingPayment);

        return $this->storage->fileResponse($bookingPayment->slip_path);
    }
}
