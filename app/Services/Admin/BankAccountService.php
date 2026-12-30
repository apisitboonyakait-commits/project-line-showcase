<?php

namespace App\Services\Admin;

use App\Models\BankAccount;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class BankAccountService
{
    public function __construct(private readonly ImageUploadService $uploader) {}

    /**
     * เพิ่มบัญชีรับโอนใหม่ (จำกัดสูงสุด 2 บัญชีเท่านั้น)
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $adminId, ?UploadedFile $logoFile = null): BankAccount
    {
        $logoPath = $logoFile ? $this->uploader->store($logoFile, 'banks') : null;

        try {
            return DB::transaction(function () use ($data, $adminId, $logoPath): BankAccount {
                $currentCount = BankAccount::query()->lockForUpdate()->count();
                if ($currentCount >= BankAccount::MAX_ACCOUNTS) {
                    throw ValidationException::withMessages([
                        'bank_name' => 'เพิ่มบัญชีรับโอนได้สูงสุด '.BankAccount::MAX_ACCOUNTS.' บัญชีเท่านั้น',
                    ]);
                }

                $bankCode = filled($data['bank_code'] ?? null) ? strtoupper(trim((string) $data['bank_code'])) : null;
                $isPromptpay = ! empty($data['is_promptpay']);
                $resolvedLogo = $logoPath ?? BankAccount::defaultLogoForCode($bankCode, $isPromptpay);

                $account = BankAccount::query()->create([
                    'bank_name' => trim((string) $data['bank_name']),
                    'bank_code' => $bankCode,
                    'logo_path' => $resolvedLogo,
                    'account_name_th' => trim((string) $data['account_name_th']),
                    'account_name_en' => filled($data['account_name_en'] ?? null) ? trim((string) $data['account_name_en']) : null,
                    'account_number' => trim((string) $data['account_number']),
                    'is_promptpay' => $isPromptpay,
                    'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
                    'sort_order' => $currentCount + 1,
                    'created_by' => $adminId,
                    'updated_by' => $adminId,
                ]);

                Log::info('Admin created hotel bank account', [
                    'admin_id' => $adminId,
                    'bank_account_id' => $account->id,
                    'bank_name' => $account->bank_name,
                ]);

                return $account;
            });
        } catch (\Throwable $e) {
            if ($logoPath !== null) {
                @unlink(public_path(ltrim($logoPath, '/')));
            }
            throw $e;
        }
    }

    /**
     * แก้ไขข้อมูลบัญชีรับโอน (ต้องผ่านการยืนยันรหัสผ่าน admin ก่อน)
     *
     * @param  array<string, mixed>  $data
     */
    public function update(BankAccount $account, array $data, int $adminId, ?UploadedFile $logoFile = null): BankAccount
    {
        $bankCode = filled($data['bank_code'] ?? null) ? strtoupper(trim((string) $data['bank_code'])) : null;
        $isPromptpay = ! empty($data['is_promptpay']);
        $logoPath = $logoFile
            ? $this->uploader->store($logoFile, 'banks')
            : ($account->logo_path ?: BankAccount::defaultLogoForCode($bankCode, $isPromptpay));

        $account->update([
            'bank_name' => trim((string) $data['bank_name']),
            'bank_code' => $bankCode,
            'logo_path' => $logoPath,
            'account_name_th' => trim((string) $data['account_name_th']),
            'account_name_en' => filled($data['account_name_en'] ?? null) ? trim((string) $data['account_name_en']) : null,
            'account_number' => trim((string) $data['account_number']),
            'is_promptpay' => $isPromptpay,
            'updated_by' => $adminId,
        ]);

        Log::info('Admin updated hotel bank account (re-authenticated)', [
            'admin_id' => $adminId,
            'bank_account_id' => $account->id,
        ]);

        return $account;
    }

    public function toggleActive(BankAccount $account, int $adminId): BankAccount
    {
        $account->update([
            'is_active' => ! $account->is_active,
            'updated_by' => $adminId,
        ]);

        Log::warning('Admin toggled hotel bank account status (re-authenticated)', [
            'admin_id' => $adminId,
            'bank_account_id' => $account->id,
            'is_active' => $account->is_active,
        ]);

        return $account;
    }

    public function delete(BankAccount $account, int $adminId): void
    {
        $account->update(['updated_by' => $adminId]);
        $account->delete();

        Log::warning('Admin soft-deleted hotel bank account (re-authenticated)', [
            'admin_id' => $adminId,
            'bank_account_id' => $account->id,
        ]);
    }
}
