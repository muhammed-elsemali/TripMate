<?php

namespace App\Http\Requests\Admin;

use App\Enums\Area;
use App\Enums\Category;
use App\Enums\PriceLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create / edit a place in the admin. (Access is already checked by the "admin" middleware.)
 * The slug can only be chosen when creating: saved trips, links and driver cards use it.
 */
class PlaceRequest extends FormRequest
{
    /** Rough box around Istanbul (from the Princes' Islands to the north of the Bosphorus). */
    public const LAT_MIN = 40.80;

    public const LAT_MAX = 41.40;

    public const LNG_MIN = 28.40;

    public const LNG_MAX = 29.50;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => strtolower(trim((string) $this->input('slug'))),
            'family_friendly' => $this->boolean('family_friendly'),
            'indoor' => $this->boolean('indoor'),
            'featured' => $this->boolean('featured'),
        ]);
    }

    public function rules(): array
    {
        $creating = $this->route('place') === null;

        $rules = [
            'category' => ['required', Rule::enum(Category::class)],
            'area' => ['required', Rule::enum(Area::class)],
            'price_level' => ['required', Rule::enum(PriceLevel::class)],
            'visit_minutes' => ['required', 'integer', 'between:10,600'],
            'family_friendly' => ['boolean'],
            'indoor' => ['boolean'],
            'featured' => ['boolean'],
            'lat' => ['required', 'numeric', 'between:'.self::LAT_MIN.','.self::LAT_MAX],
            'lng' => ['required', 'numeric', 'between:'.self::LNG_MIN.','.self::LNG_MAX],
        ];

        foreach (['ar', 'tr', 'en'] as $locale) {
            $rules["name_{$locale}"] = ['required', 'string', 'max:120'];
            $rules["summary_{$locale}"] = ['nullable', 'string', 'max:300'];
            $rules["description_{$locale}"] = ['nullable', 'string', 'max:2000'];
            $rules["tip_{$locale}"] = ['nullable', 'string', 'max:500'];
        }

        if ($creating) {
            $rules['slug'] = ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'unique:places,slug'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'lat.between' => 'The latitude must be inside the Istanbul area ('.self::LAT_MIN.' to '.self::LAT_MAX.').',
            'lng.between' => 'The longitude must be inside the Istanbul area ('.self::LNG_MIN.' to '.self::LNG_MAX.').',
            'slug.regex' => 'Use lowercase letters, numbers and dashes only, e.g. galata-kulesi.',
        ];
    }

    /** The validated data, ready for Place::create / update (no slug when editing). */
    public function placeData(): array
    {
        return $this->safe()->except($this->route('place') ? ['slug'] : []);
    }
}
