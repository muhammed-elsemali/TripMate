<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One short point in a guide. source_name + source_url say where the fact comes from;
 * verified_at = the day someone read that source; needs_check = not confirmed yet.
 */
class GuideItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'verified_at' => 'date', 'needs_check' => 'boolean'];
    }

    public function guide(): BelongsTo
    {
        return $this->belongsTo(Guide::class);
    }

    public function t(string $field, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return (string) ($this->{"{$field}_{$locale}"} ?: $this->{"{$field}_en"});
    }

    /** A source link that leaves TripMate (shown with ↗ and opened in a new tab). */
    public function isExternalSource(): bool
    {
        return str_starts_with((string) $this->source_url, 'http');
    }
}
