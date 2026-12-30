<?php

namespace App\Models\Concerns;

trait HasLocalizedAttributes
{
    protected function localizedString(string $field, ?string $locale = null): ?string
    {
        $lang = $locale ?? app()->getLocale();
        $enField = $field.'_en';

        if ($lang === 'en' && filled($this->{$enField})) {
            return (string) $this->{$enField};
        }

        return $this->{$field};
    }

    /**
     * @return array<int, mixed>
     */
    protected function localizedArray(string $field, ?string $locale = null): array
    {
        $lang = $locale ?? app()->getLocale();
        $enField = $field.'_en';

        if ($lang === 'en' && is_array($this->{$enField}) && count($this->{$enField}) > 0) {
            return $this->{$enField};
        }

        return is_array($this->{$field}) ? $this->{$field} : [];
    }
}
