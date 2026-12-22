<?php

namespace App\Http\Requests;

use App\Enums\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Search + filters of the Places list, read from the URL (query string), e.g.
 *   /places?q=galata&category=historic&family=1&free=1&indoor=1
 * Because filters live in the URL, a filtered list can be shared as a link.
 */
class IndexPlacesRequest extends FormRequest
{
    /** If a value is invalid (e.g. ?category=xyz), go back to the plain list instead of erroring. */
    protected $redirectRoute = 'places.index';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::enum(Category::class)],
            'family' => ['nullable', 'in:1'],
            'free' => ['nullable', 'in:1'],
            'indoor' => ['nullable', 'in:1'],
        ];
    }

    /** The clean filters, ready for Place::filter(). */
    public function filters(): array
    {
        return [
            'q' => trim((string) $this->validated('q')),
            'category' => Category::tryFrom((string) $this->validated('category')),
            'family' => $this->validated('family') === '1',
            'free' => $this->validated('free') === '1',
            'indoor' => $this->validated('indoor') === '1',
        ];
    }
}
