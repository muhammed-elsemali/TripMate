<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Rename a saved trip. Only the owner (otherwise 404, see TripPolicy). */
class RenameTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('trip')); // throws 404 for other users

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['title' => trim((string) $this->input('title'))]);
    }

    public function rules(): array
    {
        return ['title' => ['required', 'string', 'min:2', 'max:120']];
    }

    public function attributes(): array
    {
        return ['title' => __('Trip name')];
    }
}
