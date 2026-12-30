<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveAddonRequest;
use App\Models\Addon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AddonController extends Controller
{
    public function index(): View
    {
        $addons = Addon::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.addons.index', [
            'addons' => $addons,
            'iconOptions' => Addon::ICON_OPTIONS,
        ]);
    }

    public function store(SaveAddonRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] = (int) ($data['sort_order'] ?? ((int) Addon::query()->max('sort_order') + 1));

        $addon = Addon::query()->create($data);

        return back()->with('status', "เพิ่มบริการเสริม \"{$addon->name}\" เรียบร้อยแล้ว");
    }

    public function update(SaveAddonRequest $request, Addon $addon): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] = (int) ($data['sort_order'] ?? $addon->sort_order);

        $addon->update($data);

        return back()->with('status', "อัปเดตราคาและรายละเอียด \"{$addon->name}\" เรียบร้อยแล้ว");
    }

    public function toggle(Addon $addon): RedirectResponse
    {
        $addon->update(['is_active' => ! $addon->is_active]);
        $label = $addon->is_active ? 'เปิดใช้งาน' : 'ปิดชั่วคราว';

        return back()->with('status', "{$label} \"{$addon->name}\" เรียบร้อยแล้ว");
    }

    public function toggleLiff(Addon $addon): RedirectResponse
    {
        $addon->update(['show_on_liff' => ! $addon->show_on_liff]);
        $label = $addon->show_on_liff ? 'แสดงบน LINE LIFF แล้ว' : 'ซ่อนจาก LINE LIFF แล้ว';

        return back()->with('status', "อัปเดต \"{$addon->name}\": {$label}");
    }

    public function destroy(Addon $addon): RedirectResponse
    {
        $name = $addon->name;
        $addon->delete();

        return back()->with('status', "ลบบริการเสริม \"{$name}\" เรียบร้อยแล้ว");
    }
}
