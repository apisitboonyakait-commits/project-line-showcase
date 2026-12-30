<?php

namespace App\Services\Line;

use App\Models\Booking;
use App\Models\LineUser;
use App\Models\LineWebhookEvent;
use App\Models\Room;
use App\Models\Setting;
use App\Services\Booking\BookingAvailabilityService;
use App\Services\Booking\BookingPaymentService;
use App\Services\Booking\BookingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class LineWebhookService
{
    private const FALLBACK_COOLDOWN_MINUTES = 20;

    public function __construct(
        private readonly LineClientService $client,
        private readonly LineFlexBuilder $flex,
        private readonly BookingPaymentService $paymentService,
        private readonly BookingAvailabilityService $availability,
        private readonly BookingService $bookingService,
    ) {}

    /**
     * ประมวลผล LINE Webhook Events พร้อมตรวจ Idempotency กันยิงซ้ำ
     *
     * @param  array<int, array<string, mixed>>  $events
     */
    public function handleEvents(array $events): void
    {
        foreach ($events as $event) {
            if (! is_array($event)) {
                continue;
            }

            $eventId = (string) ($event['webhookEventId'] ?? '');
            $type = (string) ($event['type'] ?? 'unknown');
            $lineUserId = (string) ($event['source']['userId'] ?? '');

            if ($eventId !== '') {
                $inserted = LineWebhookEvent::query()->insertOrIgnore([
                    'webhook_event_id' => $eventId,
                    'event_type' => $type,
                    'line_user_id' => $lineUserId !== '' ? $lineUserId : null,
                    'processed_at' => now(),
                ]);

                if ($inserted === 0) {
                    continue;
                }
            }

            if ($type === 'unfollow') {
                if ($lineUserId !== '') {
                    LineUser::query()
                        ->where('line_user_id', $lineUserId)
                        ->update([
                            'is_following' => false,
                            'unfollowed_at' => now(),
                            'last_seen_at' => now(),
                        ]);
                }

                continue;
            }

            $lineUser = $lineUserId !== '' ? $this->upsertLineUser($lineUserId, $type === 'follow') : null;
            $replyToken = (string) ($event['replyToken'] ?? '');

            if ($type === 'follow' && $replyToken !== '') {
                $this->client->reply($replyToken, [
                    $this->flex->welcomeMessage(),
                    $this->flex->quickMenuCard(),
                ]);

                continue;
            }

            if ($type === 'message' && $replyToken !== '') {
                $this->handleMessageEvent($event, $lineUser, $replyToken);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $event
     */
    private function handleMessageEvent(array $event, ?LineUser $lineUser, string $replyToken): void
    {
        $msgType = (string) ($event['message']['type'] ?? '');

        if ($msgType === 'text') {
            $text = trim((string) ($event['message']['text'] ?? ''));
            $this->handleTextMessage($text, $lineUser, $replyToken);

            return;
        }

        if ($msgType === 'image' && $lineUser !== null) {
            $this->handleImageSlipMessage((string) ($event['message']['id'] ?? ''), $lineUser, $replyToken);
        }
    }

    private function resolvePublicBaseUrl(): string
    {
        $configured = rtrim((string) config('app.url', ''), '/');
        if (str_starts_with($configured, 'https://')) {
            return $configured;
        }

        return rtrim(url('/'), '/');
    }

    private function resolveLiffUrl(): string
    {
        $liffId = trim((string) config('services.line.liff_id', ''));

        return $liffId !== '' ? "https://liff.line.me/{$liffId}" : '';
    }

    private function handleTextMessage(string $text, ?LineUser $lineUser, string $replyToken): void
    {
        $lower = mb_strtolower($text);
        $baseUrl = $this->resolvePublicBaseUrl();
        $liffUrl = $this->resolveLiffUrl();

        if ($this->matchesAny($lower, ['ห้องพักแนะนำ', 'แนะนำห้อง', 'ห้องพัก', 'ราคา', 'room'])) {
            $this->bookingService->releaseExpiredHoldsThrottled();

            $rooms = Room::query()
                ->select(['id', 'slug', 'name', 'price_per_night', 'max_guests', 'bed_type', 'image_url'])
                ->where('is_active', true)
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->limit(9)
                ->get();

            $statuses = $this->availability->roomStatusesForDates(
                $rooms,
                now()->toDateString(),
                now()->addDay()->toDateString()
            );

            $this->client->reply($replyToken, [$this->flex->recommendedRoomsCarousel($rooms, $baseUrl, $liffUrl, $statuses)]);

            return;
        }

        if ($this->matchesAny($lower, ['เช็กการจอง', 'เช็คการจอง', 'สถานะการจอง', 'การจองของฉัน', 'my booking'])) {
            $bookings = $lineUser
                ? Booking::query()
                    ->select(['id', 'booking_code', 'room_unit_id', 'room_name_snapshot', 'check_in_date', 'check_out_date', 'booking_status', 'payment_status'])
                    ->with('roomUnit:id,room_number')
                    ->where('line_user_id', $lineUser->id)
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get()
                : collect();

            $this->client->reply($replyToken, [$this->flex->userBookingsSummary($bookings, $liffUrl, $baseUrl.'/rooms')]);

            return;
        }

        if ($this->matchesAny($lower, ['จองห้องพัก', 'จองห้อง', 'จอง', 'book'])) {
            $this->client->reply($replyToken, [$this->flex->bookingEntryMessage($liffUrl, $baseUrl.'/rooms')]);

            return;
        }

        if ($this->matchesAny($lower, ['พิกัด', 'ติดต่อ', 'ที่อยู่', 'เบอร์โทร', 'แผนที่', 'contact'])) {
            $settings = Setting::getByGroups(['contact'], 'th');
            $this->client->reply($replyToken, [$this->flex->contactInfoMessage($settings, $baseUrl.'/contact')]);

            return;
        }

        // ข้อความนอกเหนือจาก Keyword -> ตอบ Fallback พร้อม Cooldown Guard กันส่งซ้ำรัวๆ
        $cooldownKey = 'line_fallback_cd:'.($lineUser?->line_user_id ?? 'anon');
        if ($lineUser === null || Cache::add($cooldownKey, true, now()->addMinutes(self::FALLBACK_COOLDOWN_MINUTES))) {
            $this->client->reply($replyToken, [
                $this->flex->fallbackMessage(),
                $this->flex->quickMenuCard(),
            ]);
        }
    }

    private function handleImageSlipMessage(string $messageId, LineUser $lineUser, string $replyToken): void
    {
        $this->bookingService->releaseExpiredHoldsThrottled();

        $booking = Booking::query()
            ->where('line_user_id', $lineUser->id)
            ->whereIn('booking_status', [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED])
            ->whereIn('payment_status', [Booking::PAYMENT_UNPAID, Booking::PAYMENT_PARTIAL])
            ->orderByDesc('id')
            ->first();

        if (! $booking) {
            $this->client->reply($replyToken, [$this->flex->bookingEntryMessage($this->resolveLiffUrl(), $this->resolvePublicBaseUrl().'/rooms')]);

            return;
        }

        $content = $this->client->downloadContentBytes($messageId);
        if (! $content) {
            $this->client->reply($replyToken, [[
                'type' => 'text',
                'text' => '⚠️ ไม่สามารถดาวน์โหลดรูปภาพสลิปได้ กรุณาส่งใหม่อีกครั้งหรืออัปโหลดผ่านหน้าจองค่ะ',
                'quickReply' => $this->flex->quickReply(),
            ]]);

            return;
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'line_slip_');
        if ($tmpPath === false) {
            return;
        }

        try {
            if (file_put_contents($tmpPath, $content['bytes']) === false) {
                throw new \RuntimeException('Failed to write temporary slip file');
            }
            $ext = str_contains($content['mime'], 'png') ? 'png' : (str_contains($content['mime'], 'webp') ? 'webp' : 'jpg');
            $uploaded = new UploadedFile($tmpPath, "line-slip.{$ext}", $content['mime'], null, true);

            // ส่ง skip_line_push เพื่อใช้เฉพาะ Reply ฟรีแทนการส่ง Push ซ้ำซ้อน
            $payment = $this->paymentService->submitSlip($booking, $uploaded, [
                'method' => 'transfer',
                'skip_line_push' => true,
            ]);
            $this->client->reply($replyToken, [$this->flex->slipReceivedMessage($booking, $payment)]);
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?: 'ไม่สามารถใช้สลิปนี้ได้';
            $this->client->reply($replyToken, [[
                'type' => 'text',
                'text' => "⚠️ {$msg}",
                'quickReply' => $this->flex->quickReply(),
            ]]);
        } catch (Throwable $e) {
            Log::warning('LINE webhook slip processing failed', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);
            $this->client->reply($replyToken, [[
                'type' => 'text',
                'text' => '⚠️ เกิดข้อผิดพลาดระหว่างตรวจสลิป กรุณารอเจ้าหน้าที่ตรวจสอบสักครู่ค่ะ',
                'quickReply' => $this->flex->quickReply(),
            ]]);
        } finally {
            if (is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

    private function upsertLineUser(string $lineUserId, bool $refreshProfile): LineUser
    {
        $existing = LineUser::query()->select(['id', 'display_name'])->where('line_user_id', $lineUserId)->first();
        $displayName = null;
        $pictureUrl = null;

        if ($refreshProfile || ! $existing || $existing->display_name === null) {
            $profile = $this->client->getProfile($lineUserId);
            if ($profile) {
                $displayName = $profile['displayName'] ?? null;
                $pictureUrl = $profile['pictureUrl'] ?? null;
            }
        }

        return LineUser::upsertFromProfile(
            $lineUserId,
            $displayName,
            $pictureUrl,
            $refreshProfile ? true : null
        );
    }

    /**
     * @param  array<int, string>  $keywords
     */
    private function matchesAny(string $haystack, array $keywords): bool
    {
        foreach ($keywords as $word) {
            if (str_contains($haystack, mb_strtolower($word))) {
                return true;
            }
        }

        return false;
    }
}
