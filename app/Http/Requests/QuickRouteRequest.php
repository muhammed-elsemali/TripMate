<?php

namespace App\Http\Requests;

use App\Enums\RoutePreference;
use App\Services\Trips\StartPoint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * GET form of the quick route screen (/route): from A to B, a preference, and an optional "arrive by".
 * With no answers yet (first visit) nothing is validated: the page shows only the form.
 *   /route?from=hub:taksim&to=place:galata-kulesi&pref=fastest&arrive=09:00
 */
class QuickRouteRequest extends FormRequest
{
    /** On errors, go back to the empty form (the typed values come back as old input). */
    protected $redirectRoute = 'route.show';

    private ?StartPoint $fromPoint = null;

    private ?StartPoint $toPoint = null;

    public function authorize(): bool
    {
        return true;
    }

    public function isSubmitted(): bool
    {
        return $this->filled('from') || $this->filled('to');
    }

    public function rules(): array
    {
        if (! $this->isSubmitted()) {
            return [];
        }

        return [
            'from' => ['required', 'string', 'max:120'],
            'to' => ['required', 'string', 'max:120'],
            'pref' => ['nullable', Rule::enum(RoutePreference::class)],
            'arrive' => ['nullable', 'date_format:H:i'],
        ];
    }

    /** Both ends must be one of our places or stations, and not the same one. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->isSubmitted()) {
                    return;
                }
                foreach (['from' => 'fromPoint', 'to' => 'toPoint'] as $field => $property) {
                    if ($validator->errors()->has($field)) {
                        continue;
                    }
                    $this->{$property} = StartPoint::resolve($this->input($field));
                    if (! $this->{$property}) {
                        $validator->errors()->add($field, __('We do not cover this area yet. Choose the nearest station from the list.'));
                    }
                }
                if ($this->fromPoint && $this->toPoint && $this->fromPoint->code() === $this->toPoint->code()) {
                    $validator->errors()->add('to', __('The start and the destination are the same.'));
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'from' => __('From'),
            'to' => __('To'),
            'pref' => __('Preference'),
            'arrive' => __('Arrive by'),
        ];
    }

    public function fromPoint(): StartPoint
    {
        return $this->fromPoint;
    }

    public function toPoint(): StartPoint
    {
        return $this->toPoint;
    }

    public function preference(): RoutePreference
    {
        return RoutePreference::tryFrom((string) $this->validated('pref'))
            ?? $this->user()?->defaultPreference()
            ?? RoutePreference::Fastest;
    }

    /** Are both ends already short codes (place:slug / hub:slug)? Otherwise we redirect to a clean link. */
    public function hasCanonicalEnds(): bool
    {
        return $this->input('from') === $this->fromPoint?->code() && $this->input('to') === $this->toPoint?->code();
    }

    /** The same search with clean codes, for the redirect and for links. */
    public function canonicalQuery(): array
    {
        return array_filter([
            'from' => $this->fromPoint->code(),
            'to' => $this->toPoint->code(),
            'pref' => $this->preference()->value,
            'arrive' => $this->validated('arrive'),
        ]);
    }
}
