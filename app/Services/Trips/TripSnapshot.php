<?php

namespace App\Services\Trips;

use App\Enums\TransportMode;
use App\Services\Routing\Leg;
use App\Support\Duration;

/**
 * A plan written as a plain array ("snapshot"): everything needed to show it again later.
 *
 * - /plan/result shows a snapshot of the fresh plan,
 * - "Save trip" stores the same snapshot in trips.plan (JSON),
 * - My trips and the public share page show the stored snapshot.
 * So one Blade component (<x-trip-timeline>) shows all three, and a saved trip never changes
 * when places or transport data change later.
 *
 * Names are kept in all three languages, so a trip saved in Arabic can be read in Turkish.
 */
class TripSnapshot
{
    public const VERSION = 1;

    public static function fromPlan(TripPlan $plan): array
    {
        $options = $plan->options;

        return [
            'version' => self::VERSION,
            'start' => ['code' => $options->start->code(), 'names' => $options->start->names],
            'mood' => $options->mood,
            'preference' => $options->preference->value,
            'duration' => $options->duration,
            'start_time' => $options->startTime,
            'starts_at' => $plan->startsAt->format('H:i'),
            'ends_at' => $plan->endsAt->format('H:i'),
            'totals' => [
                'travel' => $plan->travelMinutes,
                'walking' => $plan->walkingMinutes,
                'visit' => $plan->visitMinutes,
                'fare_units' => $plan->fareUnits,
                'rides' => $plan->rides,
            ],
            'needs_check' => $plan->needsCheck(),
            'facts' => [
                'skipped_far' => $plan->skippedFar,
                'excluded' => $options->exclude !== [],
                'first_minutes' => $plan->stops[0]->route->totalMinutes ?? 0,
            ],
            'stops' => array_map(fn (TripStop $stop) => [
                'slug' => $stop->place->slug,
                'names' => ['ar' => $stop->place->name_ar, 'tr' => $stop->place->name_tr, 'en' => $stop->place->name_en],
                'category' => $stop->place->category->value,
                'area' => $stop->place->area->value,
                'lat' => $stop->place->lat,
                'lng' => $stop->place->lng,
                'visit_minutes' => $stop->place->visit_minutes,
                'arrive' => $stop->arriveAt->format('H:i'),
                'leave' => $stop->leaveAt->format('H:i'),
                'route' => [
                    'total' => $stop->route->totalMinutes,
                    'walking' => $stop->route->walkingMinutes,
                    'legs' => array_map(fn (Leg $leg) => [
                        'mode' => $leg->mode->value,
                        'line' => $leg->line,
                        'from' => $leg->fromNames,
                        'to' => $leg->toNames,
                        'to_code' => $leg->toCode,
                        'minutes' => $leg->minutes,
                        'needs_check' => $leg->needsCheck,
                    ], $stop->route->legs),
                ],
            ], $plan->stops),
        ];
    }

    /** A name in the current language (Turkish, then any, if missing). */
    public static function name(array $names): string
    {
        return $names[app()->getLocale()] ?? $names['tr'] ?? (string) reset($names);
    }

    /** "Tram T1", "Ferry Haliç", "Marmaray", "Walk" in the current language. */
    public static function legTitle(array $leg): string
    {
        $mode = TransportMode::from($leg['mode']);

        return ($mode->isWalk() || ! $leg['line'] || $leg['line'] === $mode->label())
            ? $mode->label()
            : $mode->label().' '.$leg['line'];
    }

    /** "Calm day from Taksim" in the current language. */
    public static function defaultTitle(array $snapshot): string
    {
        return __(':mood day from :start', [
            'mood' => __("plan.moods.{$snapshot['mood']}.title"),
            'start' => self::name($snapshot['start']['names']),
        ]);
    }

    /** "Why this plan?" — short sentences in the current language, only from computed facts. @return list<string> */
    public static function reasons(array $snapshot): array
    {
        $totals = $snapshot['totals'];
        $reasons = [
            __('Every stop matches your mood: :mood.', ['mood' => __("plan.moods.{$snapshot['mood']}.title")]),
            __("plan.order_reason.{$snapshot['preference']}"),
            __('It uses about :used of your :budget.', [
                'used' => Duration::format($totals['travel'] + $totals['visit']),
                'budget' => __("plan.durations.{$snapshot['duration']}"),
            ]),
            __('The first stop is about :minutes min from :start.', [
                'minutes' => $snapshot['facts']['first_minutes'],
                'start' => self::name($snapshot['start']['names']),
            ]),
        ];

        if (($snapshot['facts']['skipped_far'] ?? 0) > 0) {
            $reasons[] = __('Places more than :minutes minutes from your start were left out.', [
                'minutes' => config('tripmate.trip.max_minutes_from_start'),
            ]);
        }
        if ($snapshot['facts']['excluded'] ?? false) {
            $reasons[] = __('Places you asked to replace were left out.');
        }

        return $reasons;
    }
}
