<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Turn the public link of a trip on or off. Only the owner (otherwise 404). */
class ShareTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('trip'));

        return true;
    }

    public function rules(): array
    {
        return ['shared' => ['required', 'boolean']];
    }
}
