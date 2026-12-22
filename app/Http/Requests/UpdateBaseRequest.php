<?php

namespace App\Http\Requests;

use App\Models\Hub;
use App\Services\Trips\StartPoint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Save (or remove, when empty) the logged-in user's base: one of our places or stations. */
class UpdateBaseRequest extends FormRequest
{
    private ?StartPoint $point = null;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['base' => ['nullable', 'string', 'max:120']];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('base') || ! $this->filled('base')) {
                    return;
                }
                $this->point = StartPoint::resolve($this->input('base'));
                if (! $this->point) {
                    $validator->errors()->add('base', __('We do not cover this area yet. Choose the nearest station from the list.'));
                } elseif ($this->point->type === 'hub' && Hub::where('slug', $this->point->slug)->first()?->isAirport()) {
                    $this->point = null;
                    $validator->errors()->add('base', __('An airport cannot be your base. Choose a place or a station in the city.'));
                }
            },
        ];
    }

    public function attributes(): array
    {
        return ['base' => __('My base')];
    }

    /** "place:slug" / "hub:slug", or null to remove the base. */
    public function baseCode(): ?string
    {
        return $this->point?->code();
    }
}
