<?php

return [
    'moods' => [
        'calm' => ['title' => 'Sakin', 'description' => 'Parklar, bahçeler ve camiler'],
        'family' => ['title' => 'Aile', 'description' => 'Çocuklara uygun yerler'],
        'budget' => ['title' => 'Ekonomik', 'description' => 'Ücretsiz ya da ucuz yerler'],
        'food' => ['title' => 'Yeme-içme ve çarşılar', 'description' => 'Sokak lezzetleri, çarşılar ve pazarlar'],
        'history' => ['title' => 'Tarih', 'description' => 'Saraylar, anıtlar ve müzeler'],
    ],
    'durations' => ['half' => 'Yarım gün', 'full' => 'Tam gün'],
    'durations_hint' => ['half' => 'Yaklaşık 4 saat', 'full' => 'Yaklaşık 8 saat'],
    'preference_hint' => [
        'fastest' => 'Yolda daha az zaman',
        'cheapest' => 'Daha az ücretli biniş',
        'least_walking' => 'Ayaklara daha rahat',
        'fewest_transfers' => 'Ağır bavulla: en az aktarma, sonra daha az yürüme',
    ],
    'order_reason' => [
        'fastest' => 'Duraklar, yolda en az zaman geçirilen sırayla dizildi.',
        'cheapest' => 'Duraklar, en az ücretli binişle gidilen sırayla dizildi.',
        'least_walking' => 'Duraklar, en az yürüyüşle gidilen sırayla dizildi.',
    ],
];
