<?php

/*
 * Keywords for App\Services\Assistant\RuleBasedAssistant.
 *
 * - Write them normally; they are simplified with App\Support\SearchText before matching
 *   (Turkish letters, Arabic vowel marks, أ/إ/آ, ة… do not matter).
 * - A one-word keyword also matches with a Turkish ending (tarih → tarihi) and with an Arabic
 *   prefix (تاريخ → والتاريخ). A keyword with several words must appear as written.
 * - Add words here to teach the assistant; no code change needed.
 *   `php artisan assistant:gaps` shows questions it could not answer.
 */
return [

    'intents' => [
        // "How do I go from X to Y?"
        'route' => [
            'en' => ['how do i go', 'how do i get', 'how can i get', 'how can i go', 'how to get', 'how to go', 'route', 'directions', 'get to', 'go to', 'way'],
            'tr' => ['nasıl giderim', 'nasıl gidilir', 'nasıl gidebilirim', 'nasıl ulaşırım', 'yol', 'yol tarifi', 'gitmek istiyorum'],
            'ar' => ['كيف أذهب', 'كيف اروح', 'كيف أصل', 'كيف أوصل', 'كيف أروح', 'الطريق', 'طريق'],
        ],
        // "Plan a day / half day"
        'plan' => [
            'en' => ['plan', 'itinerary', 'half day', 'full day', 'day trip', 'one day'],
            'tr' => ['plan', 'program', 'yarım gün', 'tam gün', 'günlük gezi'],
            'ar' => ['خطة', 'خطط', 'برنامج', 'نصف يوم', 'يوم كامل', 'جدول'],
        ],
        // "Where should I go …?"
        'recommend' => [
            'en' => ['where should i go', 'where to go', 'recommend', 'suggest', 'what to see', 'what to visit', 'best places', 'places for', 'what can i visit'],
            'tr' => ['nereye gideyim', 'nereye gidelim', 'öner', 'tavsiye', 'gezilecek', 'nereleri', 'ne görelim'],
            'ar' => ['أين أذهب', 'وين أروح', 'اقترح', 'تنصح', 'انصحني', 'ماذا أزور', 'أماكن', 'مكان'],
        ],
        // "How do I say … in Turkish?"
        'phrase' => [
            'en' => ['how do i say', 'how to say', 'how do you say', 'in turkish', 'turkish for'],
            'tr' => ['nasıl denir', 'nasıl söylenir', 'türkçe'],
            'ar' => ['كيف أقول', 'كيف اقول', 'بالتركي', 'بالتركية', 'بالتركيه'],
        ],
        // Ticket prices / Istanbulkart. Only TRANSPORT words: a bare "price" / "سعر" is not enough
        // ("ما سعر الدولار" is not a ticket question → it goes to the honest fallback).
        'fare' => [
            'en' => ['ticket', 'tickets', 'fare', 'istanbulkart', 'how much is a ride', 'how much is the metro', 'metro price', 'tram price', 'bus price', 'ferry price', 'transport price'],
            'tr' => ['bilet', 'istanbulkart', 'ulaşım ücreti', 'metro ücreti', 'vapur ücreti', 'otobüs ücreti'],
            'ar' => ['تذكرة', 'تذاكر', 'أجرة', 'اسطنبول كارت', 'إسطنبول كارت', 'سعر المترو', 'سعر الترام', 'سعر المواصلات', 'سعر العبارة', 'سعر الباص'],
        ],
        // Opening hours
        'hours' => [
            'en' => ['open', 'opening hours', 'closed', 'what time', 'hours'],
            'tr' => ['açık mı', 'açılış', 'kapalı', 'saat kaçta', 'çalışma saatleri', 'ziyaret saatleri'],
            'ar' => ['مفتوح', 'مغلق', 'ساعات', 'متى يفتح', 'متى يغلق', 'وقت الفتح', 'دوام'],
        ],
        'greeting' => [
            'en' => ['hello', 'hi', 'hey', 'good morning', 'salam'],
            'tr' => ['merhaba', 'selam', 'günaydın'],
            'ar' => ['مرحبا', 'السلام عليكم', 'أهلا', 'هلا', 'صباح الخير', 'سلام'],
        ],
        'thanks' => [
            'en' => ['thanks', 'thank you', 'thx'],
            'tr' => ['teşekkür', 'teşekkürler', 'sağol', 'sağolun'],
            'ar' => ['شكرا', 'مشكور', 'يعطيك العافية'],
        ],
        'help' => [
            'en' => ['help', 'what can you do', 'who are you'],
            'tr' => ['yardım', 'ne yapabilirsin', 'neler yapabilirsin', 'sen kimsin'],
            'ar' => ['مساعدة', 'ماذا تستطيع', 'ماذا تفعل', 'من أنت', 'شو بتعمل'],
        ],
    ],

    // Words that change the route preference.
    'preferences' => [
        'cheapest' => [
            'en' => ['cheap', 'cheapest', 'cheaper'],
            'tr' => ['ucuz', 'en ucuz'],
            'ar' => ['أرخص', 'رخيص', 'أقل تكلفة'],
        ],
        'least_walking' => [
            'en' => ['less walking', 'least walking', 'without walking', 'walk less', 'no walking'],
            'tr' => ['az yürü', 'yürümeden', 'en az yürüyüş', 'az yürüyüş'],
            'ar' => ['أقل مشي', 'مشي أقل', 'بدون مشي', 'ما أمشي'],
        ],
        'fewest_transfers' => [
            'en' => ['luggage', 'suitcase', 'suitcases', 'bags', 'fewest changes', 'fewer changes', 'no changes', 'without changing'],
            'tr' => ['bavul', 'valiz', 'bagaj', 'aktarmasız', 'az aktarma', 'en az aktarma'],
            'ar' => ['حقائب', 'حقيبة', 'شنطة', 'شنط', 'أمتعة', 'بدون تبديل', 'أقل تبديل', 'أقل تبديلات'],
        ],
    ],

    // "From my base": the logged-in user's saved base is used as the start.
    'my_base' => [
        'en' => ['my base', 'from my base', 'my hotel', 'my dorm', 'from home'],
        'tr' => ['evimden', 'üssümden', 'yurdumdan', 'otelimden', 'üssüm'],
        'ar' => ['من سكني', 'سكني', 'من مقري', 'مقري', 'من بيتي', 'من فندقي'],
    ],

    // Airports. Any of these words → the airport intent (answers from RoutePlanner).
    'airport' => [
        // a word for "airport" in general
        'any' => [
            'en' => ['airport', 'airports', 'flight', 'landed', 'just landed'],
            'tr' => ['havalimanı', 'havaalanı', 'uçuş', 'indim'],
            'ar' => ['مطار', 'المطار', 'رحلة الطيران', 'الطائرة', 'وصلت للتو', 'هبطت'],
        ],
        // which airport (the codes IST / SAW are only used when written in capitals, see RuleBasedAssistant)
        'istanbul-airport' => [
            'en' => ['istanbul airport', 'new airport'],
            'tr' => ['istanbul havalimanı', 'yeni havalimanı'],
            'ar' => ['مطار إسطنبول', 'مطار اسطنبول', 'المطار الجديد', 'مطار اسطنبول الجديد'],
        ],
        'sabiha-gokcen-airport' => [
            'en' => ['sabiha', 'sabiha gokcen', 'sabiha gökçen'],
            'tr' => ['sabiha', 'sabiha gökçen'],
            'ar' => ['صبيحة', 'صبيحه', 'صبيحة كوكجن', 'مطار صبيحة'],
        ],
        // going TO the airport (otherwise we answer "from the airport")
        'to' => [
            'en' => ['to the airport', 'to airport', 'catch my flight', 'catch a flight', 'my flight is', 'leave for the airport'],
            'tr' => ['havalimanına', 'havaalanına', 'havalimanına nasıl', 'uçağım'],
            'ar' => ['إلى المطار', 'الى المطار', 'للمطار', 'على المطار', 'رحلتي'],
        ],
    ],

    // "there" → the last place we talked about.
    'there' => [
        'en' => ['there', 'get there', 'go there'],
        'tr' => ['oraya', 'orası', 'oraya nasıl'],
        'ar' => ['هناك', 'إليه', 'إليها', 'لهناك'],
    ],

    // Day length for plans.
    'durations' => [
        'full' => [
            'en' => ['full day', 'whole day', 'all day'],
            'tr' => ['tam gün', 'bütün gün'],
            'ar' => ['يوم كامل', 'طول اليوم'],
        ],
    ],

    // "from X" / "X'ten" markers that tell which place is the START of a route.
    'from_markers' => [
        'before' => ['from', 'من'],               // "from Taksim", "من تقسيم"
        'after' => ['den', 'dan', 'ten', 'tan'],  // "Taksim'den" → "taksim den"
    ],

    // Mood words (the moods themselves are in config/moods.php).
    'moods' => [
        'calm' => [
            'en' => ['calm', 'quiet', 'relax', 'peaceful', 'nature', 'park', 'mosque', 'mosques'],
            'tr' => ['sakin', 'huzurlu', 'doğa', 'park', 'cami'],
            'ar' => ['هادئ', 'هدوء', 'طبيعة', 'حديقة', 'حدائق', 'مسجد', 'مساجد', 'جامع'],
        ],
        'family' => [
            'en' => ['kids', 'children', 'family', 'child', 'kid'],
            'tr' => ['çocuk', 'aile'],
            'ar' => ['أطفال', 'عائلة', 'عائلي', 'أولاد', 'طفل'],
        ],
        'budget' => [
            'en' => ['free', 'budget', 'no money', 'cheap'],
            'tr' => ['ücretsiz', 'bedava', 'ekonomik', 'ucuz'],
            'ar' => ['مجاني', 'مجانا', 'اقتصادي', 'ببلاش', 'رخيص'],
        ],
        'food' => [
            'en' => ['food', 'eat', 'market', 'bazaar', 'shopping', 'restaurant'],
            'tr' => ['yemek', 'yeme', 'çarşı', 'pazar', 'alışveriş'],
            'ar' => ['أكل', 'طعام', 'سوق', 'أسواق', 'تسوق', 'مطعم'],
        ],
        'history' => [
            'en' => ['history', 'historic', 'historical', 'museum', 'museums', 'palace', 'ottoman', 'byzantine'],
            'tr' => ['tarih', 'tarihi', 'müze', 'saray', 'osmanlı', 'bizans'],
            'ar' => ['تاريخ', 'تاريخي', 'تاريخية', 'متحف', 'متاحف', 'قصر', 'قصور', 'عثماني'],
        ],
    ],

    // Words ignored when searching phrases ("how do I say THANK YOU" → "thank you").
    'stopwords' => [
        'en' => ['how', 'do', 'i', 'you', 'say', 'in', 'turkish', 'what', 'is', 'the', 'a', 'to', 'please', 'can', 'tell', 'me'],
        'tr' => ['nasıl', 'denir', 'söylenir', 'türkçe', 'türkçede', 'ne', 'demek', 'bu'],
        'ar' => ['كيف', 'أقول', 'اقول', 'بالتركي', 'بالتركية', 'ما', 'هو', 'هي', 'في', 'التركية', 'معنى', 'يعني'],
    ],

    // How many items the assistant shows at most.
    'max_places' => 3,
    'max_phrases' => 3,
    'max_messages' => 20,   // kept in the session for the chat screen
];
