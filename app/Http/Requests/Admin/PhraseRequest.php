<?php

namespace App\Http\Requests\Admin;

use App\Enums\PhraseCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create / edit a travel phrase. The slug can only be chosen when creating
 * (visitors' favorites in their browser are saved by slug).
 */
class PhraseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => strtolower(trim((string) $this->input('slug')))]);
    }

    public function rules(): array
    {
        $rules = [
            'category' => ['required', Rule::enum(PhraseCategory::class)],
            'sort' => ['required', 'integer', 'between:0,999'],
            'text_tr' => ['required', 'string', 'max:255'],
            'text_ar' => ['required', 'string', 'max:255'],
            'text_en' => ['required', 'string', 'max:255'],
            'pronunciation_ar' => ['required', 'string', 'max:255'],
            'pronunciation_en' => ['required', 'string', 'max:255'],
        ];

        if ($this->route('phrase') === null) {
            $rules['slug'] = ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'unique:phrases,slug'];
        }

        return $rules;
    }

    public function phraseData(): array
    {
        return $this->safe()->except($this->route('phrase') ? ['slug'] : []);
    }
}
