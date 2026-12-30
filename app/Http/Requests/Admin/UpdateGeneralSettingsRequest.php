<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGeneralSettingsRequest extends FormRequest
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
        return [
            'hotel_name_th' => ['required', 'string', 'max:120'],
            'hotel_name_en' => ['required', 'string', 'max:120'],
            'seo_meta_title_th' => ['required', 'string', 'max:160'],
            'seo_meta_title_en' => ['nullable', 'string', 'max:160'],
            'seo_meta_description_th' => ['required', 'string', 'max:320'],
            'seo_meta_description_en' => ['nullable', 'string', 'max:320'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'contact_email' => ['nullable', 'email', 'max:120'],
            'contact_address_th' => ['nullable', 'string', 'max:300'],
            'contact_address_en' => ['nullable', 'string', 'max:300'],
            'line_oa_url' => ['nullable', 'url:http,https', 'max:255'],
            'social_instagram' => ['nullable', 'url:http,https', 'max:255'],
            'social_facebook' => ['nullable', 'url:http,https', 'max:255'],
            'social_youtube' => ['nullable', 'url:http,https', 'max:255'],
        ];
    }
}
