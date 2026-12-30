<?php

namespace App\Http\Requests\Admin;

use App\Services\Admin\ImageUploadService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $articleId = $this->route('article')?->id;

        return [
            'title' => ['required', 'string', 'max:180'],
            'title_en' => ['nullable', 'string', 'max:180'],
            'slug' => ['required', 'string', 'max:140', 'alpha_dash', Rule::unique('articles', 'slug')->ignore($articleId)],
            'slug_en' => ['nullable', 'string', 'max:140', 'alpha_dash', Rule::unique('articles', 'slug_en')->ignore($articleId)],
            'category' => ['required', 'string', 'in:Lifestyle,Architecture,Culinary,Wellness'],
            'excerpt' => ['nullable', 'string', 'max:320'],
            'excerpt_en' => ['nullable', 'string', 'max:320'],
            'content_blocks' => ['required', 'json'],
            'content_blocks_en' => ['nullable', 'json'],
            'cover_image_path' => ['nullable', 'string', 'max:500'],
            'cover_image_file' => ['nullable', ...ImageUploadService::validationRules()],
            'reading_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
