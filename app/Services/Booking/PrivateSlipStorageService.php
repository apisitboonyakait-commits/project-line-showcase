<?php

namespace App\Services\Booking;

use App\Services\Admin\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PrivateSlipStorageService
{
    /**
     * คำนวณ SHA-256 จากไบต์จริงของไฟล์ (ไม่พึ่งชื่อไฟล์) เพื่อกันอัปโหลดซ้ำ
     */
    public function computeSha256(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        if (! $realPath || ! is_file($realPath)) {
            throw new InvalidArgumentException('ไม่สามารถอ่านไฟล์สลิปได้');
        }

        return hash_file('sha256', $realPath);
    }

    /**
     * บันทึกไฟล์สลิปลง Private Storage (storage/app/private/slips/YYYY-MM/<uuid>.<ext>)
     * ห้ามวางใน public/ เพื่อป้องกันการเข้าถึงโดยตรงจากบุคคลภายนอก
     */
    public function store(UploadedFile $file): string
    {
        return $this->storeIn($file, 'slips');
    }

    /**
     * บันทึกไฟล์รูปภาพลงไดเรกทอรีส่วนตัวที่กำหนด (เช่น slips หรือ damages)
     */
    public function storeIn(UploadedFile $file, string $directory = 'slips'): string
    {
        $mime = (string) $file->getMimeType();
        $extension = ImageUploadService::ALLOWED_MIME_MAP[$mime] ?? null;

        if ($extension === null) {
            throw new InvalidArgumentException('อนุญาตเฉพาะไฟล์รูปภาพ JPG, PNG หรือ WEBP เท่านั้น');
        }

        $safeDir = trim(str_replace(['\\', '..'], ['/', ''], $directory), '/');
        if (! in_array($safeDir, ['slips', 'damages'], true)) {
            throw new InvalidArgumentException('Invalid private storage directory');
        }

        $subDir = $safeDir.'/'.now()->format('Y-m');
        $baseDir = storage_path('app/private/'.$subDir);
        File::ensureDirectoryExists($baseDir);

        $filename = Str::uuid()->toString().'.'.$extension;
        $file->move($baseDir, $filename);

        return $subDir.'/'.$filename;
    }

    /**
     * แปลง Relative Path เป็น Absolute Path พร้อมป้องกัน Path Traversal
     */
    public function absolutePath(string $relativePath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        $allowedPrefix = str_starts_with($clean, 'slips/') || str_starts_with($clean, 'damages/');
        if (! $allowedPrefix || str_contains($clean, '..')) {
            return null;
        }

        $root = realpath(storage_path('app/private'));
        $full = realpath(storage_path('app/private/'.$clean));

        if (! $root || ! $full || ! str_starts_with($full, $root.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return is_file($full) ? $full : null;
    }

    public function fileResponse(?string $relativePath): BinaryFileResponse
    {
        abort_if(! $relativePath, 404);
        $fullPath = $this->absolutePath($relativePath);
        abort_if(! $fullPath, 404);

        return response()->file($fullPath, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ])->setPrivate();
    }

    public function delete(?string $relativePath): void
    {
        if (! $relativePath) {
            return;
        }

        $full = $this->absolutePath($relativePath);
        if ($full) {
            @unlink($full);
        }
    }
}
