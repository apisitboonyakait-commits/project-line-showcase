<?php

namespace App\Models;

use App\Support\AssetUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BankAccount extends Model
{
    use SoftDeletes;

    public const MAX_ACCOUNTS = 2;

    protected $fillable = [
        'bank_name',
        'bank_code',
        'logo_path',
        'account_name_th',
        'account_name_en',
        'account_number',
        'is_promptpay',
        'is_active',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_promptpay' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function defaultLogoForCode(?string $bankCode, bool $isPromptpay = false): ?string
    {
        if ($isPromptpay) {
            return '/images/banks/promptpay.svg';
        }

        return match (strtoupper(trim((string) $bankCode))) {
            'SCB' => '/images/banks/scb.svg',
            'KBANK' => '/images/banks/kbank.svg',
            'PROMPTPAY' => '/images/banks/promptpay.svg',
            default => null,
        };
    }

    public function resolveLogoUrl(): ?string
    {
        $url = AssetUrl::resolve($this->logo_path ?: self::defaultLogoForCode($this->bank_code, (bool) $this->is_promptpay));

        return $url !== '' ? $url : null;
    }

    /**
     * คืนเฉพาะตัวเลขของเลขบัญชี (ตัดขีดและช่องว่าง) เพื่อใช้เทียบเลขท้ายกับสลิป
     */
    public function digitsOnly(): string
    {
        return preg_replace('/\D+/', '', (string) $this->account_number) ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    public function toVerifierPayload(): array
    {
        return [
            'bank_name' => $this->bank_name,
            'bank_code' => $this->bank_code,
            'account_name_th' => $this->account_name_th,
            'account_name_en' => $this->account_name_en,
            'account_number' => $this->account_number,
            'account_digits' => $this->digitsOnly(),
            'is_promptpay' => $this->is_promptpay,
        ];
    }
}
