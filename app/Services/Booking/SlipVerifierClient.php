<?php

namespace App\Services\Booking;

use Illuminate\Support\Facades\Http;
use Throwable;

class SlipVerifierClient
{
    /**
     * ส่งไบต์ภาพสลิปไปตรวจสอบเบื้องต้นกับ Python FastAPI Microservice
     * หากบริการยังไม่เปิดหรือเชื่อมต่อไม่ได้ จะ Fallback เป็น unavailable โดยไม่ทำให้การจองล่ม
     *
     * @param  array<int, array<string, mixed>>|null  $expectedAccounts
     */
    public function verify(string $absoluteFilePath, float $expectedAmount, ?array $expectedAccounts = null): SlipVerificationResult
    {
        $baseUrl = rtrim((string) config('services.slip_verifier.url', ''), '/');
        $token = (string) config('services.slip_verifier.token', '');
        $timeout = max(2, (int) config('services.slip_verifier.timeout', 10));

        if ($baseUrl === '' || ! is_file($absoluteFilePath)) {
            return SlipVerificationResult::unavailable();
        }

        if (app()->isProduction() && ($token === '' || $token === 'local-dev-secret')) {
            return SlipVerificationResult::unavailable('ยังไม่ได้ตั้งค่าโทเค็นระบบตรวจสลิปสำหรับ Production');
        }

        try {
            $contents = file_get_contents($absoluteFilePath);
            if ($contents === false) {
                return SlipVerificationResult::unavailable('ไม่สามารถอ่านไฟล์เพื่อส่งตรวจได้');
            }

            $payload = [
                'expected_amount' => number_format($expectedAmount, 2, '.', ''),
            ];
            if ($expectedAccounts !== null) {
                $payload['expected_accounts'] = json_encode($expectedAccounts, JSON_UNESCAPED_UNICODE);
            }

            $response = Http::timeout($timeout)
                ->withToken($token)
                ->acceptJson()
                ->attach('file', $contents, basename($absoluteFilePath))
                ->post($baseUrl.'/verify-slip', $payload);

            if (! $response->successful()) {
                return SlipVerificationResult::unavailable('ระบบตรวจสลิปอัตโนมัติไม่พร้อมใช้งานชั่วคราว (รหัส '.$response->status().') — ส่งเข้าคิวรอแอดมินตรวจมือ');
            }

            $data = $response->json();
            if (! is_array($data)) {
                return SlipVerificationResult::unavailable();
            }

            $isSlip = (bool) ($data['is_slip'] ?? false);
            $status = (string) ($data['status'] ?? ($isSlip ? 'verified' : 'rejected'));

            return new SlipVerificationResult(
                status: in_array($status, ['verified', 'suspect', 'rejected'], true) ? $status : ($isSlip ? 'verified' : 'rejected'),
                isSlip: $isSlip,
                amount: isset($data['amount']) && is_numeric($data['amount']) ? (float) $data['amount'] : null,
                transRef: filled($data['trans_ref'] ?? null) ? trim((string) $data['trans_ref']) : null,
                senderName: filled($data['sender_name'] ?? null) ? trim((string) $data['sender_name']) : null,
                senderBank: filled($data['sender_bank'] ?? null) ? trim((string) $data['sender_bank']) : null,
                receiverName: filled($data['receiver_name'] ?? null) ? trim((string) $data['receiver_name']) : null,
                receiverAccount: filled($data['receiver_account'] ?? null) ? trim((string) $data['receiver_account']) : null,
                transferredAt: filled($data['transferred_at'] ?? null) ? (string) $data['transferred_at'] : null,
                imagePhash: filled($data['image_phash'] ?? null) ? trim((string) $data['image_phash']) : null,
                confidence: isset($data['confidence']) && is_numeric($data['confidence']) ? (float) $data['confidence'] : null,
                note: filled($data['note'] ?? null) ? (string) $data['note'] : null,
                payload: $data,
            );
        } catch (Throwable) {
            return SlipVerificationResult::unavailable();
        }
    }
}
