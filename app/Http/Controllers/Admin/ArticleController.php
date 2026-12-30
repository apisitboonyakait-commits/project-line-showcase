<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveArticleRequest;
use App\Models\Article;
use App\Models\SeoPage;
use App\Services\Admin\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function __construct(private readonly ImageUploadService $uploader) {}

    public function create(): View
    {
        $article = new Article([
            'category' => 'Lifestyle',
            'reading_minutes' => 4,
            'published_at' => now()->toDateString(),
            'is_active' => true,
            'content' => [
                ['type' => 'paragraph', 'text' => ''],
            ],
        ]);

        return view('admin.content.articles.form', compact('article'));
    }

    public function store(SaveArticleRequest $request): RedirectResponse|JsonResponse
    {
        $article = Article::query()->create($this->buildPayload($request));
        $this->syncSeo($article);
        $message = "เพิ่มบทความ \"{$article->title}\" เรียบร้อยแล้ว";

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $article->id, 'message' => $message]);
        }

        return redirect()->route('admin.content.index', ['tab' => 'articles'])
            ->with('status', $message);
    }

    public function edit(Article $article): View
    {
        return view('admin.content.articles.form', compact('article'));
    }

    public function update(SaveArticleRequest $request, Article $article): RedirectResponse|JsonResponse
    {
        $article->update($this->buildPayload($request, $article->cover_image));
        $this->syncSeo($article);
        $message = "อัปเดตบทความ \"{$article->title}\" เรียบร้อยแล้ว";

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'id' => $article->id, 'message' => $message]);
        }

        return redirect()->route('admin.content.index', ['tab' => 'articles'])
            ->with('status', $message);
    }

    public function destroy(Request $request, Article $article): RedirectResponse|JsonResponse
    {
        $title = $article->title;
        $article->delete();
        $message = "ลบบทความ \"{$title}\" เรียบร้อยแล้ว";

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return redirect()->route('admin.content.index', ['tab' => 'articles'])
            ->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(SaveArticleRequest $request, ?string $currentCover = null): array
    {
        $v = $request->validated();

        $coverPath = ($v['cover_image_path'] ?? null) ?: $currentCover;
        if ($request->hasFile('cover_image_file')) {
            $coverPath = $this->uploader->store($request->file('cover_image_file'), 'articles');
        }

        $blocks = $this->parseBlocks((string) $v['content_blocks']);
        $blocksEn = $this->parseBlocks((string) ($v['content_blocks_en'] ?? ''));

        return [
            'title' => $v['title'],
            'title_en' => ($v['title_en'] ?? null) ?: null,
            'slug' => $v['slug'],
            'slug_en' => ($v['slug_en'] ?? null) ?: null,
            'category' => $v['category'],
            'excerpt' => ($v['excerpt'] ?? null) ?: null,
            'excerpt_en' => ($v['excerpt_en'] ?? null) ?: null,
            'content' => $blocks,
            'content_en' => count($blocksEn) > 0 ? $blocksEn : null,
            'cover_image' => $coverPath,
            'reading_minutes' => (int) $v['reading_minutes'],
            'published_at' => ($v['published_at'] ?? null) ?: now()->toDateString(),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($v['sort_order'] ?? 0),
        ];
    }

    /**
     * @return array<int, array{type: string, text: string}>
     */
    private function parseBlocks(string $rawJson): array
    {
        if (trim($rawJson) === '') {
            return [];
        }

        $decoded = json_decode($rawJson, true);

        return collect(is_array($decoded) ? $decoded : [])
            ->filter(fn ($b) => is_array($b) && in_array($b['type'] ?? '', ['heading', 'paragraph', 'quote'], true) && trim((string) ($b['text'] ?? '')) !== '')
            ->map(fn (array $b) => [
                'type' => $b['type'],
                'text' => trim((string) $b['text']),
            ])
            ->values()
            ->all();
    }

    private function syncSeo(Article $article): void
    {
        SeoPage::query()->updateOrCreate(
            ['path' => '/articles/'.$article->slug],
            [
                'page_type' => 'articles',
                'page_label' => 'บทความ: '.$article->title,
                'meta_title' => $article->title.' | Aurelia Cove',
                'meta_description' => $article->excerpt,
                'og_image' => $article->cover_image,
                'is_indexable' => (bool) $article->is_active,
            ]
        );
    }
}
