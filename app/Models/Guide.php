<?php

namespace App\Models;

use App\Enums\TravelerType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A short guide for one audience (student / business / visitor), made of sourced items. */
class Guide extends Model
{
    public const LOCALES = ['ar', 'tr', 'en'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['audience' => TravelerType::class, 'sort' => 'integer'];
    }

    /** URLs use the slug: /guides/student */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function items(): HasMany
    {
        return $this->hasMany(GuideItem::class)->orderBy('position')->orderBy('id');
    }

    /** Text in the current language, falling back to English. */
    public function t(string $field, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return (string) ($this->{"{$field}_{$locale}"} ?: $this->{"{$field}_en"});
    }
}
