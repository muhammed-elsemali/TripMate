<?php

/*
 * TripMate — simplified transport graph of central Istanbul.
 *
 * READ THIS FIRST
 * - This is NOT the full network. It only covers what is needed to reach our 24 places.
 * - Only lines and stops we are confident about. Intermediate stops without a place nearby
 *   are skipped, and their time is added to the next segment (e.g. T1 Kabataş → Tophane
 *   includes the Fındıklı stop).
 * - ALL minutes are APPROXIMATE ride times (no waiting time). Coordinates are APPROXIMATE.
 * - Money: only relative fare_units (normal ride = 1, ferry/boat = 1.5, walking = 0). No TL.
 * - Everything here must be checked against the official planners before release
 *   (see docs/route-validation.md).
 *
 * Walking is NOT listed here: TransportSeeder computes it from coordinates.
 */

return [

    // ===================================================================
    // Hubs (stations and piers). district = district slug.
    // ===================================================================
    'hubs' => [
        // --- T1 tram (Kabataş – Bağcılar), only the central part ---
        ['slug' => 'kabatas',     'type' => 'tram', 'district' => 'beyoglu', 'lat' => 41.032700, 'lng' => 28.993500, 'name' => ['ar' => 'كاباتاش', 'tr' => 'Kabataş', 'en' => 'Kabataş']],
        ['slug' => 'tophane',     'type' => 'tram', 'district' => 'beyoglu', 'lat' => 41.027600, 'lng' => 28.980600, 'name' => ['ar' => 'طوب خانه', 'tr' => 'Tophane', 'en' => 'Tophane']],
        ['slug' => 'karakoy',     'type' => 'tram', 'district' => 'beyoglu', 'lat' => 41.023600, 'lng' => 28.975000, 'name' => ['ar' => 'كاراكوي', 'tr' => 'Karaköy', 'en' => 'Karaköy']],
        ['slug' => 'eminonu',     'type' => 'tram', 'district' => 'fatih',   'lat' => 41.017000, 'lng' => 28.972500, 'name' => ['ar' => 'أمينونو', 'tr' => 'Eminönü', 'en' => 'Eminönü']],
        ['slug' => 'sirkeci',     'type' => 'tram', 'district' => 'fatih',   'lat' => 41.015000, 'lng' => 28.977000, 'name' => ['ar' => 'سيركجي', 'tr' => 'Sirkeci', 'en' => 'Sirkeci']],
        ['slug' => 'gulhane',     'type' => 'tram', 'district' => 'fatih',   'lat' => 41.013400, 'lng' => 28.981000, 'name' => ['ar' => 'غولهانه', 'tr' => 'Gülhane', 'en' => 'Gülhane']],
        ['slug' => 'sultanahmet', 'type' => 'tram', 'district' => 'fatih',   'lat' => 41.006400, 'lng' => 28.977300, 'name' => ['ar' => 'السلطان أحمد', 'tr' => 'Sultanahmet', 'en' => 'Sultanahmet']],
        ['slug' => 'cemberlitas', 'type' => 'tram', 'district' => 'fatih',   'lat' => 41.008500, 'lng' => 28.971200, 'name' => ['ar' => 'تشمبرليتاش', 'tr' => 'Çemberlitaş', 'en' => 'Çemberlitaş']],
        ['slug' => 'beyazit',     'type' => 'tram', 'district' => 'fatih',   'lat' => 41.010300, 'lng' => 28.963700, 'name' => ['ar' => 'بايزيد – السوق المسقوف', 'tr' => 'Beyazıt-Kapalıçarşı', 'en' => 'Beyazıt-Kapalıçarşı']],

        // --- Funiculars ---
        ['slug' => 'tunel',       'type' => 'funicular', 'district' => 'beyoglu', 'lat' => 41.028500, 'lng' => 28.974000, 'name' => ['ar' => 'تونيل', 'tr' => 'Tünel', 'en' => 'Tünel']],

        // --- M2 metro (Yenikapı – Hacıosman), only the part we need ---
        ['slug' => 'yenikapi',    'type' => 'metro', 'district' => 'fatih',   'lat' => 41.005000, 'lng' => 28.951000, 'name' => ['ar' => 'يني كابي', 'tr' => 'Yenikapı', 'en' => 'Yenikapı']],
        ['slug' => 'vezneciler',  'type' => 'metro', 'district' => 'fatih',   'lat' => 41.012700, 'lng' => 28.959600, 'name' => ['ar' => 'فزنجيلر', 'tr' => 'Vezneciler-İstanbul Ü.', 'en' => 'Vezneciler-İstanbul Ü.']],
        ['slug' => 'sishane',     'type' => 'metro', 'district' => 'beyoglu', 'lat' => 41.027500, 'lng' => 28.973500, 'name' => ['ar' => 'شيشانه', 'tr' => 'Şişhane', 'en' => 'Şişhane']],
        ['slug' => 'taksim',      'type' => 'metro', 'district' => 'beyoglu', 'lat' => 41.036900, 'lng' => 28.985800, 'name' => ['ar' => 'تقسيم', 'tr' => 'Taksim', 'en' => 'Taksim']],
        // Gayrettepe: M2 station, and the start of M11 to Istanbul Airport (Wikipedia coordinates; the
        // M2 ↔ M11 change is an underground walk, said to be about 450 m — LESS CERTAIN, verify).
        ['slug' => 'gayrettepe',  'type' => 'metro', 'district' => 'besiktas', 'lat' => 41.069165, 'lng' => 29.010928, 'name' => ['ar' => 'غاير تبه', 'tr' => 'Gayrettepe', 'en' => 'Gayrettepe']],
        ['slug' => 'levent',      'type' => 'metro', 'district' => 'besiktas', 'lat' => 41.077500, 'lng' => 29.012500, 'name' => ['ar' => 'لفنت', 'tr' => 'Levent', 'en' => 'Levent']],

        // --- M6 metro (Levent – Boğaziçi Ü./Hisarüstü) ---
        ['slug' => 'hisarustu',   'type' => 'metro', 'district' => 'sariyer', 'lat' => 41.085800, 'lng' => 29.045200, 'name' => ['ar' => 'جامعة البوسفور / حصار أوستو', 'tr' => 'Boğaziçi Ü./Hisarüstü', 'en' => 'Boğaziçi Ü./Hisarüstü']],

        // --- Asian side: Marmaray, M4, M5 ---
        ['slug' => 'uskudar',          'type' => 'marmaray', 'district' => 'uskudar', 'lat' => 41.025600, 'lng' => 29.015300, 'name' => ['ar' => 'أسكودار', 'tr' => 'Üsküdar', 'en' => 'Üsküdar']],
        ['slug' => 'ayrilik-cesmesi',  'type' => 'marmaray', 'district' => 'kadikoy', 'lat' => 41.001000, 'lng' => 29.030000, 'name' => ['ar' => 'أيريليك تشيشمه سي', 'tr' => 'Ayrılık Çeşmesi', 'en' => 'Ayrılık Çeşmesi']],
        ['slug' => 'kadikoy',          'type' => 'ferry',    'district' => 'kadikoy', 'lat' => 40.992000, 'lng' => 29.023500, 'name' => ['ar' => 'قاضي كوي', 'tr' => 'Kadıköy', 'en' => 'Kadıköy']],
        ['slug' => 'kisikli',          'type' => 'metro',    'district' => 'uskudar', 'lat' => 41.022000, 'lng' => 29.062000, 'name' => ['ar' => 'كيسيكلي', 'tr' => 'Kısıklı', 'en' => 'Kısıklı']],
        ['slug' => 'salacak',          'type' => 'ferry',    'district' => 'uskudar', 'lat' => 41.022800, 'lng' => 29.007500, 'name' => ['ar' => 'صالاجاك', 'tr' => 'Salacak', 'en' => 'Salacak']],

        // --- Piers ---
        ['slug' => 'besiktas',   'type' => 'ferry', 'district' => 'besiktas',   'lat' => 41.042500, 'lng' => 29.007000, 'name' => ['ar' => 'بشكطاش', 'tr' => 'Beşiktaş', 'en' => 'Beşiktaş']],
        ['slug' => 'haskoy',     'type' => 'ferry', 'district' => 'beyoglu',    'lat' => 41.040500, 'lng' => 28.947500, 'name' => ['ar' => 'هاسكوي', 'tr' => 'Hasköy', 'en' => 'Hasköy']],
        ['slug' => 'sutluce',    'type' => 'ferry', 'district' => 'beyoglu',    'lat' => 41.057500, 'lng' => 28.944500, 'name' => ['ar' => 'سوتلوجه', 'tr' => 'Sütlüce', 'en' => 'Sütlüce']],
        ['slug' => 'eyup',       'type' => 'ferry', 'district' => 'eyupsultan', 'lat' => 41.047500, 'lng' => 28.934500, 'name' => ['ar' => 'أيوب', 'tr' => 'Eyüp', 'en' => 'Eyüp']],
        ['slug' => 'buyukada',   'type' => 'ferry', 'district' => 'adalar',     'lat' => 40.876500, 'lng' => 29.090500, 'name' => ['ar' => 'رصيف بيوك أدا', 'tr' => 'Büyükada İskelesi', 'en' => 'Büyükada pier']],

        // --- Bus stops on the Bosphorus coast road ---
        ['slug' => 'rumeli-hisari-bus', 'type' => 'bus_hub', 'district' => 'sariyer', 'lat' => 41.084000, 'lng' => 29.056000, 'name' => ['ar' => 'موقف روملي حصار', 'tr' => 'Rumeli Hisarı', 'en' => 'Rumeli Hisarı (bus)']],
        ['slug' => 'emirgan-bus',       'type' => 'bus_hub', 'district' => 'sariyer', 'lat' => 41.109500, 'lng' => 29.056000, 'name' => ['ar' => 'موقف أميرغان', 'tr' => 'Emirgan', 'en' => 'Emirgan (bus)']],

        // --- Airports. Type "airport": a route can START or END here, never pass through.
        // One hub per airport = the terminal with its metro station and bus platforms (inside walking
        // time is not modelled). Coordinates APPROXIMATE (airport reference points).
        ['slug' => 'istanbul-airport', 'iata' => 'IST', 'type' => 'airport', 'district' => 'arnavutkoy', 'lat' => 41.275300, 'lng' => 28.751900, 'name' => ['ar' => 'مطار إسطنبول (IST)', 'tr' => 'İstanbul Havalimanı (IST)', 'en' => 'Istanbul Airport (IST)']],
        ['slug' => 'sabiha-gokcen-airport', 'iata' => 'SAW', 'type' => 'airport', 'district' => 'pendik', 'lat' => 40.898600, 'lng' => 29.309200, 'name' => ['ar' => 'مطار صبيحة كوكجن (SAW)', 'tr' => 'Sabiha Gökçen Havalimanı (SAW)', 'en' => 'Sabiha Gökçen Airport (SAW)']],
    ],

    // ===================================================================
    // Lines: an ordered list of stops. Each number = approx. minutes to the NEXT stop.
    // All lines run both ways.
    // ===================================================================
    'lines' => [
        // T1: Kabataş → Tophane (via Fındıklı) → Karaköy → Galata Bridge → Eminönü → ... → Beyazıt
        ['mode' => 'tram', 'label' => 'T1', 'fare' => 1, 'stops' => [
            'kabatas', 4, 'tophane', 2, 'karakoy', 3, 'eminonu', 2, 'sirkeci', 2, 'gulhane', 2, 'sultanahmet', 2, 'cemberlitas', 2, 'beyazit',
        ]],
        // F1 funicular Kabataş – Taksim
        ['mode' => 'funicular', 'label' => 'F1', 'fare' => 1, 'stops' => ['kabatas', 3, 'taksim']],
        // F2 historic funicular "Tünel": Karaköy – Beyoğlu (Tünel square)
        ['mode' => 'funicular', 'label' => 'F2', 'fare' => 1, 'stops' => ['karakoy', 2, 'tunel']],
        // M2: Yenikapı → Vezneciler → (Haliç) → Şişhane → Taksim → (Osmanbey, Şişli) → Gayrettepe → Levent
        ['mode' => 'metro', 'label' => 'M2', 'fare' => 1, 'stops' => [
            'yenikapi', 3, 'vezneciler', 5, 'sishane', 2, 'taksim', 8, 'gayrettepe', 3, 'levent', // Taksim→Gayrettepe 8 / →Levent 3: split of the old 11 min, LESS CERTAIN
        ]],
        // M6: Levent → (Nispetiye, Etiler) → Boğaziçi Ü./Hisarüstü
        ['mode' => 'metro', 'label' => 'M6', 'fare' => 1, 'stops' => ['levent', 7, 'hisarustu']],
        // Marmaray: Yenikapı → Sirkeci → (under the Bosphorus) → Üsküdar → Ayrılık Çeşmesi
        ['mode' => 'marmaray', 'label' => 'Marmaray', 'fare' => 1, 'stops' => [
            'yenikapi', 4, 'sirkeci', 4, 'uskudar', 3, 'ayrilik-cesmesi',
        ]],
        // M4: Kadıköy → Ayrılık Çeşmesi → (19 stations: Acıbadem … Kurtköy) → Sabiha Gökçen Havalimanı.
        // Source: metro.istanbul M4 line page: 23 stations, about 52 min end to end, 06:00–00:00 (docs/airports-sources.md).
        ['mode' => 'metro', 'label' => 'M4', 'fare' => 1, 'stops' => ['kadikoy', 3, 'ayrilik-cesmesi', 49, 'sabiha-gokcen-airport']],

        // M11: Gayrettepe → (Kağıthane, Hasdal, Kemerburgaz, Göktürk, İhsaniye) → İstanbul Havalimanı.
        // Stations: istairport.com (official). The ~30 min ride time is from news reports, NOT an official
        // page, and the fare may differ from a normal ride → needs_check.
        ['mode' => 'metro', 'label' => 'M11', 'needs_check' => true, 'fare' => 1, 'stops' => ['gayrettepe', 30, 'istanbul-airport']],
        // M5: Üsküdar → (Fıstıkağacı, Bağlarbaşı, Altunizade) → Kısıklı
        ['mode' => 'metro', 'label' => 'M5', 'fare' => 1, 'stops' => ['uskudar', 8, 'kisikli']],

        // ---- Ferries (Şehir Hatları and others) ----
        ['mode' => 'ferry', 'label' => 'Eminönü – Kadıköy', 'fare' => 1.5, 'stops' => ['eminonu', 20, 'kadikoy']],
        ['mode' => 'ferry', 'label' => 'Karaköy – Kadıköy', 'fare' => 1.5, 'stops' => ['karakoy', 20, 'kadikoy']],
        ['mode' => 'ferry', 'label' => 'Eminönü – Üsküdar', 'fare' => 1.5, 'stops' => ['eminonu', 15, 'uskudar']],
        ['mode' => 'ferry', 'label' => 'Karaköy – Üsküdar', 'fare' => 1.5, 'stops' => ['karakoy', 15, 'uskudar']],
        ['mode' => 'ferry', 'label' => 'Beşiktaş – Üsküdar', 'fare' => 1.5, 'stops' => ['besiktas', 15, 'uskudar']],
        ['mode' => 'ferry', 'label' => 'Beşiktaş – Kadıköy', 'fare' => 1.5, 'stops' => ['besiktas', 25, 'kadikoy']],
        // LESS CERTAIN (verify): Princes' Islands ferry — departure pier and duration
        ['mode' => 'ferry', 'label' => 'Adalar', 'needs_check' => true, 'fare' => 1.5, 'stops' => ['kabatas', 90, 'buyukada']],
        // LESS CERTAIN (verify): Golden Horn (Haliç) ferry — stops in between are skipped
        ['mode' => 'ferry', 'label' => 'Haliç', 'needs_check' => true, 'fare' => 1.5, 'stops' => ['karakoy', 15, 'haskoy', 10, 'sutluce', 10, 'eyup']],

        // LESS CERTAIN (verify): buses on the Bosphorus coast road; times depend a lot on traffic
        ['mode' => 'bus', 'label' => '22 / 25E', 'needs_check' => true, 'fare' => 1, 'stops' => ['besiktas', 25, 'rumeli-hisari-bus', 8, 'emirgan-bus']],

        // ---- Airport buses ----
        // Written as ONE link from each city stop straight to the airport, so the planner never uses an
        // airport bus for a ride inside the city (e.g. Taksim → Beşiktaş).
        // fare 4 = PLACEHOLDER: airport buses sell their own, more expensive ticket (not a normal ride).
        // It only makes "cheapest" prefer the metro. No prices are shown for these buses.
        //
        // Havaist HVL-9 (Istanbul Airport). Stops: hava.ist/duraklar.php (official). Taksim → Beşiktaş
        // "within 15 minutes": istairport.com (official). Total ~90 min: travel guides only → needs_check.
        ['mode' => 'bus', 'label' => 'Havaist HVL-9', 'needs_check' => true, 'fare' => 4, 'stops' => ['taksim', 90, 'istanbul-airport']],
        ['mode' => 'bus', 'label' => 'Havaist HVL-9', 'needs_check' => true, 'fare' => 4, 'stops' => ['besiktas', 75, 'istanbul-airport']],
        // Havaist HVL-6 Kadıköy (Istanbul Airport). Stops: hava.ist (official). ~120 min: a 2026 news guide → needs_check.
        ['mode' => 'bus', 'label' => 'Havaist HVL-6', 'needs_check' => true, 'fare' => 4, 'stops' => ['kadikoy', 120, 'istanbul-airport']],
        // Havabüs (Sabiha Gökçen). havabus.com (official): Taksim (Gezi Parkı metro exit) "approximately 1.5 hours",
        // Kadıköy (Rıhtım İETT stops) "approximately 60 minutes". Road traffic changes this a lot → needs_check.
        ['mode' => 'bus', 'label' => 'Havabüs Taksim', 'needs_check' => true, 'fare' => 4, 'stops' => ['taksim', 90, 'sabiha-gokcen-airport']],
        ['mode' => 'bus', 'label' => 'Havabüs Kadıköy', 'needs_check' => true, 'fare' => 4, 'stops' => ['kadikoy', 60, 'sabiha-gokcen-airport']],
    ],

    // ===================================================================
    // Places with SPECIAL ACCESS: instead of computed walks to the nearest hubs, they get only
    // the connections listed here (and no direct walks to other places).
    // ===================================================================
    'special_access' => [
        // Kız Kulesi is on a small islet: short boat from the Salacak shore (LESS CERTAIN: verify time and fare)
        'kiz-kulesi' => [['hub' => 'salacak', 'mode' => 'boat', 'minutes' => 5, 'fare' => 1.5, 'needs_check' => true]],
        // Büyükada: everything is a short walk from the pier
        'buyukada' => [['hub' => 'buyukada', 'mode' => 'walk', 'minutes' => 5, 'fare' => 0]],
        // İstiklal Avenue is a 1.4 km street: you start it at the Taksim end or at the Tünel end.
        // (The walk along the avenue is part of its visit time.)
        'istiklal-caddesi' => [
            ['hub' => 'taksim', 'mode' => 'walk', 'minutes' => 2, 'fare' => 0],
            ['hub' => 'tunel', 'mode' => 'walk', 'minutes' => 2, 'fare' => 0],
        ],
    ],

    // ===================================================================
    // Steep climbs: walking UP from a "low" point to a "high" point takes 1.6× longer.
    // Walking down keeps the normal time. Only hills we are sure about.
    // Keys: "hub:<slug>" or "place:<slug>".
    // ===================================================================
    'steep' => [
        'factor' => 1.6,
        'climbs' => [
            // Galata / Beyoğlu hill: from the Golden Horn and Bosphorus shore up to Galata, Tünel, İstiklal, Taksim
            [
                'low' => ['hub:karakoy', 'hub:tophane', 'hub:kabatas', 'hub:eminonu', 'place:istanbul-modern', 'place:dolmabahce-sarayi', 'place:misir-carsisi', 'place:eminonu-balik-ekmek'],
                'high' => ['place:galata-kulesi', 'place:istiklal-caddesi', 'hub:tunel', 'hub:sishane', 'hub:taksim'],
            ],
            // Süleymaniye: from Eminönü up to the mosque
            [
                'low' => ['hub:eminonu', 'place:misir-carsisi', 'place:eminonu-balik-ekmek'],
                'high' => ['place:suleymaniye-camii'],
            ],
        ],
    ],
];
