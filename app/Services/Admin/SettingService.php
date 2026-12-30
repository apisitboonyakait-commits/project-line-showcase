<?php

namespace App\Services\Admin;

use App\Models\SeoPage;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SettingService
{
    public function __construct(private readonly ImageUploadService $uploader) {}

    /**
     * บันทึกค่าหน้าแรกจาก Visual Preview Modal พร้อมซิงก์ og_image หน้าแรก
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateVisual(array $validated, ?UploadedFile $image = null): Setting
    {
        $setting = Setting::query()->where('key', $validated['key'])->firstOrFail();

        if ($setting->type === 'image' && $image !== null) {
            $imagePath = $this->uploader->store($image, 'landing');
            $setting->update([
                'value_th' => $imagePath,
                'value_en' => $imagePath,
            ]);
        } else {
            $setting->update([
                'value_th' => $validated['value_th'] ?? $setting->value_th,
                'value_en' => $validated['value_en'] ?? $setting->value_en,
            ]);
        }

        Setting::clearCache();

        if ($setting->key === 'hero_image') {
            SeoPage::query()->where('path', '/')->update(['og_image' => $setting->value_th]);
        }

        return $setting;
    }

    /**
     * บันทึกข้อมูล SEO & ช่องทางติดต่อทั้งหมด พร้อมซิงก์ Meta หน้าแรกเข้า seo_pages
     *
     * @param  array<string, mixed>  $v
     */
    public function updateGeneral(array $v): void
    {
        $pairs = [
            'hotel_name' => ['group' => 'landing', 'type' => 'text', 'label' => 'ชื่อโรงแรม (Brand Name)', 'th' => $v['hotel_name_th'], 'en' => $v['hotel_name_en']],
            'seo_meta_title' => ['group' => 'seo', 'type' => 'text', 'label' => 'Meta Title หน้าแรก', 'th' => $v['seo_meta_title_th'], 'en' => $v['seo_meta_title_en'] ?? $v['seo_meta_title_th']],
            'seo_meta_description' => ['group' => 'seo', 'type' => 'text', 'label' => 'Meta Description หน้าแรก', 'th' => $v['seo_meta_description_th'], 'en' => $v['seo_meta_description_en'] ?? $v['seo_meta_description_th']],
            'contact_phone' => ['group' => 'contact', 'type' => 'text', 'label' => 'เบอร์โทรติดต่อ', 'th' => $v['contact_phone'] ?? '', 'en' => $v['contact_phone'] ?? ''],
            'contact_email' => ['group' => 'contact', 'type' => 'text', 'label' => 'อีเมลติดต่อ', 'th' => $v['contact_email'] ?? '', 'en' => $v['contact_email'] ?? ''],
            'contact_address' => ['group' => 'contact', 'type' => 'text', 'label' => 'ที่อยู่โรงแรม', 'th' => $v['contact_address_th'] ?? '', 'en' => $v['contact_address_en'] ?? ($v['contact_address_th'] ?? '')],
            'line_oa_url' => ['group' => 'contact', 'type' => 'url', 'label' => 'ลิงก์ LINE OA สำหรับจองห้องพัก', 'th' => $v['line_oa_url'] ?? '#', 'en' => $v['line_oa_url'] ?? '#'],
            'social_instagram' => ['group' => 'contact', 'type' => 'url', 'label' => 'ลิงก์ Instagram', 'th' => $v['social_instagram'] ?? '', 'en' => $v['social_instagram'] ?? ''],
            'social_facebook' => ['group' => 'contact', 'type' => 'url', 'label' => 'ลิงก์ Facebook', 'th' => $v['social_facebook'] ?? '', 'en' => $v['social_facebook'] ?? ''],
            'social_youtube' => ['group' => 'contact', 'type' => 'url', 'label' => 'ลิงก์ YouTube', 'th' => $v['social_youtube'] ?? '', 'en' => $v['social_youtube'] ?? ''],
        ];

        DB::transaction(function () use ($pairs, $v): void {
            $now = now();
            $rows = [];
            foreach ($pairs as $key => $row) {
                $rows[] = [
                    'key' => $key,
                    'group' => $row['group'],
                    'type' => $row['type'],
                    'label' => $row['label'],
                    'value_th' => $row['th'],
                    'value_en' => $row['en'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            Setting::query()->upsert($rows, ['key'], ['group', 'type', 'label', 'value_th', 'value_en', 'updated_at']);

            SeoPage::query()->updateOrCreate(
                ['path' => '/'],
                [
                    'page_type' => 'landing',
                    'page_label' => 'หน้าแรก (Landing Page)',
                    'meta_title' => $v['seo_meta_title_th'],
                    'meta_description' => $v['seo_meta_description_th'],
                    'is_indexable' => true,
                ]
            );
        });

        Setting::clearCache();
    }
}
