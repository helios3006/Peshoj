<?php

namespace App\Models\Concerns;

/**
 * Shared "prefer the English column, fall back to Albanian" pattern for
 * models with `{field}` / `{field}_en` translation column pairs (Category,
 * Store, and the plain description column on Product — Product's AI-title
 * chains have extra fallback tiers of their own and stay bespoke).
 */
trait HasLocalizedFields
{
    protected function isEnglish(): bool
    {
        return app()->getLocale() === 'en';
    }

    /**
     * @param  string  $field  Base column name; its English counterpart is
     *                         assumed to live in "{$field}_en".
     */
    protected function localized(string $field): ?string
    {
        if ($this->isEnglish()) {
            $english = $this->{$field.'_en'};
            if (filled($english)) {
                return $english;
            }
        }

        return $this->{$field};
    }
}
