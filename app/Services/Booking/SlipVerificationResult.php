<?php

namespace App\Services\Booking;

final readonly class SlipVerificationResult
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $status,
        public bool $isSlip,
        public ?float $amount = null,
        public ?string $transRef = null,
        public ?string $senderName = null,
        public ?string $senderBank = null,
        public ?string $receiverName = null,
        public ?string $receiverAccount = null,
        public ?string $transferredAt = null,
        public ?string $imagePhash = null,
        public ?float $confidence = null,
        public ?string $note = null,
        public array $payload = [],
    ) {}

    public static function unavailable(string $reason = 'ระบบตรวจสลิปอัตโนมัติยังไม่พร้อมใช้งาน — ส่งเข้าคิวรอแอดมินตรวจมือ'): self
    {
        return new self(
            status: 'unavailable',
            isSlip: true,
            note: $reason,
            payload: ['fallback' => true, 'reason' => $reason],
        );
    }
}
