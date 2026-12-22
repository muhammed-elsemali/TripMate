<?php

namespace App\Http\Requests;

use App\Enums\TravelerType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** "Who are you?": visitor, student or business (only for logged-in users). */
class UpdateTravelerTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['traveler_type' => ['required', Rule::enum(TravelerType::class)]];
    }

    public function attributes(): array
    {
        return ['traveler_type' => __('Who are you?')];
    }

    public function travelerType(): TravelerType
    {
        return TravelerType::from($this->validated('traveler_type'));
    }
}
