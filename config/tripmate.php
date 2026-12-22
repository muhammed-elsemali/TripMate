<?php

/*
 * TripMate settings.
 */
return [

    /*
     * Price of ONE normal ride (fare unit = 1) in Turkish lira, e.g. 27.0.
     * Leave null until you have checked the current Istanbulkart fare yourself.
     * While it is null, routes show a price LEVEL (free / low / medium) instead of "about X TL".
     */
    'fare_try' => env('TRIPMATE_FARE_TRY') !== null ? (float) env('TRIPMATE_FARE_TRY') : null,

    /* The date you checked fare_try, e.g. "2026-12-01". Shown next to the price. */
    'fare_verified_at' => env('TRIPMATE_FARE_VERIFIED_AT'),

    /* Extra minutes counted for every change between lines (walking to the platform, waiting). */
    'transfer_penalty_minutes' => 3,

    /*
     * Trip builder (App\Services\TripBuilder).
     */
    'trip' => [
        'durations' => [            // time budget in minutes
            'half' => 240,          // half day ≈ 4 hours
            'full' => 480,          // full day ≈ 8 hours
        ],
        'default_start' => '09:30',
        'max_minutes_from_start' => 70, // places further than this from the start are skipped
        'shortlist' => 8,               // how many of the closest matching places we consider
        'min_stops' => 2,
        'max_stops' => 5,
    ],

    /*
     * Saved trips (My trips).
     */
    'trips' => [
        'max_per_user' => 50,
        'duplicate_seconds' => 60, // the same plan saved again within this time is not saved twice
    ],

    /*
     * Which assistant answers on /assistant. 'rule_based' = App\Services\Assistant\RuleBasedAssistant
     * (answers only from our own data). A future LLM assistant gets its own value here.
     */
    'assistant' => env('TRIPMATE_ASSISTANT', 'rule_based'),
];
