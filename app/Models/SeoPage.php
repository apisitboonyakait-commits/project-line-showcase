<?php

namespace App\Models;

use App\Support\SchemaCheck;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeoPage extends Model
{
    protected $table = 'seo_pages';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'path',
        'page_type',
        'page_label',
        'meta_title',
        'meta_description',
        'og_image',
        'is_indexable',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_indexable' => 'boolean',
        ];
    }

    public function dailyStats(): HasMany
    {
        return $this->hasMany(SeoDailyStat::class, 'seo_page_id');
    }

    /**
     * ค้นหาค่า Meta SEO ของ Path ปัจจุบันแบบปลอดภัยหากยังไม่มีตารางใน DB
     */
    public static function findByNormalizedPath(string $path): ?self
    {
        if (! SchemaCheck::hasTable('seo_pages')) {
            return null;
        }

        return static::query()
            ->select(['id', 'path', 'meta_title', 'meta_description', 'og_image', 'is_indexable'])
            ->where('path', $path)
            ->first();
    }

    /**
     * ประเมินความสมบูรณ์ของ Meta SEO และระบุรายการที่ยังขาดสำหรับแสดงผลในหน้า Analytics
     *
     * @return array{status: string, label: string, issues: list<string>}
     */
    public function healthSummary(): array
    {
        $titleLen = mb_strlen(trim((string) $this->meta_title));
        $descLen = mb_strlen(trim((string) $this->meta_description));
        $hasOgImage = trim((string) $this->og_image) !== '';
        $issues = [];

        if ($titleLen === 0) {
            $issues[] = 'ขาด Meta Title';
        } elseif ($titleLen < 20 || $titleLen > 65) {
            $issues[] = $titleLen < 20 ? 'Meta Title สั้นไป' : 'Meta Title ยาวเกิน 65 ตัว';
        }

        if ($descLen === 0) {
            $issues[] = 'ขาด Meta Description';
        } elseif ($descLen < 50 || $descLen > 165) {
            $issues[] = $descLen < 50 ? 'Meta Description สั้นไป' : 'Meta Description ยาวเกิน 165 ตัว';
        }

        if (! $hasOgImage) {
            $issues[] = 'ขาดภาพ OG (แชร์ลิงก์)';
        }

        if ($this->is_indexable === false) {
            $issues[] = 'ปิด Index (noindex)';
        }

        if ($titleLen === 0 || $descLen === 0) {
            return ['status' => 'missing', 'label' => 'ขาด SEO', 'issues' => $issues];
        }

        if ($issues !== []) {
            return ['status' => 'warn', 'label' => 'ควรปรับปรุง', 'issues' => $issues];
        }

        return ['status' => 'good', 'label' => 'สมบูรณ์', 'issues' => []];
    }
}
