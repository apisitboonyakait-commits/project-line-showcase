<?php

namespace App\Services\Booking;

use App\Models\AdminNotification;
use App\Models\BankAccount;
use App\Models\Booking;
use App\Models\BookingLog;
use App\Models\BookingPayment;
use App\Services\Line\LineBookingNotifier;
use App\Support\SchemaCheck;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingPaymentService
{
    public function __construct(
        private readonly PrivateSlipStorageService $storage,
        private readonly SlipVerifierClient $verifier,
        private readonly LineBookingNotifier $notifier,
    ) {}

    /**
     * อัปโหลดสลิปโอนเงินพร้อมตรวจกันซ้ำ 3 ชั้น (SHA-256 -> pHash -> trans_ref) + Python Pre-check
     * รองรับการแนบหลายสลิปเพื่อรวมยอด (เช่น 4,900 + 1,000 = 5,900)
     *
     * @param  array<string, mixed>  $input
     */
    public function submitSlip(Booking $booking, UploadedFile $file, array $input, ?int $adminId = null): BookingPayment
    {
        $this->assertBookingOpenForPayment($booking, 'slip');

        // ชั้นที่ 1: ตรวจ SHA-256 จากเนื้อไฟล์จริง (กันเปลี่ยนชื่อไฟล์แล้วส่งซ้ำ)
        $sha256 = $this->storage->computeSha256($file);
        if (BookingPayment::query()->where('image_sha256', $sha256)->exists()) {
            throw ValidationException::withMessages([
                'slip' => 'พบไฟล์สลิปนี้ถูกใช้งานในระบบแล้ว (ตรวจพบจากลายนิ้วมือไฟล์แม้เปลี่ยนชื่อ)',
            ]);
        }

        $relativePath = $this->storage->store($file);
        $absolutePath = $this->storage->absolutePath($relativePath);

        $expectedAccounts = SchemaCheck::hasTable('bank_accounts')
            ? BankAccount::query()
                ->select(['id', 'bank_name', 'bank_code', 'account_name_th', 'account_name_en', 'account_number', 'is_promptpay'])
                ->active()
                ->orderBy('sort_order')
                ->get()
                ->map(fn (BankAccount $acc) => $acc->toVerifierPayload())
                ->all()
            : null;

        $remainingBefore = max(0.0, (float) $booking->total_amount - (float) $booking->paid_amount - $booking->pendingAmount());
        $pyResult = $absolutePath
            ? $this->verifier->verify(
                $absolutePath,
                $remainingBefore > 0 ? $remainingBefore : (float) $booking->total_amount,
                $expectedAccounts
            )
            : SlipVerificationResult::unavailable();

        $missingActiveBankAccounts = is_array($expectedAccounts) && $expectedAccounts === [];

        try {
            $payment = DB::transaction(function () use ($booking, $input, $sha256, $relativePath, $pyResult, $adminId, $missingActiveBankAccounts): BookingPayment {
                $locked = Booking::query()->with(['roomUnit', 'lineUser'])->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                $this->assertBookingOpenForPayment($locked, 'slip');

                // ชั้นที่ 3: ตรวจ trans_ref ซ้ำข้ามทุกใบจอง
                $transRef = filled($input['trans_ref'] ?? null)
                    ? trim((string) $input['trans_ref'])
                    : $pyResult->transRef;

                $this->assertUniqueTransRef($transRef, 'slip');

                // ชั้นที่ 2: ตรวจความคล้ายภาพด้วย Perceptual Hash (dHash/pHash)
                $phashSuspect = false;
                if ($pyResult->imagePhash !== null) {
                    $phashSuspect = $this->hasSimilarPhash($pyResult->imagePhash);
                }

                $amount = isset($input['amount']) && is_numeric($input['amount']) && (float) $input['amount'] > 0
                    ? round((float) $input['amount'], 2)
                    : round((float) ($pyResult->amount ?? 0), 2);

                $isRejectedByPython = ! $pyResult->isSlip || $pyResult->status === 'rejected';
                $status = $isRejectedByPython
                    ? BookingPayment::STATUS_FAILED_PRECHECK
                    : BookingPayment::STATUS_PENDING_REVIEW;

                $pythonStatus = ($phashSuspect || $missingActiveBankAccounts) && ! $isRejectedByPython && $pyResult->status !== 'unavailable'
                    ? 'suspect'
                    : $pyResult->status;
                $notes = array_filter([$pyResult->note]);
                if ($missingActiveBankAccounts && ! str_contains((string) $pyResult->note, 'ยังไม่ได้ตั้งค่าบัญชีรับโอน')) {
                    $notes[] = 'ยังไม่ได้ตั้งค่าบัญชีรับโอนของโรงแรม — ไม่สามารถเทียบปลายทางได้ กรุณาตรวจด้วยตนเอง';
                }
                if ($phashSuspect) {
                    $notes[] = 'พบภาพคล้ายสลิปเดิมในระบบ กรุณาตรวจสอบละเอียด';
                }

                $pendingBefore = $locked->pendingAmount();
                $cumulative = round((float) $locked->paid_amount + $pendingBefore + ($isRejectedByPython ? 0 : $amount), 2);
                $totalAmount = (float) $locked->total_amount;

                if (! $isRejectedByPython) {
                    if ($amount <= 0) {
                        $notes[] = 'ระบบไม่สามารถอ่านยอดเงินอัตโนมัติได้ กรุณาระบุยอดจากสลิปก่อนกดอนุมัติ';
                    } elseif ($cumulative < $totalAmount) {
                        $short = number_format($totalAmount - $cumulative, 2);
                        $notes[] = "ยอดสะสมยังไม่ครบ (ขาดอีก ฿{$short} — สามารถแนบสลิปเพิ่มเติมได้)";
                    } elseif ($cumulative > $totalAmount) {
                        $over = number_format($cumulative - $totalAmount, 2);
                        $notes[] = "ยอดสะสมเกินราคาจอง ฿{$over} กรุณาตรวจสอบ";
                    } else {
                        $notes[] = 'ยอดสะสมครบตามใบจองแล้ว พร้อมให้แอดมินตรวจสอบและอนุมัติ';
                    }
                }

                $paymentType = (string) ($input['payment_type'] ?? ($cumulative >= $totalAmount && $pendingBefore == 0 && (float) $locked->paid_amount == 0
                    ? BookingPayment::TYPE_FULL
                    : ((float) $locked->paid_amount > 0 || $pendingBefore > 0 ? BookingPayment::TYPE_BALANCE : BookingPayment::TYPE_DEPOSIT)));

                $transferredAt = null;
                if ($pyResult->transferredAt) {
                    try {
                        $transferredAt = Carbon::parse($pyResult->transferredAt);
                    } catch (\Throwable) {
                        $transferredAt = null;
                    }
                }

                $payment = BookingPayment::query()->create([
                    'booking_id' => $locked->id,
                    'payment_type' => $paymentType,
                    'method' => (string) ($input['method'] ?? 'transfer'),
                    'amount' => $amount,
                    'slip_path' => $relativePath,
                    'image_sha256' => $isRejectedByPython ? null : $sha256,
                    'image_phash' => $pyResult->imagePhash,
                    'trans_ref' => $isRejectedByPython ? null : $transRef,
                    'sender_name' => filled($input['sender_name'] ?? null) ? trim((string) $input['sender_name']) : $pyResult->senderName,
                    'sender_bank' => filled($input['sender_bank'] ?? null) ? trim((string) $input['sender_bank']) : $pyResult->senderBank,
                    'receiver_name' => $pyResult->receiverName,
                    'receiver_account' => $pyResult->receiverAccount,
                    'transferred_at' => $transferredAt,
                    'python_status' => $pythonStatus,
                    'python_confidence' => $pyResult->confidence,
                    'python_payload' => $pyResult->payload ?: null,
                    'python_note' => mb_substr(implode(' | ', $notes), 0, 255) ?: null,
                    'status' => $status,
                    'reject_reason' => $isRejectedByPython ? ($pyResult->note ?: 'ภาพไม่เข้าเกณฑ์สลิปโอนเงิน') : null,
                    'note' => filled($input['note'] ?? null) ? trim((string) $input['note']) : null,
                ]);

                // ต่ออายุ Hold ให้อัตโนมัติเมื่อลูกค้าแนบสลิปแรกเข้ามา (กันห้องหลุดระหว่างโอนส่วนที่เหลือ)
                if (! $isRejectedByPython && $locked->booking_status === Booking::STATUS_PENDING) {
                    $locked->update(['expires_at' => now()->addHours(BookingService::DEFAULT_HOLD_HOURS)]);
                }

                BookingLog::query()->create([
                    'booking_id' => $locked->id,
                    'payment_id' => $payment->id,
                    'admin_id' => $adminId,
                    'action' => $isRejectedByPython ? 'slip_failed_precheck' : 'slip_uploaded',
                    'new_status' => $payment->statusLabel(),
                    'amount' => $amount,
                    'note' => $payment->python_note,
                ]);

                if (! $isRejectedByPython) {
                    $unitNo = $locked->roomUnit?->room_number ?? '-';
                    AdminNotification::query()->create([
                        'type' => 'slip_uploaded',
                        'booking_id' => $locked->id,
                        'title' => "แนบสลิป: {$locked->room_name_snapshot} — ห้อง {$unitNo}",
                        'message' => "{$locked->booking_code} · ยอด ฿".number_format($amount, 2).' รอแอดมินตรวจสอบ',
                        'is_read' => false,
                    ]);
                }

                $payment->setRelation('booking', $locked);

                return $payment;
            });

            if ($adminId === null && empty($input['skip_line_push']) && $payment->status === BookingPayment::STATUS_PENDING_REVIEW && $payment->booking) {
                $this->notifier->notifySlipReceived($payment->booking, $payment);
            }

            return $payment;
        } catch (\Throwable $e) {
            $this->storage->delete($relativePath);
            throw $e;
        }
    }

    /**
     * บันทึกรายการรับเงินสด/บัตร หรือบันทึกการคืนเงิน (refund) โดยแอดมิน ภายใต้ Transaction (รองรับแนบหลักฐาน Optional)
     *
     * @param  array<string, mixed>  $input
     */
    public function recordManualPayment(Booking $booking, array $input, int $adminId, ?UploadedFile $receiptFile = null): BookingPayment
    {
        $relativePath = $receiptFile ? $this->storage->store($receiptFile) : null;

        try {
            return DB::transaction(function () use ($booking, $input, $adminId, $relativePath): BookingPayment {
                $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                $type = (string) $input['payment_type'];
                $amount = round((float) $input['amount'], 2);

                $this->assertBookingOpenForPayment($locked, 'payment_type', true, $type === BookingPayment::TYPE_REFUND);

                if ($type === BookingPayment::TYPE_REFUND && $amount > (float) $locked->paid_amount) {
                    throw ValidationException::withMessages([
                        'amount' => 'ยอดคืนเงินต้องไม่เกินยอดที่ชำระแล้ว (฿'.number_format((float) $locked->paid_amount, 2).')',
                    ]);
                }

                $transRef = filled($input['trans_ref'] ?? null) ? trim((string) $input['trans_ref']) : null;
                $this->assertUniqueTransRef($transRef, 'trans_ref');

                $payment = BookingPayment::query()->create([
                    'booking_id' => $locked->id,
                    'payment_type' => $type,
                    'method' => (string) ($input['method'] ?? 'transfer'),
                    'amount' => $amount,
                    'slip_path' => $relativePath,
                    'trans_ref' => $transRef,
                    'sender_name' => filled($input['sender_name'] ?? null) ? trim((string) $input['sender_name']) : null,
                    'sender_bank' => filled($input['sender_bank'] ?? null) ? trim((string) $input['sender_bank']) : null,
                    'python_status' => 'manual',
                    'status' => BookingPayment::STATUS_APPROVED,
                    'verified_by' => $adminId,
                    'verified_at' => now(),
                    'paid_at' => now(),
                    'note' => filled($input['note'] ?? null) ? trim((string) $input['note']) : null,
                ]);

                $this->recalculateBookingLedger($locked);

                BookingLog::query()->create([
                    'booking_id' => $locked->id,
                    'payment_id' => $payment->id,
                    'admin_id' => $adminId,
                    'action' => $type === BookingPayment::TYPE_REFUND ? 'refund_recorded' : 'manual_payment_recorded',
                    'new_status' => $locked->paymentStatusLabel(),
                    'amount' => $amount,
                    'note' => $payment->note,
                ]);

                return $payment;
            });
        } catch (\Throwable $e) {
            $this->storage->delete($relativePath);
            throw $e;
        }
    }

    /**
     * แอดมินอนุมัติสลิป (สามารถแก้ไขยอด/ชื่อผู้โอน/เลขที่อ้างอิงที่ OCR อ่านคลาดเคลื่อนได้ก่อนกดอนุมัติ)
     *
     * @param  array<string, mixed>  $overrides
     */
    public function approvePayment(BookingPayment $payment, array $overrides, int $adminId): BookingPayment
    {
        $approved = DB::transaction(function () use ($payment, $overrides, $adminId): BookingPayment {
            $lockedPayment = BookingPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $lockedBooking = Booking::query()->whereKey($lockedPayment->booking_id)->lockForUpdate()->firstOrFail();

            $this->assertBookingOpenForPayment($lockedBooking, 'payment');

            if ($lockedPayment->status === BookingPayment::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'payment' => 'รายการชำระเงินนี้ถูกอนุมัติไปแล้ว',
                ]);
            }

            $amount = isset($overrides['amount']) && is_numeric($overrides['amount'])
                ? round((float) $overrides['amount'], 2)
                : (float) $lockedPayment->amount;

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'กรุณาระบุยอดเงินที่มากกว่า 0 ก่อนกดอนุมัติ',
                ]);
            }

            $transRef = array_key_exists('trans_ref', $overrides)
                ? (filled($overrides['trans_ref']) ? trim((string) $overrides['trans_ref']) : null)
                : $lockedPayment->trans_ref;

            $this->assertUniqueTransRef($transRef, 'trans_ref', $lockedPayment->id);

            $oldStatus = $lockedPayment->statusLabel();

            $lockedPayment->update([
                'amount' => $amount,
                'trans_ref' => $transRef,
                'sender_name' => array_key_exists('sender_name', $overrides)
                    ? (filled($overrides['sender_name']) ? trim((string) $overrides['sender_name']) : null)
                    : $lockedPayment->sender_name,
                'sender_bank' => array_key_exists('sender_bank', $overrides)
                    ? (filled($overrides['sender_bank']) ? trim((string) $overrides['sender_bank']) : null)
                    : $lockedPayment->sender_bank,
                'note' => array_key_exists('note', $overrides)
                    ? (filled($overrides['note']) ? trim((string) $overrides['note']) : null)
                    : $lockedPayment->note,
                'status' => BookingPayment::STATUS_APPROVED,
                'verified_by' => $adminId,
                'verified_at' => now(),
                'paid_at' => $lockedPayment->transferred_at ?? now(),
                'reject_reason' => null,
            ]);

            $this->recalculateBookingLedger($lockedBooking);

            // ถ้าจ่ายครบตามยอดจองแล้วและใบจองยังรอยืนยันอยู่ -> ยืนยันใบจองให้อัตโนมัติ
            if ($lockedBooking->booking_status === Booking::STATUS_PENDING && (float) $lockedBooking->paid_amount >= (float) $lockedBooking->total_amount) {
                $lockedBooking->update([
                    'booking_status' => Booking::STATUS_CONFIRMED,
                    'expires_at' => null,
                ]);
            }

            BookingLog::query()->create([
                'booking_id' => $lockedBooking->id,
                'payment_id' => $lockedPayment->id,
                'admin_id' => $adminId,
                'action' => 'payment_approved',
                'old_status' => $oldStatus,
                'new_status' => 'อนุมัติแล้ว',
                'amount' => $amount,
                'note' => $lockedPayment->note ?: 'แอดมินตรวจสอบสลิปและอนุมัติยอดเงินเรียบร้อย',
            ]);

            if ($lockedBooking->line_user_id) {
                $lockedBooking->loadMissing('lineUser');
            }
            $lockedPayment->setRelation('booking', $lockedBooking);

            return $lockedPayment;
        });

        if ($approved->booking) {
            $this->notifier->notifyPaymentApproved($approved->booking, $approved);
        }

        return $approved;
    }

    /**
     * แอดมินปฏิเสธสลิป (เช่น ยอดไม่เข้าบัญชีจริง / สลิปปลอม) ภายใต้ Transaction
     */
    public function rejectPayment(BookingPayment $payment, string $reason, int $adminId): BookingPayment
    {
        $rejected = DB::transaction(function () use ($payment, $reason, $adminId): BookingPayment {
            $lockedPayment = BookingPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $lockedBooking = Booking::query()->whereKey($lockedPayment->booking_id)->lockForUpdate()->firstOrFail();

            $this->assertBookingOpenForPayment($lockedBooking, 'payment');

            if ($lockedPayment->status === BookingPayment::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'payment' => 'ไม่สามารถปฏิเสธรายการที่อนุมัติไปแล้วได้ (หากต้องการคืนเงินให้ใช้เมนูบันทึกคืนเงิน)',
                ]);
            }

            $oldStatus = $lockedPayment->statusLabel();

            $lockedPayment->update([
                'status' => BookingPayment::STATUS_REJECTED,
                'verified_by' => $adminId,
                'verified_at' => now(),
                'reject_reason' => trim($reason),
            ]);

            BookingLog::query()->create([
                'booking_id' => $lockedPayment->booking_id,
                'payment_id' => $lockedPayment->id,
                'admin_id' => $adminId,
                'action' => 'payment_rejected',
                'old_status' => $oldStatus,
                'new_status' => 'ปฏิเสธแล้ว',
                'amount' => $lockedPayment->amount,
                'note' => trim($reason),
            ]);

            if ($lockedBooking->line_user_id) {
                $lockedBooking->loadMissing('lineUser');
            }
            $lockedPayment->setRelation('booking', $lockedBooking);

            return $lockedPayment;
        });

        if ($rejected->booking) {
            $this->notifier->notifyPaymentRejected($rejected->booking, $rejected, trim($reason));
        }

        return $rejected;
    }

    /**
     * ตรวจว่าใบจองยังไม่อยู่ในสถานะปิดตาย (ยกเลิก / เช็กเอาต์แล้ว) ก่อนดำเนินการสลิปหรือรับเงิน
     */
    private function assertBookingOpenForPayment(
        Booking $booking,
        string $errorKey,
        bool $allowRefund = false,
        bool $isRefund = false,
    ): void {
        if (! in_array($booking->booking_status, [Booking::STATUS_CANCELLED, Booking::STATUS_CHECKED_OUT], true)) {
            return;
        }

        if ($allowRefund && $isRefund) {
            return;
        }

        $statusWord = $booking->booking_status === Booking::STATUS_CANCELLED ? 'ถูกยกเลิก' : 'เช็กเอาต์';
        $message = $allowRefund
            ? "ใบจองนี้{$statusWord}แล้ว ไม่สามารถบันทึกรับเงินได้ (บันทึกได้เฉพาะการคืนเงิน) หากต้องการเปิดใช้งานใหม่กรุณาเปลี่ยนสถานะใบจองกลับก่อน"
            : "ไม่สามารถดำเนินการสลิปได้ เนื่องจากใบจองนี้{$statusWord}แล้ว กรุณาเปลี่ยนสถานะใบจองกลับเป็น \"รอยืนยัน\" หรือ \"ยืนยันแล้ว\" ก่อน";

        throw ValidationException::withMessages([$errorKey => $message]);
    }

    private function assertUniqueTransRef(?string $transRef, string $errorKey, ?int $ignorePaymentId = null): void
    {
        if ($transRef === null) {
            return;
        }

        $exists = BookingPayment::query()
            ->where('trans_ref', $transRef)
            ->when($ignorePaymentId !== null, fn ($q) => $q->where('id', '!=', $ignorePaymentId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                $errorKey => "เลขที่อ้างอิงสลิป ({$transRef}) ถูกใช้งานไปแล้วในระบบ",
            ]);
        }
    }

    public function recalculateBookingLedger(Booking $booking): void
    {
        $totals = BookingPayment::query()
            ->where('booking_id', $booking->id)
            ->where('status', BookingPayment::STATUS_APPROVED)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN payment_type != ? THEN amount ELSE 0 END), 0) as approved_in, '
                .'COALESCE(SUM(CASE WHEN payment_type = ? THEN amount ELSE 0 END), 0) as approved_out',
                [BookingPayment::TYPE_REFUND, BookingPayment::TYPE_REFUND]
            )
            ->first();

        $approvedIn = (float) ($totals->approved_in ?? 0);
        $approvedOut = (float) ($totals->approved_out ?? 0);

        $netPaid = round(max(0.0, $approvedIn - $approvedOut), 2);
        $total = round((float) $booking->total_amount, 2);

        if ($approvedOut > 0 && $netPaid <= 0) {
            $paymentStatus = Booking::PAYMENT_REFUNDED;
        } elseif ($netPaid <= 0) {
            $paymentStatus = Booking::PAYMENT_UNPAID;
        } elseif ($netPaid < $total) {
            $paymentStatus = Booking::PAYMENT_PARTIAL;
        } elseif ($netPaid > $total) {
            $paymentStatus = Booking::PAYMENT_OVERPAID;
        } else {
            $paymentStatus = Booking::PAYMENT_PAID;
        }

        $booking->update([
            'paid_amount' => $netPaid,
            'payment_status' => $paymentStatus,
        ]);
    }

    /**
     * ตรวจระยะห่าง Hamming Distance ของ 64-bit hex Perceptual Hash (<= threshold แปลว่าภาพคล้ายกันมาก)
     */
    private function hasSimilarPhash(string $candidateHex): bool
    {
        $threshold = (int) config('services.slip_verifier.phash_threshold', 6);
        $existingHashes = BookingPayment::query()
            ->select('image_phash')
            ->whereNotNull('image_phash')
            ->whereIn('status', [BookingPayment::STATUS_PENDING_REVIEW, BookingPayment::STATUS_APPROVED])
            ->distinct()
            ->cursor();

        foreach ($existingHashes as $row) {
            if (self::hammingDistanceHex($candidateHex, (string) $row->image_phash) <= $threshold) {
                return true;
            }
        }

        return false;
    }

    public static function hammingDistanceHex(string $a, string $b): int
    {
        $a = strtolower(trim($a));
        $b = strtolower(trim($b));

        if ($a === '' || $b === '' || strlen($a) !== strlen($b) || ! ctype_xdigit($a) || ! ctype_xdigit($b)) {
            return PHP_INT_MAX;
        }

        $distance = 0;
        $len = strlen($a);
        for ($i = 0; $i < $len; $i++) {
            $xor = hexdec($a[$i]) ^ hexdec($b[$i]);
            while ($xor > 0) {
                $distance += $xor & 1;
                $xor >>= 1;
            }
        }

        return $distance;
    }
}
