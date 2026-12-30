<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\GalleryCategory;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\View;

class ContentController extends Controller
{
    private const TABS = ['rooms', 'articles', 'gallery'];

    /**
     * หน้าจัดการเนื้อหา (ห้องพัก / บทความ / แกลเลอรี) พร้อม Modal แก้ไขและปุ่มดูตัวอย่างหน้าจริง
     */
    public function index(Request $request): View|JsonResponse
    {
        $requestedTab = (string) $request->query('tab', 'rooms');
        $tab = in_array($requestedTab, self::TABS, true) ? $requestedTab : 'rooms';
        $search = trim((string) $request->query('search', ''));

        if ($tab === 'rooms') {
            $this->authorizeAdmin('viewAny', Room::class);
        }

        $items = match ($tab) {
            'articles' => Article::query()
                ->select(['id', 'slug', 'slug_en', 'category', 'title', 'title_en', 'excerpt', 'excerpt_en', 'content', 'content_en', 'cover_image', 'reading_minutes', 'published_at', 'is_featured', 'is_active', 'sort_order'])
                ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                    ->where('title', 'like', '%'.$search.'%')
                    ->orWhere('title_en', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%')
                    ->orWhere('slug_en', 'like', '%'.$search.'%')))
                ->orderBy('sort_order')
                ->paginate(15)
                ->withQueryString(),
            'gallery' => GalleryCategory::query()
                ->select(['id', 'slug', 'name_th', 'name_en', 'is_active', 'sort_order'])
                ->with(['images' => fn ($q) => $q->select(['id', 'category_id', 'title', 'image_url', 'sort_order'])->orderBy('sort_order')->orderBy('id')])
                ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                    ->where('name_th', 'like', '%'.$search.'%')
                    ->orWhere('name_en', 'like', '%'.$search.'%')))
                ->orderBy('sort_order')
                ->paginate(15)
                ->withQueryString(),
            default => Room::query()
                ->select(['id', 'slug', 'slug_en', 'name', 'name_en', 'subtitle', 'subtitle_en', 'description', 'description_en', 'price_per_night', 'compare_at_price', 'max_guests', 'bed_type', 'bed_type_en', 'size_sqm', 'image_url', 'gallery_images', 'amenities', 'amenities_en', 'is_featured', 'is_active', 'sort_order'])
                ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('name_en', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%')
                    ->orWhere('slug_en', 'like', '%'.$search.'%')))
                ->orderBy('sort_order')
                ->paginate(15)
                ->withQueryString(),
        };

        $viewData = compact('tab', 'search', 'items');

        if ($request->ajax() || $request->expectsJson()) {
            $html = Blade::render(
                '<x-admin.content-table :tab="$tab" :items="$items" />',
                $viewData
            );

            return response()->json(['html' => $html, 'tab' => $tab]);
        }

        return view('admin.content.index', $viewData);
    }
}
