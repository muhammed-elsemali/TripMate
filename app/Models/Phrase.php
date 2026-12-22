<?php

namespace App\Models;

use App\Enums\PhraseCategory;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Model;

/**
 * A travel phrase. text_tr is what you say; text_ar / text_en are the meaning.
 * pronunciation_ar / pronunciation_en are APPROXIMATE helpers, not exact phonetics.
 */
class Phrase extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['category' => PhraseCategory::class, 'sort' => 'integer'];
    }

    /** The meaning in the app language (Turkish app → the English meaning, for learners). */
    public function meaning(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'ar' => $this->text_ar,
            default => $this->text_en,
        };
    }

    /** The pronunciation helper that fits the app language (Arabic letters for Arabic). */
    public function pronunciation(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? $this->pronunciation_ar : $this->pronunciation_en;
    }

    /** Text used by the search box: all three languages, simplified (see SearchText). */
    public function searchText(): string
    {
        return SearchText::normalize($this->text_tr.' '.$this->text_ar.' '.$this->text_en);
    }
}
