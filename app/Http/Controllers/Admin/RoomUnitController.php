<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomUnitRequest;
use App\Models\Room;
use App\Models\RoomUnit;
use App\Services\Booking\BookingAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoomUnitController extends Controller
{
    public function __construct(private readonly BookingAvailabilityService $availability) {}

    public function calendar(Request $request, RoomUnit $roomUnit): JsonResponse
    {
        $this->authorizeAdmin('manageUnits', Room::class);

        $validated = $request->validate([
            'month' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        return response()->json(
            $this->availability->buildUnitMonthCalendar($roomUnit, $validated['month'] ?? null)
        );
    }

    public function store(StoreRoomUnitRequest $request): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('manageUnits', Room::class);

        $v = $request->validated();

        $unit = RoomUnit::query()->create([
            'room_id' => (int) $v['room_id'],
            'room_number' => trim($v['room_number']),
            'floor' => filled($v['floor'] ?? null) ? trim((string) $v['floor']) : null,
            'status' => (int) ($v['status'] ?? RoomUnit::STATUS_AVAILABLE),
            'note' => filled($v['note'] ?? null) ? trim((string) $v['note']) : null,
        ]);

        $message = "เพิ่มเลขห้อง {$unit->room_number} เรียบร้อยแล้ว";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'unit' => [
                    'id' => $unit->id,
                    'room_id' => $unit->room_id,
                    'room_number' => $unit->room_number,
                    'floor' => $unit->floor,
                    'status' => $unit->status,
                ],
            ]);
        }

        return back()->with('status', $message);
    }

    public function toggleStatus(Request $request, RoomUnit $roomUnit): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('manageUnits', Room::class);

        $nextStatus = $roomUnit->status === RoomUnit::STATUS_AVAILABLE
            ? RoomUnit::STATUS_MAINTENANCE
            : RoomUnit::STATUS_AVAILABLE;

        if ($nextStatus === RoomUnit::STATUS_MAINTENANCE && $roomUnit->bookings()->holdingRoom()->exists()) {
            $err = "ไม่สามารถตั้งห้อง {$roomUnit->room_number} เป็นปิดซ่อมได้ เนื่องจากมีใบจองที่ใช้งานอยู่ กรุณาย้ายเลขห้องลูกค้าหรือใช้บล็อกวันปิดซ่อมแทน";

            if ($request->expectsJson()) {
                return response()->json(['message' => $err, 'errors' => ['room_unit' => [$err]]], 422);
            }

            return back()->withErrors(['room_unit' => $err]);
        }

        $roomUnit->update(['status' => $nextStatus]);
        $label = $nextStatus === RoomUnit::STATUS_AVAILABLE ? 'พร้อมใช้งาน' : 'ปิดซ่อมบำรุง';
        $message = "เปลี่ยนสถานะห้อง {$roomUnit->room_number} เป็น \"{$label}\" เรียบร้อยแล้ว";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'status' => $nextStatus,
            ]);
        }

        return back()->with('status', $message);
    }

    public function destroy(Request $request, RoomUnit $roomUnit): RedirectResponse|JsonResponse
    {
        $this->authorizeAdmin('manageUnits', Room::class);

        if ($roomUnit->bookings()->withTrashed()->exists()) {
            $err = "ไม่สามารถลบห้อง {$roomUnit->room_number} ได้เนื่องจากมีประวัติการจองผูกอยู่ (แนะนำให้เปลี่ยนเป็นสถานะปิดซ่อมแทน)";

            if ($request->expectsJson()) {
                return response()->json(['message' => $err, 'errors' => ['room_unit' => [$err]]], 422);
            }

            return back()->withErrors(['room_unit' => $err]);
        }

        $number = $roomUnit->room_number;
        $roomUnit->delete();

        $message = "ลบเลขห้อง {$number} เรียบร้อยแล้ว";

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
