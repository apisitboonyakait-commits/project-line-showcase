<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBookingRequest;
use App\Http\Requests\Admin\StoreRoomBlockRequest;
use App\Models\Addon;
use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\Setting;
use App\Services\Booking\BookingAvailabilityService;
use App\Services\Booking\BookingReportService;
use App\Services\Booking\BookingService;
use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly BookingAvailabilityService $availability,
        private readonly BookingReportService $reportService,
    ) {}

    /**
     * หน้าจัดการการจองห้องพัก (สลับมุมมอง ตารางรายการ | ปฏิทินรายเลขห้อง 001–004)
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorizeAdmin('viewAny', Booking::class);
        $this->bookingService->releaseExpiredHoldsThrottled();

        $viewMode = match ($request->query('view')) {
            'calendar' => 'calendar',
            'cards' => 'cards',
            default => 'table',
        };
        $search = trim((string) $request->query('search', ''));
        $bookingStatus = $request->query('booking_status');
        $paymentStatus = $request->query('payment_status');

        $startDate = $this->parseDateQuery($request->query('start_date'), now()->subDay()->startOfDay());
        $cardCheckIn = $this->parseDateQuery($request->query('card_check_in'), now())->toDateString();
        $cardCheckOut = $this->parseDateQuery($request->query('card_check_out'), now()->addDay())->toDateString();
        $cardRoomId = $request->filled('card_room_id') ? $request->integer('card_room_id') : null;

        $bookings = $viewMode === 'table'
            ? Booking::query()
                ->select([
                    'id', 'booking_code', 'room_id', 'room_unit_id', 'line_user_id',
                    'customer_name', 'customer_phone', 'source', 'room_name_snapshot',
                    'check_in_date', 'check_out_date', 'nights',
                    'total_amount', 'paid_amount', 'booking_status', 'payment_status',
                ])
                ->with([
                    'room:id,name,price_per_night',
                    'roomUnit:id,room_id,room_number,floor',
                    'lineUser:id,display_name,picture_url,is_following',
                    'payments:id,booking_id,amount,status,payment_type',
                ])
                ->when($request->filled('line_user_id'), fn ($q) => $q->where('line_user_id', $request->integer('line_user_id')))
                ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                    ->where('booking_code', 'like', '%'.$search.'%')
                    ->orWhere('customer_name', 'like', '%'.$search.'%')
                    ->orWhere('customer_phone', 'like', '%'.$search.'%')
                    ->orWhere('room_name_snapshot', 'like', '%'.$search.'%')
                    ->orWhereHas('roomUnit', fn ($u) => $u->where('room_number', 'like', '%'.$search.'%'))))
                ->when($bookingStatus !== null && $bookingStatus !== '', fn ($q) => $q->where('booking_status', (int) $bookingStatus))
                ->when($paymentStatus !== null && $paymentStatus !== '', fn ($q) => $q->where('payment_status', (int) $paymentStatus))
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString()
            : null;

        $kpis = $this->reportService->getBoardKpis();
        $calendar = $viewMode === 'calendar'
            ? $this->availability->buildCalendarGrid($startDate, 14)
            : null;
        $roomCards = $viewMode === 'cards'
            ? $this->availability->buildRoomCardsData($cardCheckIn, $cardCheckOut, $cardRoomId)
            : null;

        if ($request->ajax() || $request->expectsJson()) {
            $html = Blade::render(
                '<x-admin.booking-board :viewMode="$viewMode" :kpis="$kpis" :calendar="$calendar" :roomCards="$roomCards" :bookings="$bookings" :search="$search" :bookingStatus="$bookingStatus" :paymentStatus="$paymentStatus" />',
                compact('viewMode', 'kpis', 'calendar', 'roomCards', 'bookings', 'search', 'bookingStatus', 'paymentStatus')
            );

            return response()->json(['html' => $html, 'viewMode' => $viewMode]);
        }

        $rooms = Room::query()
            ->select(['id', 'name', 'price_per_night', 'max_guests'])
            ->with(['units' => fn ($q) => $q->select(['id', 'room_id', 'room_number', 'floor', 'status'])->orderBy('room_number')])
            ->orderBy('sort_order')
            ->get();

        $addons = Addon::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'icon', 'price', 'charge_type', 'max_quantity']);

        $openBookingId = $request->integer('open_booking') ?: null;
        $contactSettings = Setting::getByGroups(['contact'], 'th');
        $contactPhone = Setting::contactPhone('xxx-xxx-xxxx');
        $contactAddress = filled($contactSettings['contact_address'] ?? null)
            ? trim((string) $contactSettings['contact_address'])
            : 'xx/xxx ถ.xxx ต.xxx อ.xxx จ.xxx';

        return view('admin.bookings.index', compact(
            'viewMode',
            'search',
            'bookingStatus',
            'paymentStatus',
            'bookings',
            'kpis',
            'rooms',
            'addons',
            'calendar',
            'roomCards',
            'openBookingId',
            'contactPhone',
            'contactAddress',
        ));
    }

    private function parseDateQuery(mixed $value, Carbon $fallback): Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return $fallback;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (InvalidFormatException) {
            return $fallback;
        }
    }

    /**
     * คืนรายละเอียดใบจอง + รายการสลิป + เลขห้องว่างสำหรับย้ายห้อง (JSON สำหรับ Modal)
     */
    public function show(Booking $booking): JsonResponse
    {
        $this->authorizeAdmin('view', $booking);

        $booking->load([
            'room:id,name,price_per_night',
            'roomUnit:id,room_id,room_number,floor,status',
            'lineUser:id,display_name,picture_url,is_following',
            'payments' => fn ($q) => $q->select([
                'id', 'booking_id', 'payment_type', 'method', 'amount', 'status',
                'slip_path', 'trans_ref', 'sender_name', 'sender_bank',
                'receiver_name', 'receiver_account', 'transferred_at',
                'python_status', 'python_confidence', 'python_note',
                'reject_reason', 'note', 'verified_by', 'verified_at', 'created_at',
            ]),
            'payments.verifier:id,username',
            'charges' => fn ($q) => $q->select([
                'id', 'booking_id', 'addon_id', 'category', 'title_snapshot',
                'unit_price', 'quantity', 'nights_multiplier', 'total_price',
                'note', 'evidence_path', 'created_by', 'created_at',
            ]),
            'charges.creator:id,username',
        ]);

        $movableUnits = $this->availability->availableMovableUnits($booking);
        $isLocked = in_array($booking->booking_status, [Booking::STATUS_CANCELLED, Booking::STATUS_CHECKED_OUT], true);

        return response()->json([
            'booking' => [
                'id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'customer_name' => $booking->customer_name,
                'customer_phone' => $booking->customer_phone,
                'source' => $booking->source,
                'line_user_name' => $booking->lineUser?->display_name,
                'line_user_following' => $booking->lineUser?->is_following,
                'room_id' => $booking->room_id,
                'room_name' => $booking->room_name_snapshot,
                'room_unit_id' => $booking->room_unit_id,
                'room_number' => $booking->roomUnit?->room_number ?? '-',
                'check_in_date' => $booking->check_in_date->toDateString(),
                'check_out_date' => $booking->check_out_date->toDateString(),
                'nights' => $booking->nights,
                'guests_count' => $booking->guests_count,
                'price_per_night_snapshot' => (float) $booking->price_per_night_snapshot,
                'subtotal' => (float) $booking->subtotal,
                'extras_amount' => (float) $booking->extras_amount,
                'discount_amount' => (float) $booking->discount_amount,
                'total_amount' => (float) $booking->total_amount,
                'paid_amount' => (float) $booking->paid_amount,
                'pending_amount' => $booking->pendingAmount(),
                'remaining_amount' => round(max(0.0, (float) $booking->total_amount - (float) $booking->paid_amount), 2),
                'booking_status' => $booking->booking_status,
                'booking_status_label' => $booking->bookingStatusLabel(),
                'payment_status' => $booking->payment_status,
                'payment_status_label' => $booking->paymentStatusLabel(),
                'needs_refund' => $booking->needsRefund(),
                'is_locked' => $isLocked,
                'expires_at' => $booking->expires_at?->format('d/m/Y H:i'),
                'cancel_reason' => $booking->cancel_reason,
                'note' => $booking->note,
                'created_at' => $booking->created_at?->format('d/m/Y H:i'),
                'status_url' => route('admin.bookings.status', $booking),
                'move_url' => route('admin.bookings.move', $booking),
                'slip_upload_url' => route('admin.bookings.payments.slip', $booking),
                'manual_payment_url' => route('admin.bookings.payments.manual', $booking),
                'charge_add_url' => route('admin.bookings.charges.store', $booking),
            ],
            'charges' => $booking->charges->map(fn (BookingCharge $c) => [
                'id' => $c->id,
                'addon_id' => $c->addon_id,
                'category' => $c->category,
                'category_label' => $c->categoryLabel(),
                'title' => $c->title_snapshot,
                'unit_price' => (float) $c->unit_price,
                'quantity' => (int) $c->quantity,
                'nights_multiplier' => (int) $c->nights_multiplier,
                'total_price' => (float) $c->total_price,
                'note' => $c->note,
                'has_evidence' => filled($c->evidence_path),
                'evidence_url' => filled($c->evidence_path) ? route('admin.booking-charges.evidence', $c) : null,
                'created_by' => $c->creator?->username ?? '-',
                'created_at' => $c->created_at?->format('d/m/Y H:i'),
                'can_remove' => $booking->booking_status !== Booking::STATUS_CANCELLED
                    && ($booking->booking_status !== Booking::STATUS_CHECKED_OUT || $c->category === BookingCharge::CATEGORY_DAMAGE),
                'remove_url' => route('admin.bookings.charges.destroy', [$booking, $c]),
            ])->values(),
            'addons_catalog' => Addon::query()
                ->active()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'name', 'icon', 'price', 'charge_type', 'max_quantity'])
                ->map(fn (Addon $a) => [
                    'id' => $a->id,
                    'name' => $a->name,
                    'icon' => $a->icon ?: 'tag',
                    'price' => (float) $a->price,
                    'charge_type' => $a->charge_type,
                    'charge_type_label' => $a->chargeTypeLabel(),
                    'max_quantity' => (int) $a->max_quantity,
                ])->values(),
            'payments' => $booking->payments->map(fn ($p) => [
                'id' => $p->id,
                'payment_type' => $p->payment_type,
                'method' => $p->method,
                'amount' => (float) $p->amount,
                'status' => $p->status,
                'status_label' => $p->statusLabel(),
                'has_slip' => filled($p->slip_path),
                'slip_url' => filled($p->slip_path) ? route('admin.booking-payments.slip', $p) : null,
                'trans_ref' => $p->trans_ref ?? '',
                'sender_name' => $p->sender_name ?? '',
                'sender_bank' => $p->sender_bank ?? '',
                'receiver_name' => $p->receiver_name ?? '',
                'receiver_account' => $p->receiver_account ?? '',
                'transferred_at' => $p->transferred_at?->format('d/m/Y H:i'),
                'verify_status' => $p->python_status,
                'verify_confidence' => $p->python_confidence !== null ? (float) $p->python_confidence : null,
                'verify_note' => $p->python_note,
                'reject_reason' => $p->reject_reason,
                'note' => $p->note ?? '',
                'verified_by' => $p->verifier?->username,
                'verified_at' => $p->verified_at?->format('d/m/Y H:i'),
                'created_at' => $p->created_at?->format('d/m/Y H:i'),
                'approve_url' => route('admin.booking-payments.approve', $p),
                'reject_url' => route('admin.booking-payments.reject', $p),
            ])->values(),
            'movable_units' => $movableUnits,
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('create', Booking::class);

        $booking = $this->bookingService->create(
            $request->validated(),
            auth('admin')->id()
        );

        $message = "สร้างใบจอง {$booking->booking_code} ({$booking->room_name_snapshot} — ห้อง {$booking->roomUnit->room_number}) เรียบร้อยแล้ว";

        return $this->respondAction(
            $request,
            $message,
            ['booking_id' => $booking->id, 'booking_code' => $booking->booking_code],
            'admin.bookings.index',
            ['open_booking' => $booking->id],
        );
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('update', $booking);

        $validated = $request->validate([
            'booking_status' => ['required', 'integer', Rule::in([
                Booking::STATUS_PENDING,
                Booking::STATUS_CONFIRMED,
                Booking::STATUS_CHECKED_IN,
                Booking::STATUS_CHECKED_OUT,
                Booking::STATUS_CANCELLED,
            ])],
            'cancel_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = $this->bookingService->updateStatus(
            $booking,
            (int) $validated['booking_status'],
            $validated['cancel_reason'] ?? null,
            auth('admin')->id()
        );

        $message = "อัปเดตสถานะใบจอง {$booking->booking_code} เป็น \"{$updated->bookingStatusLabel()}\" เรียบร้อยแล้ว";

        return $this->respondAction(
            $request,
            $message,
            ['status_label' => $updated->bookingStatusLabel()],
            'admin.bookings.index',
            ['open_booking' => $booking->id],
        );
    }

    public function moveUnit(Request $request, Booking $booking): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('move', $booking);

        $validated = $request->validate([
            'room_unit_id' => ['required', 'integer', 'exists:room_units,id'],
            'note' => ['nullable', 'string', 'max:255'],
            'allow_cross_room' => ['nullable', 'boolean'],
            'recalculate_price' => ['nullable', 'boolean'],
        ]);

        $updated = $this->bookingService->moveUnit(
            $booking,
            (int) $validated['room_unit_id'],
            $validated['note'] ?? null,
            auth('admin')->id(),
            $request->boolean('allow_cross_room'),
            $request->boolean('recalculate_price'),
        );

        $message = "ย้ายใบจอง {$booking->booking_code} ไปยังห้อง {$updated->roomUnit->room_number} เรียบร้อยแล้ว";

        return $this->respondAction(
            $request,
            $message,
            ['room_number' => $updated->roomUnit->room_number],
            'admin.bookings.index',
            ['open_booking' => $booking->id],
        );
    }

    public function storeBlock(StoreRoomBlockRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('manageBlock', Booking::class);

        $block = $this->bookingService->createRoomBlock($request->validated(), auth('admin')->id());
        $block->load('roomUnit:id,room_number');

        $message = "บล็อกวันปิดซ่อมห้อง {$block->roomUnit->room_number} เรียบร้อยแล้ว";

        return $this->respondAction(
            $request,
            $message,
            ['block_id' => $block->id],
            'admin.bookings.index',
            ['view' => 'calendar'],
        );
    }

    public function destroyBlock(Request $request, RoomBlock $roomBlock): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('manageBlock', Booking::class);

        $roomBlock->delete();

        return $this->respondAction(
            $request,
            'ยกเลิกการบล็อกวันปิดซ่อมเรียบร้อยแล้ว',
            [],
            'admin.bookings.index',
            ['view' => 'calendar'],
        );
    }
}
