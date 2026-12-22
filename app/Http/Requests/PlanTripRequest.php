<?php

namespace App\Http\Requests;

use App\Enums\RoutePreference;
use App\Models\Place;
use App\Services\Trips\StartPoint;
use App\Services\Trips\TripOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates the "Plan a trip" form. The values come from the URL (GET), so a plan is a shareable link:
 *   /plan/result?from=place:ayasofya&mood=history&time=half&pref=fastest&start=09:30&exclude=topkapi-sarayi
 */
class PlanTripRequest extends FormRequest
{
    /** On errors, go back to the form (with the messages). */
    protected $redirectRoute = 'plan.create';

    private ?StartPoint $startPoint = null;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'pref' => $this->input('pref') ?: RoutePreference::Fastest->value,
            'start' => $this->input('start') ?: config('tripmate.trip.default_start'),
        ]);
    }

    public function rules(): array
    {
        return [
            'from' => ['required', 'string', 'max:120'],
            'mood' => ['required', Rule::in(array_keys(config('moods')))],
            'time' => ['required', Rule::in(array_keys(config('tripmate.trip.durations')))],
            'pref' => ['required', Rule::enum(RoutePreference::class)],
            'start' => ['required', 'date_format:H:i'],
            'exclude' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** Extra check: the start must be one of our places or stations. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('from')) {
                    return;
                }
                $this->startPoint = StartPoint::resolve($this->input('from'));
                if (! $this->startPoint) {
                    $validator->errors()->add('from', __('We could not find this place. Choose one from the list.'));
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'from' => __('Where are you?'),
            'mood' => __('Mood'),
            'time' => __('Time'),
            'pref' => __('Preference'),
            'start' => __('Start time'),
        ];
    }

    /** Is the "from" value already the short code (place:slug / hub:slug)? */
    public function hasCanonicalStart(): bool
    {
        return $this->input('from') === $this->startPoint?->code();
    }

    public function toOptions(): TripOptions
    {
        // Only keep slugs that really exist.
        $exclude = array_values(array_unique(array_filter(explode(',', (string) $this->validated('exclude')))));
        $exclude = Place::whereIn('slug', $exclude)->pluck('slug')->all();

        return new TripOptions(
            start: $this->startPoint,
            mood: $this->validated('mood'),
            preference: RoutePreference::from($this->validated('pref')),
            duration: $this->validated('time'),
            startTime: $this->validated('start'),
            exclude: $exclude,
        );
    }
}
