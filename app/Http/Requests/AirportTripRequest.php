<?php

namespace App\Http\Requests;

use App\Models\Hub;
use App\Services\AirportTrips;
use App\Services\Trips\StartPoint;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * GET form of the airport pages (/airport/arrive and /airport/depart).
 * With no answers yet (first visit) nothing is validated: the page shows only the form.
 */
class AirportTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function isSubmitted(): bool
    {
        return $this->filled('airport') || $this->filled('place');
    }

    public function rules(): array
    {
        if (! $this->isSubmitted()) {
            return [];
        }

        return [
            'airport' => ['required', 'string', 'in:IST,SAW'],
            'place' => ['required', 'string', 'max:120', function (string $attribute, mixed $value, Closure $fail) {
                $point = StartPoint::resolve((string) $value);
                if (! $point || ($point->type === 'hub' && Hub::where('slug', $point->slug)->first()?->isAirport())) {
                    $fail(__('Pick a place or a station from the list.'));
                }
            }],
            'luggage' => ['nullable', 'boolean'],
            'flight' => ['nullable', 'date_format:H:i'],
            'buffer' => ['nullable', 'numeric', 'min:0.5', 'max:8'],
        ];
    }

    public function attributes(): array
    {
        return [
            'airport' => __('Airport'),
            'place' => __('Place or area'),
            'flight' => __('Flight time'),
            'buffer' => __('Hours at the airport before the flight'),
        ];
    }

    public function airport(): Hub
    {
        return Hub::airports()->where('iata', $this->validated('airport'))->firstOrFail();
    }

    public function place(): StartPoint
    {
        return StartPoint::resolve($this->validated('place'));
    }

    public function luggage(): bool
    {
        return $this->boolean('luggage');
    }

    public function bufferMinutes(): int
    {
        $hours = $this->validated('buffer');

        return $hours === null ? AirportTrips::DEFAULT_BUFFER_MINUTES : (int) round(((float) $hours) * 60);
    }
}
