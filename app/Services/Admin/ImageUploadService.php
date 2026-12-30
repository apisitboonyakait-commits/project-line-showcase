<?php

namespace App\Services\Admin;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ImageUploadService
{
    public const MAX_KB = 5120; // 5MB

    /**
     * ชนิด MIME ที่อนุญาตและนามสกุลไฟล์มาตรฐานที่แมปจาก MIME จริง (ไม่รับ GIF/SVG/ไฟล์อื่น)
     *
     * @var array<string, string>
     */
    public const ALLOWED_MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * กฎ Laravel Validation มาตรฐานสำหรับอัปโหลดรูปภาพ (JPG / PNG / WEBP ไม่เกิน 5MB)
     *
     * @return list<string>
     */
    public static function validationRules(): array
    {
        return [
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'mimetypes:image/jpeg,image/png,image/webp',
            'extensions:jpg,jpeg,png,webp',
            'max:'.self::MAX_KB,
        ];
    }

    /**
     * บันทึกไฟล์รูปภาพที่ผ่านการ Validate แล้วลง public/uploads/{folder} ด้วยชื่อสุ่ม UUID
     * โดยกำหนดนามสกุลจาก MIME จริงของไฟล์เพื่อป้องกันการปลอมนามสกุล
     */
    public function store(UploadedFile $file, string $folder): string
    {
        $mime = (string) $file->getMimeType();
        $extension = self::ALLOWED_MIME_MAP[$mime] ?? null;

        if ($extension === null) {
            throw new InvalidArgumentException('อนุญาตเฉพาะไฟล์รูปภาพ JPG, PNG หรือ WEBP เท่านั้น');
        }

        $cleanFolder = trim($folder, '/');
        $directory = public_path('uploads/'.$cleanFolder);
        File::ensureDirectoryExists($directory);

        $filename = Str::uuid()->toString().'.'.$extension;
        $file->move($directory, $filename);

        return '/uploads/'.$cleanFolder.'/'.$filename;
    }
}
