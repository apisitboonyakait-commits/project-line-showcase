<?php

namespace App\Services\Line;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class LineClientService
{
    private const API_BASE = 'https://api.line.me';

    private const DATA_API_BASE = 'https://api-data.line.me';

    private const MAX_CONTENT_BYTES = 5 * 1024 * 1024;

    private function channelToken(): string
    {
        return (string) config('services.line.channel_access_token', '');
    }

    private function botHttp(int $timeout = 10): PendingRequest
    {
        return Http::connectTimeout(3)
            ->timeout($timeout)
            ->withToken($this->channelToken());
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     */
    public function reply(string $replyToken, array $messages): bool
    {
        if ($this->channelToken() === '' || $replyToken === '' || $messages === []) {
            return false;
        }

        try {
            $res = $this->botHttp(10)
                ->acceptJson()
                ->post(self::API_BASE.'/v2/bot/message/reply', [
                    'replyToken' => $replyToken,
                    'messages' => array_slice($messages, 0, 5),
                ]);

            if (! $res->successful()) {
                Log::warning('LINE reply failed', ['status' => $res->status(), 'body' => $res->body()]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('LINE reply exception', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * ส่งข้อความ Push พร้อมคืนรายละเอียดสำหรับบันทึกลง line_notification_logs
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @return array{ok: bool, error: string|null}
     */
    public function pushWithResult(string $lineUserId, array $messages): array
    {
        if ($this->channelToken() === '') {
            return ['ok' => false, 'error' => 'ยังไม่ได้ตั้งค่า LINE_CHANNEL_ACCESS_TOKEN'];
        }
        if ($lineUserId === '' || $messages === []) {
            return ['ok' => false, 'error' => 'ข้อมูลปลายทางหรือข้อความว่าง'];
        }

        try {
            $res = $this->botHttp(10)
                ->acceptJson()
                ->post(self::API_BASE.'/v2/bot/message/push', [
                    'to' => $lineUserId,
                    'messages' => array_slice($messages, 0, 5),
                ]);

            if (! $res->successful()) {
                $err = 'HTTP '.$res->status().': '.mb_substr((string) $res->body(), 0, 180);
                Log::warning('LINE push failed', ['status' => $res->status(), 'to' => $lineUserId]);

                return ['ok' => false, 'error' => $err];
            }

            return ['ok' => true, 'error' => null];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => mb_substr($e->getMessage(), 0, 220)];
        }
    }

    /**
     * @return array{displayName?: string, pictureUrl?: string}|null
     */
    public function getProfile(string $lineUserId): ?array
    {
        if ($this->channelToken() === '' || $lineUserId === '') {
            return null;
        }

        try {
            $res = $this->botHttp(8)
                ->acceptJson()
                ->get(self::API_BASE.'/v2/bot/profile/'.rawurlencode($lineUserId));

            return $res->successful() && is_array($res->json()) ? $res->json() : null;
        } catch (Throwable $e) {
            Log::warning('LINE profile fetch failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * ดาวน์โหลดไบต์รูปภาพจาก LINE Content API (จำกัดเฉพาะ image/* ไม่เกิน 5MB)
     *
     * @return array{bytes: string, mime: string}|null
     */
    public function downloadContentBytes(string $messageId): ?array
    {
        if ($this->channelToken() === '' || $messageId === '') {
            return null;
        }

        try {
            $res = $this->botHttp(15)
                ->get(self::DATA_API_BASE.'/v2/bot/message/'.rawurlencode($messageId).'/content');

            if (! $res->successful()) {
                return null;
            }

            $mime = strtolower(trim(explode(';', (string) $res->header('Content-Type', 'image/jpeg'), 2)[0]));
            $contentLength = (int) $res->header('Content-Length', '0');
            if (! str_starts_with($mime, 'image/') || $contentLength > self::MAX_CONTENT_BYTES) {
                return null;
            }

            $bytes = $res->body();
            if ($bytes === '' || strlen($bytes) > self::MAX_CONTENT_BYTES) {
                return null;
            }

            return [
                'bytes' => $bytes,
                'mime' => $mime,
            ];
        } catch (Throwable $e) {
            Log::warning('LINE content download failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * ตรวจสอบ LIFF ID Token ฝั่ง Server กับ LINE OAuth (ห้ามเชื่อ line_user_id เปล่าจาก Client)
     *
     * @return array<string, mixed>|null
     */
    public function verifyLiffIdToken(string $idToken): ?array
    {
        $loginChannelId = trim((string) config('services.line.login_channel_id', ''));
        if ($loginChannelId === '') {
            $liffId = trim((string) config('services.line.liff_id', ''));
            if (str_contains($liffId, '-')) {
                $loginChannelId = trim(explode('-', $liffId, 2)[0]);
            }
        }
        if ($loginChannelId === '') {
            $loginChannelId = trim((string) config('services.line.channel_id', ''));
        }

        if ($loginChannelId === '' || trim($idToken) === '') {
            return null;
        }

        try {
            $res = Http::connectTimeout(3)
                ->asForm()
                ->timeout(8)
                ->post(self::API_BASE.'/oauth2/v2.1/verify', [
                    'id_token' => $idToken,
                    'client_id' => $loginChannelId,
                ]);

            if (! $res->successful()) {
                Log::warning('LINE ID token verify rejected', ['status' => $res->status()]);

                return null;
            }

            $data = $res->json();

            return is_array($data) && ! empty($data['sub']) ? $data : null;
        } catch (Throwable $e) {
            Log::warning('LINE ID token verify exception', ['error' => $e->getMessage()]);

            return null;
        }
    }
}
