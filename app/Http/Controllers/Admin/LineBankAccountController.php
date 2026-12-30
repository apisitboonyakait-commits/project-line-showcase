<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConfirmAdminPasswordRequest;
use App\Http\Requests\Admin\StoreBankAccountRequest;
use App\Http\Requests\Admin\UpdateBankAccountRequest;
use App\Models\BankAccount;
use App\Services\Admin\BankAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LineBankAccountController extends Controller
{
    public function __construct(private readonly BankAccountService $service) {}

    public function index(): View
    {
        $accounts = BankAccount::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $activeCount = $accounts->where('is_active', true)->count();
        $canAddMore = $accounts->count() < BankAccount::MAX_ACCOUNTS;

        return view('admin.line.accounts', [
            'accounts' => $accounts,
            'activeCount' => $activeCount,
            'canAddMore' => $canAddMore,
            'maxAccounts' => BankAccount::MAX_ACCOUNTS,
        ]);
    }

    public function store(StoreBankAccountRequest $request): RedirectResponse|JsonResponse
    {
        $account = $this->service->create($request->validated(), (int) auth('admin')->id(), $request->file('logo'));

        return $this->respondAction(
            $request,
            'เพิ่มบัญชีรับโอนเรียบร้อยแล้ว',
            ['account' => $this->formatAccount($account)],
        );
    }

    public function update(UpdateBankAccountRequest $request, BankAccount $bankAccount): RedirectResponse|JsonResponse
    {
        $updated = $this->service->update($bankAccount, $request->validated(), (int) auth('admin')->id(), $request->file('logo'));

        return $this->respondAction(
            $request,
            'อัปเดตบัญชีรับโอนเรียบร้อยแล้ว',
            ['account' => $this->formatAccount($updated)],
        );
    }

    public function toggle(ConfirmAdminPasswordRequest $request, BankAccount $bankAccount): RedirectResponse|JsonResponse
    {
        $updated = $this->service->toggleActive($bankAccount, (int) auth('admin')->id());
        $label = $updated->is_active ? 'เปิดใช้งานบัญชีแล้ว' : 'ปิดใช้งานบัญชีแล้ว';

        return $this->respondAction(
            $request,
            $label,
            ['is_active' => (bool) $updated->is_active],
        );
    }

    public function destroy(ConfirmAdminPasswordRequest $request, BankAccount $bankAccount): RedirectResponse|JsonResponse
    {
        $this->service->delete($bankAccount, (int) auth('admin')->id());

        return $this->respondAction($request, 'ลบบัญชีรับโอนออกจากระบบแล้ว');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatAccount(BankAccount $account): array
    {
        return [
            'id' => $account->id,
            'bank_name' => $account->bank_name,
            'bank_code' => $account->bank_code,
            'logo_url' => $account->resolveLogoUrl(),
            'account_name_th' => $account->account_name_th,
            'account_name_en' => $account->account_name_en,
            'account_number' => $account->account_number,
            'is_promptpay' => (bool) $account->is_promptpay,
            'is_active' => (bool) $account->is_active,
            'sort_order' => (int) $account->sort_order,
        ];
    }
}
