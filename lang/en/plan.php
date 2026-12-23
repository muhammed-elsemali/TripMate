<?php

return [
    'moods' => [
        'calm' => ['title' => 'Calm', 'description' => 'Parks, gardens and mosques'],
        'family' => ['title' => 'Family', 'description' => 'Places that suit children'],
        'budget' => ['title' => 'Budget', 'description' => 'Free or low-cost places'],
        'food' => ['title' => 'Food & markets', 'description' => 'Street food, bazaars and markets'],
        'history' => ['title' => 'History', 'description' => 'Palaces, monuments and museums'],
    ],
    'durations' => ['half' => 'Half day', 'full' => 'Full day'],
    'durations_hint' => ['half' => 'About 4 hours', 'full' => 'About 8 hours'],
    'preference_hint' => [
        'fastest' => 'Less time on the way',
        'cheapest' => 'Fewer paid rides',
        'least_walking' => 'Easier on the feet',
        'fewest_transfers' => 'Heavy luggage: as few changes as possible, then less walking',
    ],
    'order_reason' => [
        'fastest' => 'Stops are in the order with the least travel time.',
        'cheapest' => 'Stops are in the order with the fewest paid rides.',
        'least_walking' => 'Stops are in the order with the least walking.',
    ],
];
