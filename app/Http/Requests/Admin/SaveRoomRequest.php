<?php

namespace App\Http\Requests\Admin;

use App\Models\Room;
use App\Services\Admin\ImageUploadService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRoomRequest extends FormRequest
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
        $roomId = $this->route('room')?->id;

        return [
            'name' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:140', 'alpha_dash', Rule::unique('rooms', 'slug')->ignore($roomId)],
            'slug_en' => ['nullable', 'string', 'max:140', 'alpha_dash', Rule::unique('rooms', 'slug_en')->ignore($roomId)],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'subtitle_en' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'price_per_night' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'compare_at_price' => ['nullable', 'numeric', 'gt:price_per_night', 'max:9999999'],
            'max_guests' => ['required', 'integer', 'min:1', 'max:20'],
            'bed_type' => ['required', 'string', 'max:80'],
            'bed_type_en' => ['nullable', 'string', 'max:80'],
            'size_sqm' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'amenities_text' => ['nullable', 'string', 'max:1000'],
            'amenities_en_text' => ['nullable', 'string', 'max:1000'],
            'existing_photos' => ['nullable', 'array', 'max:'.Room::MAX_GALLERY_IMAGES],
            'existing_photos.*' => ['nullable', 'string', 'max:500'],
            'photos' => ['nullable', 'array', 'max:'.Room::MAX_GALLERY_IMAGES],
            'photos.*' => ImageUploadService::validationRules(),
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
