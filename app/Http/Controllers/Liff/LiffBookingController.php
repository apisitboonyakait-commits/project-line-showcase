<?php

namespace App\Http\Controllers\Liff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Liff\StoreLiffBookingRequest;
use App\Http\Requests\Liff\SubmitLiffSlipRequest;
use App\Models\Addon;
use App\Models\BankAccount;
use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\BookingPayment;
use App\Models\LineUser;
use App\Models\Room;
use App\Models\Setting;
use App\Services\Booking\BookingAvailabilityService;
use App\Services\Booking\BookingPaymentService;
use App\Services\Booking\BookingService;
use App\Services\Booking\PrivateSlipStorageService;
use App\Services\Line\LineClientService;
use App\Support\AssetUrl;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LiffBookingController extends Controller
{
    public const MAX_UNPAID_PENDING_HOLDS = 2;

    private const FALLBACK_ROOM_IMAGE = 'images/rooms/serenity-ocean-suite/SOS1.jpg';

    private const BOOKING_RELATIONS = [
        'room:id,name,slug,image_url',
        'roomUnit:id,room_number,floor',
        'payments:id,booking_id,status,amount,reject_reason',
        'charges:id,booking_id,category,title_snapshot,unit_price,quantity,nights_multiplier,total_price,note,evidence_path',
    ];

    public function __construct(
        private readonly BookingAvailabilityService $availability,
        private readonly BookingService $bookingService,
        private readonly BookingPaymentService $paymentService,
        private readonly LineClientService $lineClient,
        private readonly PrivateSlipStorageService $storage,
    ) {}

    /**
     * หน้าเว็บ LINE LIFF สำหรับลูกค้าจองห้องพัก & เช็กการจอง / แนบสลิป
     */
    public function index(Request $request): View
    {
        $tabParam = strtolower(trim((string) $request->query('tab', '')));
        $initialTab = in_array($tabParam, ['bookings', 'my-bookings', 'slips'], true) ? 'bookings' : 'book';

        $contactPhone = Setting::contactPhone();

        $liffConfig = [
            'liffId' => trim((string) config('services.line.liff_id', '')),
            'initialTab' => $initialTab,
            'initialRoomSlug' => trim((string) $request->query('room', '')),
            'holdMinutes' => BookingService::DEFAULT_HOLD_MINUTES,
            'contactPhone' => $contactPhone,
            'today' => now()->toDateString(),
            'tomorrow' => now()->addDay()->toDateString(),
            'routes' => [
                'availability' => route('liff.api.availability'),
                'session' => route('liff.api.session'),
                'storeBooking' => route('liff.api.bookings.store'),
                'slipTemplate' => route('liff.api.bookings.slip', ['booking' => '__ID__']),
                'cancelTemplate' => route('liff.api.bookings.cancel', ['booking' => '__ID__']),
                'chargeEvidenceTemplate' => route('liff.api.charges.evidence', ['bookingCharge' => '__ID__']),
            ],
        ];

        return view('liff.index', compact('liffConfig'));
    }

    /**
     * เช็กห้องพักว่างและบริการเสริมสำหรับหน้าจอง LINE LIFF
     */
    public function availability(Request $request): JsonResponse
    {
        $this->bookingService->releaseExpiredHoldsThrottled();

        $validated = $request->validate([
            'check_in_date' => ['nullable', 'date', 'after_or_equal:today'],
            'check_out_date' => ['nullable', 'date'],
            'guests_count' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $checkIn = Carbon::parse((string) ($validated['check_in_date'] ?? now()->toDateString()))->startOfDay();
        $checkOutRaw = $validated['check_out_date'] ?? null;
        $checkOut = $checkOutRaw
            ? Carbon::parse((string) $checkOutRaw)->startOfDay()
            : $checkIn->copy()->addDay();

        if ($checkOut->lte($checkIn)) {
            return response()->json([
                'message' => 'วันเช็กเอาต์ต้องหลังวันเช็กอินอย่างน้อย 1 คืน',
            ], 422);
        }

        $nights = (int) $checkIn->diffInDays($checkOut);
        if ($nights > 60) {
            return response()->json([
                'message' => 'กรุณาเลือกช่วงเข้าพักไม่เกิน 60 คืน',
            ], 422);
        }

        $guestsCount = (int) ($validated['guests_count'] ?? 2);
        $rooms = Room::query()
            ->select(['id', 'slug', 'name', 'subtitle', 'description', 'price_per_night', 'compare_at_price', 'max_guests', 'bed_type', 'size_sqm', 'image_url'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $statuses = $this->availability->roomStatusesForDates(
            $rooms,
            $checkIn->toDateString(),
            $checkOut->toDateString(),
        );

        $items = $rooms->map(function (Room $room) use ($statuses, $nights, $guestsCount): array {
            $status = $statuses[$room->id] ?? [
                'total_units' => 0,
                'active_units' => 0,
                'available_units' => 0,
                'state' => 'unconfigured',
            ];
            $pricePerNight = (float) $room->price_per_night;
            $fitsGuests = $guestsCount <= (int) $room->max_guests;

            return [
                'id' => $room->id,
                'slug' => $room->slug,
                'name' => $room->name,
                'subtitle' => $room->subtitle,
                'description' => $room->description,
                'price_per_night' => $pricePerNight,
                'compare_at_price' => $room->compare_at_price !== null ? (float) $room->compare_at_price : null,
                'max_guests' => (int) $room->max_guests,
                'bed_type' => $room->bed_type,
                'size_sqm' => $room->size_sqm,
                'image_url' => AssetUrl::resolve($room->image_url, self::FALLBACK_ROOM_IMAGE),
                'availability' => $status,
                'fits_guests' => $fitsGuests,
                'bookable' => $status['state'] === 'available' && $fitsGuests,
                'nights' => $nights,
                'estimated_total' => round($pricePerNight * $nights, 2),
            ];
        })->values();

        $addons = Addon::query()
            ->forLiff()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'icon', 'description', 'price', 'charge_type', 'max_quantity'])
            ->map(fn (Addon $addon): array => [
                'id' => $addon->id,
                'name' => $addon->name,
                'icon' => $addon->icon ?: 'tag',
                'description' => $addon->description,
                'price' => (float) $addon->price,
                'charge_type' => $addon->charge_type,
                'charge_type_label' => $addon->chargeTypeLabel(),
                'max_quantity' => (int) $addon->max_quantity,
            ])
            ->values();

        return response()->json([
            'check_in_date' => $checkIn->toDateString(),
            'check_out_date' => $checkOut->toDateString(),
            'nights' => $nights,
            'guests_count' => $guestsCount,
            'rooms' => $items,
            'addons' => $addons,
        ]);
    }

    /**
     * ยืนยัน LINE ID Token -> ซิงก์โปรไฟล์, บัญชีรับโอน, และรายการจองของลูกค้าคนนี้เท่านั้น
     */
    public function session(Request $request): JsonResponse
    {
        $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
        ]);

        $this->bookingService->releaseExpiredHoldsThrottled();

        $lineUser = $this->resolveLineUser((string) $request->input('id_token'));
        if (! $lineUser) {
            return $this->unauthorizedTokenResponse();
        }

        return response()->json($this->buildSessionPayload($lineUser));
    }

    /**
     * สร้างใบจองออนไลน์จาก LINE LIFF (Hold 30 นาที + จัดเลขห้องว่างอัตโนมัติ + คำนวณ Add-ons จาก DB)
     */
    public function store(StoreLiffBookingRequest $request): JsonResponse
    {
        $this->bookingService->releaseExpiredHoldsThrottled(15);

        $lineUser = $this->resolveLineUser((string) $request->input('id_token'));
        if (! $lineUser) {
            return $this->unauthorizedTokenResponse();
        }

        $booking = $this->bookingService->create([
            'room_id' => $request->integer('room_id'),
            'line_user_id' => $lineUser->id,
            'max_unpaid_holds' => self::MAX_UNPAID_PENDING_HOLDS,
            'customer_name' => trim((string) $request->input('customer_name')),
            'customer_phone' => trim((string) $request->input('customer_phone')),
            'source' => 'line',
            'check_in_date' => $request->input('check_in_date'),
            'check_out_date' => $request->input('check_out_date'),
            'guests_count' => $request->integer('guests_count'),
            'note' => null,
            'addons' => $request->input('addons', []),
        ], adminId: null);

        $booking->loadMissing([
            'payments:id,booking_id,status,amount,reject_reason',
            'charges:id,booking_id,category,title_snapshot,unit_price,quantity,nights_multiplier,total_price,note,evidence_path',
        ]);

        return response()->json([
            'message' => 'จองห้องพักสำเร็จ ระบบสำรองสิทธิ์ห้องให้ '.BookingService::DEFAULT_HOLD_MINUTES.' นาที',
            'booking' => $this->formatBooking($booking),
            'profile' => $this->formatProfile($booking->lineUser ?? $lineUser),
        ], 201);
    }

    /**
     * ลูกค้าแนบสลิปโอนเงินเข้าใบจองของตัวเอง
     */
    public function submitSlip(SubmitLiffSlipRequest $request, Booking $booking): JsonResponse
    {
        $this->bookingService->releaseExpiredHoldsThrottled(15);

        $lineUser = $this->resolveLineUser((string) $request->input('id_token'));
        if (! $lineUser) {
            return $this->unauthorizedTokenResponse();
        }

        if ((int) $booking->line_user_id !== (int) $lineUser->id) {
            return response()->json([
                'message' => 'คุณไม่มีสิทธิ์เข้าถึงใบจองรายการนี้',
            ], 403);
        }

        $payment = $this->paymentService->submitSlip(
            $booking,
            $request->file('slip'),
            ['note' => $request->input('note')],
            adminId: null,
        );

        $freshBooking = $booking->fresh(self::BOOKING_RELATIONS);

        $statusMessage = match (true) {
            $payment->status === BookingPayment::STATUS_FAILED_PRECHECK => 'ระบบตรวจเบื้องต้นพบว่าภาพอาจไม่ใช่สลิปโอนเงิน: '.($payment->reject_reason ?: 'กรุณาตรวจสอบและแนบใหม่อีกครั้ง'),
            $payment->python_status === 'suspect' => 'ได้รับสลิปแล้ว อยู่ระหว่างเจ้าหน้าที่ตรวจสอบข้อมูลการโอน',
            default => 'อัปโหลดสลิปเรียบร้อย เจ้าหน้าที่กำลังตรวจสอบและจะแจ้งผลทาง LINE',
        };

        return response()->json([
            'message' => $statusMessage,
            'booking' => $this->formatBooking($freshBooking),
        ], 201);
    }

    /**
     * ลูกค้ากดยกเลิกใบจองของตัวเอง (ได้เฉพาะใบจองที่ยังรอยืนยัน และยังไม่มียอดชำระ/สลิปรอตรวจ)
     */
    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $lineUser = $this->resolveLineUser((string) $request->input('id_token'));
        if (! $lineUser) {
            return $this->unauthorizedTokenResponse();
        }

        if ((int) $booking->line_user_id !== (int) $lineUser->id) {
            return response()->json([
                'message' => 'คุณไม่มีสิทธิ์ยกเลิกใบจองรายการนี้',
            ], 403);
        }

        $updated = $this->bookingService->cancelByLiffOwner(
            $booking,
            (int) $lineUser->id,
            $request->input('reason') ? (string) $request->input('reason') : null,
        );
        $updated->loadMissing(self::BOOKING_RELATIONS);

        return response()->json([
            'message' => 'ยกเลิกการจองและคืนห้องว่างเรียบร้อยแล้ว',
            'booking' => $this->formatBooking($updated),
        ]);
    }

    /**
     * ดูรูปหลักฐานค่าเสียหายของลูกค้าคนนี้เท่านั้น (รับ id_token ทาง POST body กัน IDOR และ Log leakage)
     */
    public function chargeEvidence(Request $request, BookingCharge $bookingCharge): BinaryFileResponse|JsonResponse
    {
        $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
        ]);

        $lineUser = $this->resolveLineUser((string) $request->input('id_token'));
        if (! $lineUser) {
            return $this->unauthorizedTokenResponse();
        }

        $booking = $bookingCharge->booking()->select(['id', 'line_user_id'])->first();
        if (! $booking || (int) $booking->line_user_id !== (int) $lineUser->id) {
            return response()->json([
                'message' => 'คุณไม่มีสิทธิ์เข้าถึงหลักฐานรายการนี้',
            ], 403);
        }

        return $this->storage->fileResponse($bookingCharge->evidence_path);
    }

    private function resolveLineUser(string $idToken): ?LineUser
    {
        $cacheKey = 'liff_id_token:'.hash('sha256', $idToken);
        $verified = Cache::get($cacheKey);

        if (! is_array($verified) || empty($verified['sub'])) {
            $verified = $this->lineClient->verifyLiffIdToken($idToken);
            if (! is_array($verified) || empty($verified['sub'])) {
                return null;
            }

            $ttl = isset($verified['exp']) ? min(60, max(0, (int) $verified['exp'] - time())) : 60;
            if ($ttl > 0) {
                Cache::put($cacheKey, $verified, now()->addSeconds($ttl));
            }
        }

        return LineUser::upsertFromProfile(
            (string) $verified['sub'],
            filled($verified['name'] ?? null) ? (string) $verified['name'] : null,
            filled($verified['picture'] ?? null) ? trim((string) $verified['picture']) : null,
            true,
        );
    }

    private function unauthorizedTokenResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'ไม่สามารถยืนยันตัวตนผ่าน LINE ได้ กรุณาปิดแล้วเปิดหน้านี้ใหม่อีกครั้ง',
        ], 401);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSessionPayload(LineUser $lineUser): array
    {
        $bankAccounts = BankAccount::query()
            ->select(['id', 'bank_name', 'bank_code', 'logo_path', 'account_name_th', 'account_name_en', 'account_number', 'is_promptpay'])
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (BankAccount $acc): array => [
                'id' => $acc->id,
                'bank_name' => $acc->bank_name,
                'bank_code' => $acc->bank_code,
                'logo_url' => $acc->resolveLogoUrl(),
                'account_name_th' => $acc->account_name_th,
                'account_name_en' => $acc->account_name_en,
                'account_number' => $acc->account_number,
                'is_promptpay' => (bool) $acc->is_promptpay,
            ])
            ->values();

        $bookings = $lineUser->bookings()
            ->select([
                'id', 'booking_code', 'room_id', 'room_unit_id', 'room_name_snapshot',
                'check_in_date', 'check_out_date', 'nights', 'guests_count',
                'price_per_night_snapshot', 'subtotal', 'extras_amount', 'discount_amount',
                'total_amount', 'paid_amount', 'booking_status', 'payment_status',
                'expires_at', 'cancel_reason',
            ])
            ->with(self::BOOKING_RELATIONS)
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (Booking $booking): array => $this->formatBooking($booking))
            ->values();

        return [
            'profile' => $this->formatProfile($lineUser),
            'bank_accounts' => $bankAccounts,
            'bookings' => $bookings,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProfile(LineUser $lineUser): array
    {
        return [
            'display_name' => $lineUser->display_name,
            'picture_url' => $lineUser->picture_url,
            'full_name' => $lineUser->full_name,
            'phone' => $lineUser->phone,
            'is_following' => (bool) $lineUser->is_following,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBooking(Booking $booking): array
    {
        $total = (float) $booking->total_amount;
        $paid = (float) $booking->paid_amount;
        $remaining = max(0.0, round($total - $paid, 2));

        $payments = $booking->relationLoaded('payments')
            ? $booking->payments
            : $booking->payments()->select(['id', 'booking_id', 'status', 'amount', 'reject_reason'])->get();

        $charges = $booking->relationLoaded('charges')
            ? $booking->charges
            : $booking->charges()->get(['id', 'booking_id', 'category', 'title_snapshot', 'unit_price', 'quantity', 'nights_multiplier', 'total_price', 'note', 'evidence_path']);

        $hasPendingSlip = $payments->contains(
            fn (BookingPayment $p): bool => $p->status === BookingPayment::STATUS_PENDING_REVIEW
        );

        $latestPayment = $payments->first();

        $canUploadSlip = in_array($booking->booking_status, Booking::ACTIVE_HOLD_STATUSES, true)
            && $remaining > 0
            && ! $hasPendingSlip;

        $canSelfCancel = $booking->booking_status === Booking::STATUS_PENDING
            && $paid <= 0
            && ! $hasPendingSlip;

        return [
            'id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'room_name' => $booking->room_name_snapshot,
            'room_image_url' => AssetUrl::resolve($booking->room?->image_url, self::FALLBACK_ROOM_IMAGE),
            'room_number' => $booking->roomUnit?->room_number,
            'check_in_date' => $booking->check_in_date->toDateString(),
            'check_out_date' => $booking->check_out_date->toDateString(),
            'check_in_label' => $booking->check_in_date->format('d/m/Y'),
            'check_out_label' => $booking->check_out_date->format('d/m/Y'),
            'nights' => (int) $booking->nights,
            'guests_count' => (int) $booking->guests_count,
            'price_per_night' => (float) $booking->price_per_night_snapshot,
            'subtotal' => (float) $booking->subtotal,
            'extras_amount' => (float) $booking->extras_amount,
            'discount_amount' => (float) $booking->discount_amount,
            'total_amount' => $total,
            'paid_amount' => $paid,
            'remaining_amount' => $remaining,
            'booking_status' => (int) $booking->booking_status,
            'booking_status_label' => $booking->bookingStatusLabel(),
            'payment_status' => (int) $booking->payment_status,
            'payment_status_label' => $booking->paymentStatusLabel(),
            'expires_at_iso' => $booking->expires_at?->toIso8601String(),
            'expires_at_label' => $booking->expires_at?->format('d/m/Y H:i'),
            'cancel_reason' => $booking->cancel_reason,
            'has_pending_slip' => $hasPendingSlip,
            'can_upload_slip' => $canUploadSlip,
            'can_self_cancel' => $canSelfCancel,
            'charges' => $charges->map(fn (BookingCharge $c): array => [
                'id' => $c->id,
                'category' => $c->category,
                'category_label' => $c->categoryLabel(),
                'title' => $c->title_snapshot,
                'unit_price' => (float) $c->unit_price,
                'quantity' => (int) $c->quantity,
                'nights_multiplier' => (int) $c->nights_multiplier,
                'total_price' => (float) $c->total_price,
                'note' => $c->note,
                'has_evidence' => filled($c->evidence_path),
                'evidence_url' => filled($c->evidence_path) ? route('liff.api.charges.evidence', $c) : null,
            ])->values(),
            'latest_payment' => $latestPayment ? [
                'status' => (int) $latestPayment->status,
                'status_label' => match ($latestPayment->status) {
                    BookingPayment::STATUS_PENDING_REVIEW => 'รอแอดมินตรวจสอบสลิป',
                    BookingPayment::STATUS_APPROVED => 'อนุมัติแล้ว',
                    BookingPayment::STATUS_REJECTED => 'ปฏิเสธสลิป',
                    default => 'ไม่ผ่านการตรวจสอบเบื้องต้น',
                },
                'amount' => (float) $latestPayment->amount,
                'reject_reason' => $latestPayment->reject_reason,
            ] : null,
        ];
    }
}
