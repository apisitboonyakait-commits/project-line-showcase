<?php

namespace App\Models;

use App\Support\SchemaCheck;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    private const CACHE_KEY = 'aurelia.settings.all';

    private const MEMORY_KEY = 'aurelia.settings.mem';

    protected $fillable = [
        'key',
        'group',
        'type',
        'label',
        'value_th',
        'value_en',
    ];

    /**
     * ดึงค่าตั้งค่าตามกลุ่มและภาษาปัจจุบัน (รองรับ TH / EN และมี Cache)
     *
     * @param  array<int, string>  $groups
     * @return array<string, string|null>
     */
    public static function getByGroups(array $groups, ?string $locale = null): array
    {
        if (! SchemaCheck::hasTable('settings')) {
            return [];
        }

        $lang = ($locale ?? app()->getLocale()) === 'en' ? 'en' : 'th';
        $all = self::cachedAll();
        $result = [];

        foreach ($all as $item) {
            if (! in_array($item['group'], $groups, true)) {
                continue;
            }

            $val = $lang === 'en'
                ? ($item['value_en'] ?: $item['value_th'])
                : ($item['value_th'] ?: $item['value_en']);

            $result[$item['key']] = $val;
        }

        return $result;
    }

    /**
     * ดึงข้อมูลตั้งค่าแบบครบ 2 ภาษาสำหรับ Visual Editor Modal
     *
     * @return array<string, array{key: string, group: string, type: string, label: string, value_th: string|null, value_en: string|null}>
     */
    public static function editableMap(): array
    {
        if (! SchemaCheck::hasTable('settings')) {
            return [];
        }

        $map = [];
        foreach (self::cachedAll() as $item) {
            $map[$item['key']] = $item;
        }

        return $map;
    }

    public static function contactPhone(string $default = '09x-xxx-xxxx'): string
    {
        $contact = self::getByGroups(['contact'], 'th');
        $phone = trim((string) ($contact['contact_phone'] ?? ''));

        return $phone !== '' ? $phone : $default;
    }

    public static function clearCache(): void
    {
        app()->forgetInstance(self::MEMORY_KEY);
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<int, array{key: string, group: string, type: string, label: string, value_th: string|null, value_en: string|null}>
     */
    private static function cachedAll(): array
    {
        $load = fn (): array => Cache::rememberForever(self::CACHE_KEY, function (): array {
            return static::query()
                ->select(['key', 'group', 'type', 'label', 'value_th', 'value_en'])
                ->get()
                ->map(fn (self $s) => [
                    'key' => $s->key,
                    'group' => $s->group,
                    'type' => $s->type,
                    'label' => $s->label,
                    'value_th' => $s->value_th,
                    'value_en' => $s->value_en,
                ])
                ->all();
        });

        if (config('cache.default') === 'array') {
            return $load();
        }

        if (app()->bound(self::MEMORY_KEY)) {
            return app(self::MEMORY_KEY);
        }

        $data = $load();
        app()->instance(self::MEMORY_KEY, $data);

        return $data;
    }
}
