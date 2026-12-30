<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveGalleryRequest;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Services\Admin\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __construct(private readonly ImageUploadService $uploader) {}

    public function create(): View
    {
        $category = new GalleryCategory(['is_active' => true, 'sort_order' => 0]);

        return view('admin.content.gallery.form', compact('category'));
    }

    public function store(SaveGalleryRequest $request): RedirectResponse|JsonResponse
    {
        $v = $request->validated();

        $category = DB::transaction(function () use ($request, $v): GalleryCategory {
            $cat = GalleryCategory::query()->create($this->categoryPayload($request, $v));
            $this->attachUploadedImages($request, $cat, $v['image_title'] ?? null);

            return $cat;
        });

        return $this->respondAction(
            $request,
            "สร้างหมวดหมู่ \"{$category->name_th}\" และอัปโหลดรูปภาพเรียบร้อยแล้ว",
            ['id' => $category->id],
            'admin.content.index',
            ['tab' => 'gallery'],
        );
    }

    public function edit(GalleryCategory $galleryCategory): View
    {
        $galleryCategory->load(['images' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')]);

        return view('admin.content.gallery.form', ['category' => $galleryCategory]);
    }

    public function update(SaveGalleryRequest $request, GalleryCategory $galleryCategory): RedirectResponse|JsonResponse
    {
        $v = $request->validated();

        DB::transaction(function () use ($request, $v, $galleryCategory): void {
            $galleryCategory->update($this->categoryPayload($request, $v));
            $this->attachUploadedImages($request, $galleryCategory, $v['image_title'] ?? null);
        });

        return $this->respondAction(
            $request,
            "อัปเดตหมวดหมู่ \"{$galleryCategory->name_th}\" เรียบร้อยแล้ว",
            ['id' => $galleryCategory->id],
        );
    }

    public function destroy(Request $request, GalleryCategory $galleryCategory): RedirectResponse|JsonResponse
    {
        $name = $galleryCategory->name_th;
        $galleryCategory->delete();

        return $this->respondAction(
            $request,
            "ลบหมวดหมู่ \"{$name}\" และรูปภาพในหมวดเรียบร้อยแล้ว",
            [],
            'admin.content.index',
            ['tab' => 'gallery'],
        );
    }

    public function destroyImage(Request $request, GalleryImage $galleryImage): RedirectResponse|JsonResponse
    {
        $galleryImage->delete();

        return $this->respondAction($request, 'ลบรูปภาพออกจากหมวดหมู่เรียบร้อยแล้ว');
    }

    /**
     * @param  array<string, mixed>  $v
     * @return array<string, mixed>
     */
    private function categoryPayload(SaveGalleryRequest $request, array $v): array
    {
        return [
            'name_th' => $v['name_th'],
            'name_en' => $v['name_en'],
            'slug' => $v['slug'],
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($v['sort_order'] ?? 0),
        ];
    }

    private function attachUploadedImages(SaveGalleryRequest $request, GalleryCategory $category, ?string $title): void
    {
        $files = $request->file('images', []);
        if ($files === []) {
            return;
        }

        $nextOrder = (int) ($category->images()->max('sort_order') ?? 0);

        foreach ($files as $file) {
            $nextOrder++;
            $path = $this->uploader->store($file, 'gallery/'.$category->slug);

            $category->images()->create([
                'title' => $title ?: $category->name_th,
                'image_url' => $path,
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => $nextOrder,
            ]);
        }
    }
}
