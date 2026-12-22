<?php

namespace App\Http\Requests\Admin;

use App\Enums\TravelerType;
use App\Models\Guide;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create / edit a guide with its items. The slug can only be chosen when creating (links use it).
 * Items: rows with every text field empty are ignored (the form shows empty rows for new items);
 * rows with "delete" ticked are removed. Every kept item needs a source OR "needs check".
 */
class GuideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => strtolower(trim((string) $this->input('slug'))),
            'items' => array_values(array_filter((array) $this->input('items', []), fn ($row) => is_array($row) && ! $this->isBlank($row))),
        ]);
    }

    public function rules(): array
    {
        $rules = [
            'audience' => ['required', Rule::enum(TravelerType::class)],
            'sort' => ['required', 'integer', 'between:0,999'],
            'items' => ['array', 'max:20'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.delete' => ['nullable', 'boolean'],
            'items.*.position' => ['required', 'integer', 'between:0,999'],
            'items.*.source_name' => ['nullable', 'string', 'max:255'],
            'items.*.source_url' => ['nullable', 'string', 'max:500', 'regex:#^(https://|/)#'],
            'items.*.verified_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'items.*.needs_check' => ['nullable', 'boolean'],
        ];
        foreach (Guide::LOCALES as $locale) {
            $rules["title_{$locale}"] = ['required', 'string', 'max:255'];
            $rules["summary_{$locale}"] = ['required', 'string', 'max:1000'];
            $rules["items.*.heading_{$locale}"] = ['required', 'string', 'max:255'];
            $rules["items.*.body_{$locale}"] = ['required', 'string', 'max:3000'];
        }

        if ($this->route('guide') === null) {
            $rules['slug'] = ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'unique:guides,slug'];
        }

        return $rules;
    }

    /** Honesty rule: an item without a source must be marked "needs check". */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                foreach ((array) $this->input('items', []) as $i => $row) {
                    if (! empty($row['delete'])) {
                        continue;
                    }
                    if (blank($row['source_url'] ?? null) && empty($row['needs_check'])) {
                        $validator->errors()->add("items.{$i}.source_url", __('Add a source link, or tick "Needs check".'));
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return ['items.*.source_url.regex' => __('The link must start with https:// or with / (a page of TripMate).')];
    }

    public function guideData(): array
    {
        return collect($this->validated())->except(array_merge(['items'], $this->route('guide') ? ['slug'] : []))->all();
    }

    /** @return list<array> the item rows, each with id (or null), delete flag and the column values */
    public function itemRows(): array
    {
        return array_map(fn (array $row) => [
            'id' => $row['id'] ?? null,
            'delete' => (bool) ($row['delete'] ?? false),
            'values' => [
                'position' => (int) $row['position'],
                'source_name' => $row['source_name'] ?? null,
                'source_url' => $row['source_url'] ?? null,
                'verified_at' => $row['verified_at'] ?? null,
                'needs_check' => (bool) ($row['needs_check'] ?? false),
                ...collect($row)->only(collect(Guide::LOCALES)->flatMap(fn ($l) => ["heading_{$l}", "body_{$l}"])->all())->all(),
            ],
        ], $this->validated('items', []));
    }

    /** A new, untouched item row (all text empty and no id). */
    private function isBlank(array $row): bool
    {
        if (! empty($row['id'])) {
            return false;
        }
        foreach (Guide::LOCALES as $locale) {
            if (filled($row["heading_{$locale}"] ?? null) || filled($row["body_{$locale}"] ?? null)) {
                return false;
            }
        }

        return blank($row['source_url'] ?? null) && blank($row['source_name'] ?? null);
    }
}
