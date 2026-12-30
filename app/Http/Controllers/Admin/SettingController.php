<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGeneralSettingsRequest;
use App\Http\Requests\Admin\UpdateVisualSettingRequest;
use App\Models\Setting;
use App\Services\Admin\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(private readonly SettingService $settingService) {}

    public function visual(): View
    {
        return view('admin.settings.visual', [
            'settingsMap' => Setting::editableMap(),
        ]);
    }

    public function updateVisual(UpdateVisualSettingRequest $request): JsonResponse
    {
        $setting = $this->settingService->updateVisual(
            $request->validated(),
            $request->file('image')
        );

        return response()->json([
            'ok' => true,
            'setting' => [
                'key' => $setting->key,
                'type' => $setting->type,
                'label' => $setting->label,
                'value_th' => $setting->value_th,
                'value_en' => $setting->value_en,
            ],
        ]);
    }

    public function general(): View
    {
        return view('admin.settings.general', [
            'settingsMap' => Setting::editableMap(),
        ]);
    }

    public function updateGeneral(UpdateGeneralSettingsRequest $request): RedirectResponse
    {
        $this->settingService->updateGeneral($request->validated());

        return back()->with('status', 'บันทึกการตั้งค่าและซิงก์ค่า SEO หน้าแรกเรียบร้อยแล้ว');
    }
}
