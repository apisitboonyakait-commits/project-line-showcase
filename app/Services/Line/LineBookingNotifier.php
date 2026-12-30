<?php

namespace App\Services\Line;

use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\BookingPayment;
use App\Models\LineNotificationLog;
use App\Models\LineUser;
use App\Models\Setting;
use App\Support\SchemaCheck;
use Illuminate\Support\Facades\Log;
use Throwable;

class LineBookingNotifier
{
    public function __construct(
        private readonly LineClientService $client,
    ) {}

    public function notifyBookingCreatedFromLiff(Booking $booking): void
    {
        $unitNo = $booking->roomUnit?->room_number ?? '-';
        $total = number_format((float) $booking->total_amount, 2);
        $extras = (float) $booking->extras_amount;
        $deadline = $booking->expires_at?->format('d/m/Y H:i') ?? '-';
        $dates = $booking->check_in_date->format('d/m/Y').' – '.$booking->check_out_date->format('d/m/Y');

        $extrasLine = $extras > 0
            ? 'บริการเสริม: +฿'.number_format($extras, 2)."\n"
            : '';

        $text = "🏨 ยืนยันรับคำขอจองห้องพักแล้ว\n"
            ."รหัสการจอง: {$booking->booking_code}\n"
            ."ห้องพัก: {$booking->room_name_snapshot} (ห้อง {$unitNo})\n"
            ."วันเข้าพัก: {$dates} ({$booking->nights} คืน)\n"
            .$extrasLine
            ."ยอดชำระรวม: ฿{$total}\n"
            ."⏰ กรุณาโอนและแนบสลิปภายใน {$deadline} น.\n"
            .$this->contactLine();

        $this->dispatchToBooking(
            $booking,
            'booking_created_liff',
            "สร้างใบจอง {$booking->booking_code} ยอด ฿{$total}",
            [['type' => 'text', 'text' => $text]]
        );
    }

    public function notifySlipReceived(Booking $booking, BookingPayment $payment): void
    {
        $amount = number_format((float) $payment->amount, 2);
        $text = "🧾 ได้รับสลิปโอนเงินแล้ว\n"
            ."รหัสการจอง: {$booking->booking_code}\n"
            .($payment->amount > 0 ? "ยอดที่ตรวจพบ: ฿{$amount}\n" : '')
            ."สถานะ: อยู่ระหว่างเจ้าหน้าที่ตรวจสอบ จะแจ้งผลให้ทราบทันที\n"
            .$this->contactLine();

        $this->dispatchToBooking(
            $booking,
            'slip_received',
            "ได้รับสลิป {$booking->booking_code} (฿{$amount})",
            [['type' => 'text', 'text' => $text]]
        );
    }

    public function notifyPaymentApproved(Booking $booking, BookingPayment $payment): void
    {
        $approved = number_format((float) $payment->amount, 2);
        $paid = number_format((float) $booking->paid_amount, 2);
        $remaining = max(0.0, (float) $booking->total_amount - (float) $booking->paid_amount);
        $remainText = $remaining > 0
            ? 'ยอดคงเหลือ: ฿'.number_format($remaining, 2)
            : 'ชำระครบเรียบร้อยแล้ว ขอบคุณที่ใช้บริการ Aurelia Cove';

        $text = "✅ อนุมัติสลิปชำระเงินเรียบร้อย\n"
            ."รหัสการจอง: {$booking->booking_code}\n"
            ."ยอดที่อนุมัติ: ฿{$approved}\n"
            ."ยอดชำระสะสม: ฿{$paid}\n"
            ."{$remainText}\n"
            .$this->contactLine();

        $this->dispatchToBooking(
            $booking,
            'payment_approved',
            "อนุมัติสลิป {$booking->booking_code} ยอด ฿{$approved}",
            [['type' => 'text', 'text' => $text]]
        );
    }

    public function notifyPaymentRejected(Booking $booking, BookingPayment $payment, string $reason): void
    {
        $text = "⚠️ สลิปไม่ผ่านการตรวจสอบ\n"
            ."รหัสการจอง: {$booking->booking_code}\n"
            ."เหตุผล: {$reason}\n"
            ."กรุณาตรวจสอบและแนบสลิปใหม่อีกครั้งในเมนูเช็กการจอง\n"
            .$this->contactLine();

        $this->dispatchToBooking(
            $booking,
            'payment_rejected',
            "ปฏิเสธสลิป {$booking->booking_code}: {$reason}",
            [['type' => 'text', 'text' => $text]]
        );
    }

    public function notifyStatusChanged(Booking $booking, string $oldLabel, ?string $reason = null): void
    {
        $newLabel = $booking->bookingStatusLabel();
        $unitNo = $booking->roomUnit?->room_number ?? '-';
        $icon = match ($booking->booking_status) {
            Booking::STATUS_CONFIRMED => '✅',
            Booking::STATUS_CHECKED_IN => '🔑',
            Booking::STATUS_CHECKED_OUT => '🌿',
            Booking::STATUS_CANCELLED => '❌',
            default => '📌',
        };

        $lines = [
            "{$icon} อัปเดตสถานะการจอง",
            "รหัสการจอง: {$booking->booking_code}",
            "ห้องพัก: {$booking->room_name_snapshot} (ห้อง {$unitNo})",
            "สถานะใหม่: {$newLabel}",
        ];
        if (filled($reason)) {
            $lines[] = 'หมายเหตุ: '.trim((string) $reason);
        }
        $lines[] = $this->contactLine();

        $this->dispatchToBooking(
            $booking,
            'booking_status_changed',
            "{$booking->booking_code}: {$oldLabel} → {$newLabel}",
            [['type' => 'text', 'text' => implode("\n", $lines)]]
        );
    }

    public function notifyUnitMoved(Booking $booking, string $oldNumber, string $newNumber): void
    {
        $total = number_format((float) $booking->total_amount, 2);
        $remaining = max(0.0, round((float) $booking->total_amount - (float) $booking->paid_amount, 2));

        $lines = [
            '🛏️ แจ้งอัปเดตหมายเลขห้องพัก',
            "รหัสการจอง: {$booking->booking_code}",
            "ประเภทห้อง: {$booking->room_name_snapshot}",
            "หมายเลขห้อง: {$oldNumber} → {$newNumber}",
            "ยอดรวมสุทธิ: ฿{$total}",
        ];

        if ($remaining > 0) {
            $lines[] = 'ยอดคงเหลือต้องชำระ: ฿'.number_format($remaining, 2);
        }

        $lines[] = $this->contactLine();

        $this->dispatchToBooking(
            $booking,
            'booking_unit_moved',
            "ย้ายห้อง {$booking->booking_code}: {$oldNumber} → {$newNumber}",
            [['type' => 'text', 'text' => implode("\n", $lines)]]
        );
    }

    public function notifyAutoExpired(Booking $booking): void
    {
        $text = "⏰ ใบจองหมดเวลาชำระเงินอัตโนมัติ\n"
            ."รหัสการจอง: {$booking->booking_code}\n"
            ."ห้องพัก: {$booking->room_name_snapshot}\n"
            ."เนื่องจากเกินกำหนดเวลาถือสิทธิ์ห้อง ระบบได้ปล่อยห้องคืนแล้ว หากต้องการเข้าพักกรุณากดจองใหม่อีกครั้ง\n"
            .$this->contactLine();

        $this->dispatchToBooking(
            $booking,
            'booking_auto_expired',
            "หมดเวลาชำระเงินอัตโนมัติ {$booking->booking_code}",
            [['type' => 'text', 'text' => $text]]
        );
    }

    public function notifyChargeAdded(Booking $booking, BookingCharge $charge): void
    {
        $chargeAmount = number_format((float) $charge->total_price, 2);
        $newTotal = number_format((float) $booking->total_amount, 2);
        $remaining = number_format(max(0.0, (float) $booking->total_amount - (float) $booking->paid_amount), 2);
        $prefixIcon = $charge->category === BookingCharge::CATEGORY_DAMAGE ? '⚠️' : '🧾';

        $lines = [
            "{$prefixIcon} แจ้งอัปเดตใบแจ้งยอด (Invoice)",
            "รหัสการจอง: {$booking->booking_code}",
            "รายการเพิ่มเติม: {$charge->title_snapshot} (+฿{$chargeAmount})",
        ];
        if (filled($charge->note)) {
            $lines[] = 'รายละเอียด: '.trim((string) $charge->note);
        }
        $lines[] = "ยอดรวมสุทธิใหม่: ฿{$newTotal}";
        $lines[] = "ยอดคงเหลือต้องชำระ: ฿{$remaining}";
        $lines[] = $this->contactLine();

        $this->dispatchToBooking(
            $booking,
            'booking_charge_added',
            "อัปเดตบิล {$booking->booking_code}: +฿{$chargeAmount}",
            [['type' => 'text', 'text' => implode("\n", $lines)]]
        );
    }

    /**
     * ส่งแจ้งเตือนซ้ำจากหน้าประวัติการส่งข้อความ (Retry)
     *
     * @return array{ok: bool, error: string|null}
     */
    public function retry(LineNotificationLog $log): array
    {
        $log->loadMissing('lineUser:id,line_user_id,is_following');
        $uid = (string) ($log->line_uid ?: $log->lineUser?->line_user_id ?: '');
        $messages = is_array($log->payload) ? $log->payload : [];

        if ($uid === '' || $messages === []) {
            return ['ok' => false, 'error' => 'ไม่มีข้อมูลข้อความหรือปลายทางสำหรับส่งซ้ำ'];
        }

        if ($log->lineUser && ! $log->lineUser->is_following) {
            return ['ok' => false, 'error' => 'ลูกค้าบล็อกหรือยกเลิกติดตาม LINE OA แล้ว'];
        }

        $res = $this->client->pushWithResult($uid, $messages);

        $log->update([
            'status' => $res['ok'] ? LineNotificationLog::STATUS_SENT : LineNotificationLog::STATUS_FAILED,
            'error_message' => $res['error'],
            'sent_at' => $res['ok'] ? now() : $log->sent_at,
        ]);

        return $res;
    }

    private function contactLine(): string
    {
        return '📞 ติดต่อโรงแรม: '.Setting::contactPhone();
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     */
    private function dispatchToBooking(Booking $booking, string $eventKey, string $summary, array $messages): void
    {
        if (! $booking->line_user_id) {
            return;
        }

        try {
            $lineUser = $booking->relationLoaded('lineUser')
                ? $booking->lineUser
                : LineUser::query()->select(['id', 'line_user_id', 'is_following'])->find($booking->line_user_id);

            if (! $lineUser || trim((string) $lineUser->line_user_id) === '') {
                return;
            }

            if (! $lineUser->is_following) {
                $this->recordLog($booking->id, $lineUser->id, $lineUser->line_user_id, $eventKey, LineNotificationLog::STATUS_SKIPPED, $summary, $messages, 'ลูกค้าบล็อกหรือยกเลิกติดตาม LINE OA แล้ว');

                return;
            }

            $res = $this->client->pushWithResult($lineUser->line_user_id, $messages);

            $this->recordLog(
                $booking->id,
                $lineUser->id,
                $lineUser->line_user_id,
                $eventKey,
                $res['ok'] ? LineNotificationLog::STATUS_SENT : LineNotificationLog::STATUS_FAILED,
                $summary,
                $messages,
                $res['error'],
                $res['ok']
            );
        } catch (Throwable $e) {
            // ไม่ให้ข้อผิดพลาดจาก LINE API ขัดขวาง Transaction หลักของการจอง
            Log::warning('LINE notification dispatch failed', [
                'booking_id' => $booking->id,
                'event' => $eventKey,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $payload
     */
    private function recordLog(
        ?int $bookingId,
        ?int $lineUserId,
        string $lineUid,
        string $eventKey,
        string $status,
        string $summary,
        array $payload,
        ?string $error = null,
        bool $markSentAt = false,
    ): void {
        if (! SchemaCheck::hasTable('line_notification_logs')) {
            return;
        }

        LineNotificationLog::query()->create([
            'booking_id' => $bookingId,
            'line_user_id' => $lineUserId,
            'line_uid' => $lineUid,
            'event_key' => $eventKey,
            'status' => $status,
            'message_summary' => mb_substr($summary, 0, 255),
            'payload' => $payload,
            'error_message' => $error ? mb_substr($error, 0, 255) : null,
            'sent_at' => $markSentAt ? now() : null,
        ]);
    }
}
