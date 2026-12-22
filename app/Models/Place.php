<?php

namespace App\Models;

use App\Enums\Area;
use App\Enums\Category;
use App\Enums\PriceLevel;
use App\Support\Duration;
use App\Support\PlacePhoto;
use Database\Factories\PlaceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A place to visit in Istanbul.
 *
 * Text is stored in three columns per field (name_ar, name_tr, name_en...).
 * Use $place->t('name') to get it in the current language.
 */
class Place extends Model
{
    /** @use HasFactory<PlaceFactory> */
    use HasFactory;

    public const LOCALES = ['ar', 'tr', 'en'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'category' => Category::class,
            'area' => Area::class,
            'price_level' => PriceLevel::class,
            'lat' => 'float',
            'lng' => 'float',
            'visit_minutes' => 'integer',
            'family_friendly' => 'boolean',
            'indoor' => 'boolean',
            'featured' => 'boolean',
            'last_verified_at' => 'datetime',
        ];
    }

    /** URLs use the slug: /places/galata-kulesi */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Text in the current language, falling back to Arabic if that translation is empty.
     * Example: $place->t('name'), $place->t('summary', 'tr')
     */
    public function t(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $value = $this->getAttribute("{$field}_{$locale}");

        return filled($value) ? $value : $this->getAttribute("{$field}_ar");
    }

    /** "About 1 h 30 min" in the current language (correct plurals, see App\Support\Duration). */
    public function visitTimeLabel(): string
    {
        return __('About :time', ['time' => Duration::format($this->visit_minutes)]);
    }

    /** URL of the photo ("md" or "sm"), or null if this place has no photo file. */
    public function photoUrl(string $size = 'md'): ?string
    {
        return PlacePhoto::url($this->slug, $size);
    }

    /** Free link to Google Maps (no API key needed). */
    public function googleMapsUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.$this->lat.','.$this->lng;
    }

    // ---------- Query scopes (used by PlaceController) ----------

    /**
     * Search the name in all three languages.
     * Also searches the slug, so "kapali carsi" (typed without Turkish letters) finds "Kapalıçarşı".
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            foreach (self::LOCALES as $locale) {
                $q->orWhere("name_{$locale}", 'like', '%'.$term.'%');
            }

            // Latin text → plain letters without spaces, compared with the slug without dashes.
            if (preg_match('/\p{Latin}/u', $term)) {
                $ascii = str_replace('-', '', Str::slug($term));
                if (strlen($ascii) >= 3) {
                    $q->orWhereRaw("replace(slug, '-', '') like ?", ['%'.$ascii.'%']);
                }
            }
        });
    }

    /** Apply the filter chips: category, family, free, indoor. */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['category'] ?? null, fn (Builder $q, Category $c) => $q->where('category', $c))
            ->when($filters['family'] ?? false, fn (Builder $q) => $q->where('family_friendly', true))
            ->when($filters['free'] ?? false, fn (Builder $q) => $q->where('price_level', PriceLevel::Free))
            ->when($filters['indoor'] ?? false, fn (Builder $q) => $q->where('indoor', true));
    }

    /** Sort by name in the given language. */
    public function scopeOrderByName(Builder $query, ?string $locale = null): Builder
    {
        $locale = in_array($locale ??= app()->getLocale(), self::LOCALES, true) ? $locale : 'ar';

        return $query->orderBy("name_{$locale}");
    }
}
