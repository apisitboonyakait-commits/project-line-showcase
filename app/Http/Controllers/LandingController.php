<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\Article;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Models\Room;
use App\Models\Setting;
use App\Support\SchemaCheck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LandingController extends Controller
{
    private const SETTING_GROUPS = ['landing', 'seo', 'contact'];

    private const ROOM_LIST_COLUMNS = [
        'id', 'slug', 'slug_en', 'name', 'name_en', 'subtitle', 'subtitle_en',
        'price_per_night', 'compare_at_price', 'max_guests',
        'bed_type', 'bed_type_en', 'size_sqm', 'image_url',
    ];

    public function switchLocale(string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);
        session(['locale' => $locale]);

        return redirect()->back();
    }

    public function home(): View
    {
        $settings = Setting::getByGroups(self::SETTING_GROUPS);

        $featuredRooms = SchemaCheck::hasTable('rooms')
            ? Room::query()
                ->select(self::ROOM_LIST_COLUMNS)
                ->active()
                ->featured()
                ->orderBy('sort_order')
                ->limit(3)
                ->get()
            : collect();

        return view('landing.home', compact('settings', 'featuredRooms'));
    }

    public function rooms(Request $request): View
    {
        $validated = $request->validate([
            'guests' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $settings = Setting::getByGroups(self::SETTING_GROUPS);
        $guests = $validated['guests'] ?? null;

        $rooms = SchemaCheck::hasTable('rooms')
            ? Room::query()
                ->select(self::ROOM_LIST_COLUMNS)
                ->active()
                ->when($guests, fn ($query) => $query->where('max_guests', '>=', (int) $guests))
                ->orderBy('sort_order')
                ->get()
            : collect();

        return view('landing.rooms.index', [
            'settings' => $settings,
            'rooms' => $rooms,
            'activeGuests' => $guests,
        ]);
    }

    public function roomShow(string $slug): View
    {
        abort_unless(SchemaCheck::hasTable('rooms'), 404);

        $settings = Setting::getByGroups(self::SETTING_GROUPS);

        $room = Room::query()
            ->active()
            ->where(fn ($query) => $query->where('slug', $slug)->orWhere('slug_en', $slug))
            ->firstOrFail();

        return view('landing.rooms.show', compact('settings', 'room'));
    }

    public function gallery(Request $request): View
    {
        $settings = Setting::getByGroups(self::SETTING_GROUPS);
        $activeCategorySlug = trim((string) $request->query('category', ''));

        if (! SchemaCheck::hasTable('gallery_categories') || ! SchemaCheck::hasTable('gallery_images')) {
            return view('landing.gallery', [
                'settings' => $settings,
                'categories' => collect(),
                'images' => collect(),
                'selectedCategory' => null,
                'totalCount' => 0,
            ]);
        }

        $categories = GalleryCategory::query()
            ->select(['id', 'slug', 'name_th', 'name_en', 'sort_order'])
            ->active()
            ->withCount(['images as active_images_count' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $totalCount = (int) $categories->sum('active_images_count');
        $selectedCategory = $activeCategorySlug !== ''
            ? $categories->firstWhere('slug', $activeCategorySlug)
            : null;
        $categoriesById = $categories->keyBy('id');

        $images = $categories->isEmpty()
            ? collect()
            : GalleryImage::query()
                ->select(['id', 'category_id', 'title', 'image_url', 'sort_order'])
                ->active()
                ->when(
                    $selectedCategory,
                    fn ($query) => $query->where('category_id', $selectedCategory->id),
                    fn ($query) => $query->whereIn('category_id', $categoriesById->keys()->all())
                )
                ->orderBy('sort_order')
                ->get()
                ->each(fn (GalleryImage $img) => $img->setRelation('category', $categoriesById->get($img->category_id)));

        return view('landing.gallery', compact('settings', 'categories', 'images', 'selectedCategory', 'totalCount'));
    }

    public function articles(): View
    {
        $settings = Setting::getByGroups(self::SETTING_GROUPS);

        $articles = SchemaCheck::hasTable('articles')
            ? Article::query()
                ->select(['id', 'slug', 'slug_en', 'category', 'title', 'title_en', 'excerpt', 'excerpt_en', 'cover_image', 'reading_minutes', 'published_at', 'is_featured'])
                ->active()
                ->orderBy('sort_order')
                ->get()
            : collect();

        return view('landing.articles.index', compact('settings', 'articles'));
    }

    public function articleShow(string $slug): View
    {
        abort_unless(SchemaCheck::hasTable('articles'), 404);

        $settings = Setting::getByGroups(self::SETTING_GROUPS);

        $article = Article::query()
            ->active()
            ->where(fn ($query) => $query->where('slug', $slug)->orWhere('slug_en', $slug))
            ->firstOrFail();

        $relatedArticles = Article::query()
            ->select(['id', 'slug', 'slug_en', 'category', 'title', 'title_en', 'excerpt', 'excerpt_en', 'cover_image', 'reading_minutes', 'published_at'])
            ->active()
            ->where('id', '!=', $article->id)
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        return view('landing.articles.show', compact('settings', 'article', 'relatedArticles'));
    }

    public function contact(): View
    {
        $settings = Setting::getByGroups(self::SETTING_GROUPS);

        return view('landing.contact', compact('settings'));
    }

    public function sitemap(): Response
    {
        $rooms = SchemaCheck::hasTable('rooms')
            ? Room::query()
                ->select(['slug', 'updated_at'])
                ->active()
                ->orderBy('sort_order')
                ->get()
            : collect();

        $articles = SchemaCheck::hasTable('articles')
            ? Article::query()
                ->select(['slug', 'updated_at'])
                ->active()
                ->orderBy('sort_order')
                ->get()
            : collect();

        return response()
            ->view('landing.sitemap', compact('rooms', 'articles'))
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
