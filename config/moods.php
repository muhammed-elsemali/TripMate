<?php

/*
 * Trip moods for the "Plan a trip" screen.
 *
 * Each mood is only a FILTER on data we really have in the places table.
 * We never claim things we don't know (how crowded a place is, opening hours...).
 *
 * Possible rules (a place must match ALL rules of the mood):
 *   'categories'      => list of App\Enums\Category values
 *   'family_friendly' => true
 *   'price_levels'    => list of App\Enums\PriceLevel values
 *
 * 'icon' is a name from app/Support/Icons.php. Titles and descriptions: lang/{ar,tr,en}/plan.php
 */
return [
    'calm' => [
        'icon' => 'tree',
        'categories' => ['nature', 'religious'],
    ],
    'family' => [
        'icon' => 'family',
        'family_friendly' => true,
    ],
    'budget' => [
        'icon' => 'wallet',
        'price_levels' => ['free', 'low'],
    ],
    'food' => [
        'icon' => 'food',
        'categories' => ['food', 'shopping'],
    ],
    'history' => [
        'icon' => 'castle',
        'categories' => ['historic', 'museum'],
    ],
];
