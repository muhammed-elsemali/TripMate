<?php

/*
 * Guides. Every item names its source:
 * - an OFFICIAL page (read on the date in verified_at, see docs/guides-sources.md), or
 * - "TripMate" + a path in this app, for items that only explain how the app works.
 * Rules: no legal, immigration, medical or tax advice; no prices; facts we could not confirm are LEFT OUT
 * (list in docs/guides-sources.md). The seeder only ADDS guides whose slug is missing.
 *
 * Shared items are defined once below and reused.
 */

$checked = '2026-12-06';

$istanbulkart = [
    'heading' => [
        'ar' => 'بطاقة المواصلات: إسطنبول كارت',
        'tr' => 'Ulaşım kartı: İstanbulkart',
        'en' => 'The transport card: İstanbulkart',
    ],
    'body' => [
        'ar' => 'الموقع الرسمي يصف إسطنبول كارت بأنها بطاقة واحدة للمواصلات والتسوق. ويقول أيضًا إنك تستطيع دفع كل المواصلات العامة داخل إسطنبول برمز QR من تطبيق İstanbulkart Mobil، وتعبئة الرصيد من التطبيق.',
        'tr' => 'Resmî site İstanbulkart\'ı ulaşım ve alışveriş için tek kart olarak tanıtıyor. İstanbul içindeki tüm toplu taşıma ödemelerini İstanbulkart Mobil uygulamasında QR kod ile yapabileceğinizi ve bakiyeyi uygulamadan yükleyebileceğinizi de söylüyor.',
        'en' => 'The official site calls İstanbulkart one card for transport and shopping. It also says you can pay for all public transport inside Istanbul with a QR code in the İstanbulkart Mobil app, and top up in the app.',
    ],
    'source_name' => 'İstanbulkart (BELBİM)',
    'source_url' => 'https://istanbulkart.istanbul/mobil',
    'verified_at' => $checked,
];

$emergency = [
    'heading' => [
        'ar' => 'الطوارئ: 112',
        'tr' => 'Acil durum: 112',
        'en' => 'Emergency: 112',
    ],
    'body' => [
        'ar' => '112 هو رقم الطوارئ الموحّد في تركيا، ويعمل 24 ساعة. الموقع الرسمي يذكر دعمًا بأربع لغات أجنبية، منها العربية والإنجليزية.',
        'tr' => '112, Türkiye\'de acil çağrı numaralarının birleştirildiği tek numaradır ve 7/24 hizmet verir. Resmî site Arapça ve İngilizce dahil dört dilde yabancı dil desteğinden söz ediyor.',
        'en' => '112 is the single emergency number in Türkiye, and it works 24/7. The official site mentions help in four foreign languages, including Arabic and English.',
    ],
    'source_name' => '112 Acil Çağrı ve Koordinasyon Genel Müdürlüğü',
    'source_url' => 'https://www.112.gov.tr/hakkimizda',
    'verified_at' => $checked,
];

$driverCard = [
    'heading' => [
        'ar' => 'بطاقة "أرِ السائق"',
        'tr' => '"Şoföre göster" kartı',
        'en' => 'The "Show the driver" card',
    ],
    'body' => [
        'ar' => 'في التاكسي أو الحافلة: افتح أي مكان أو طريق واضغط "أرِ السائق". تظهر بطاقة كبيرة بالتركية فيها اسم وجهتك. تعمل بدون إنترنت بعد فتحها مرة واحدة.',
        'tr' => 'Taksi ya da otobüste: herhangi bir yeri veya yolu açıp "Şoföre göster"e basın. Gideceğiniz yerin adı büyük Türkçe harflerle görünür. Bir kez açtıktan sonra internetsiz de çalışır.',
        'en' => 'In a taxi or a bus: open any place or route and press "Show the driver". A big card shows your destination in Turkish. It works offline after you open it once.',
    ],
    'source_name' => 'TripMate',
    'source_url' => '/places',
    'verified_at' => $checked,
];

$phrases = [
    'heading' => [
        'ar' => 'جمل تركية جاهزة',
        'tr' => 'Hazır Türkçe cümleler',
        'en' => 'Ready Turkish phrases',
    ],
    'body' => [
        'ar' => 'في "عبارات السفر" جمل قصيرة بالتركية مع زر للاستماع. تعمل بدون إنترنت بعد فتحها مرة واحدة.',
        'tr' => '"Seyahat cümleleri" sayfasında dinleme düğmeli kısa Türkçe cümleler var. Bir kez açtıktan sonra internetsiz de çalışır.',
        'en' => 'Travel phrases has short Turkish sentences with a listen button. It works offline after you open it once.',
    ],
    'source_name' => 'TripMate',
    'source_url' => '/phrases',
    'verified_at' => $checked,
];

$base = [
    'heading' => [
        'ar' => 'احفظ "مقرّي"',
        'tr' => '"Üssüm"ü kaydedin',
        'en' => 'Save "My base"',
    ],
    'body' => [
        'ar' => 'سجّل الدخول واحفظ منطقة سكنك أو جامعتك أو عملك في "حسابي". بعدها نضعها تلقائيًا كنقطة بداية في الطريق والتخطيط وشاشات المطار.',
        'tr' => 'Giriş yapın ve kaldığınız yeri, üniversitenizi ya da iş yerinizi "Hesabım"da kaydedin. Sonra Yol, Gezi planla ve havalimanı ekranlarında başlangıç olarak otomatik gelir.',
        'en' => 'Log in and save your home, university or office area in "My account". We then fill it in as the start on Route, Plan a trip and the airport screens.',
    ],
    'source_name' => 'TripMate',
    'source_url' => '/account',
    'verified_at' => $checked,
];

return [
    [
        'slug' => 'student',
        'audience' => 'student',
        'sort' => 1,
        'title' => ['ar' => 'دليل الطالب', 'tr' => 'Öğrenci rehberi', 'en' => 'Student guide'],
        'summary' => [
            'ar' => 'المواصلات بميزانية قليلة، وبطاقة الطالب، وأين تجد المعلومات الرسمية.',
            'tr' => 'Az bütçeyle ulaşım, öğrenci kartı ve resmî bilgiyi nerede bulacağınız.',
            'en' => 'Getting around on a budget, the student card, and where to find official information.',
        ],
        'items' => [
            $istanbulkart,
            [
                'heading' => ['ar' => 'بطاقة الطالب (Öğrenci İstanbulkart)', 'tr' => 'Öğrenci İstanbulkart', 'en' => 'Student card (Öğrenci İstanbulkart)'],
                'body' => [
                    'ar' => 'الطلب يكون عبر الإنترنت فقط في موقع istanbulkart.istanbul (العمليات الفردية ← طلب بطاقة ← طالب). تصل البطاقة إلى عنوان داخل إسطنبول أو تستلمها من فرع، ولا توصيل خارج إسطنبول. الصفحة لا تقول من يحق له الطلب (مثل الطلاب الأجانب): اسأل مكتب الطلاب الدوليين في جامعتك.',
                    'tr' => 'Başvuru yalnızca online, istanbulkart.istanbul üzerinden yapılır (Bireysel İşlemler → Kart Başvurusu → Öğrenci). Kart İstanbul içindeki bir adrese gönderilir ya da şubeden alınır; İstanbul dışına teslimat yoktur. Sayfa kimlerin başvurabileceğini (örneğin yabancı öğrenciler) yazmıyor: üniversitenizin uluslararası ofisine sorun.',
                    'en' => 'You apply online only, on istanbulkart.istanbul (Individual services → Card application → Student). The card is sent to an address in Istanbul or picked up at a branch; there is no delivery outside Istanbul. The page does not say who can apply (for example international students): ask your university\'s international office.',
                ],
                'source_name' => 'İstanbulkart (BELBİM)',
                'source_url' => 'https://istanbulkart.istanbul/duyurular/detay?id=2768',
                'verified_at' => $checked,
            ],
            [
                'heading' => ['ar' => 'تنقّل بميزانية قليلة', 'tr' => 'Az bütçeyle gezin', 'en' => 'Get around on a budget'],
                'body' => [
                    'ar' => 'في صفحة "الطريق" و"تخطيط رحلة" اختر "الأرخص". نعدّ "وحدات الأجرة" (1 = ركوبة عادية واحدة) وليس الليرة، لأن الأسعار تتغيّر.',
                    'tr' => '"Yol" ve "Gezi planla" sayfalarında "En ucuz"u seçin. Lira yerine "ücret birimi" sayarız (1 = bir normal biniş), çünkü fiyatlar değişir.',
                    'en' => 'On Route and Plan a trip, choose "Cheapest". We count fare units (1 = one normal ride), not lira, because prices change.',
                ],
                'source_name' => 'TripMate',
                'source_url' => '/route?pref=cheapest',
                'verified_at' => $checked,
            ],
            [
                'heading' => ['ar' => 'الإقامة: من المصدر الرسمي فقط', 'tr' => 'İkamet: yalnızca resmî kaynaktan', 'en' => 'Residence permits: official source only'],
                'body' => [
                    'ar' => 'قواعد الإقامة تضعها رئاسة إدارة الهجرة وقد تتغيّر. اقرأ صفحة "تصاريح الإقامة" الرسمية واسأل مكتب الطلاب الدوليين في جامعتك. TripMate لا يقدّم أي نصيحة قانونية.',
                    'tr' => 'İkamet kurallarını Göç İdaresi Başkanlığı belirler ve kurallar değişebilir. Resmî "İkamet İzinleri" sayfasını okuyun ve üniversitenizin uluslararası ofisine sorun. TripMate hukuki tavsiye vermez.',
                    'en' => 'Residence rules are set by the Presidency of Migration Management, and they can change. Read the official "Residence permits" page and ask your university\'s international office. TripMate gives no legal advice.',
                ],
                'source_name' => 'Göç İdaresi Başkanlığı',
                'source_url' => 'https://www.goc.gov.tr/ikamet-izinleri',
                'verified_at' => $checked,
            ],
            $emergency,
            $driverCard,
            $base,
        ],
    ],
    [
        'slug' => 'business',
        'audience' => 'business',
        'sort' => 2,
        'title' => ['ar' => 'دليل رحلة العمل', 'tr' => 'İş seyahati rehberi', 'en' => 'Business travel guide'],
        'summary' => [
            'ar' => 'أسرع الطرق بين مناطق الأعمال، والمطارات، والوصول في الموعد.',
            'tr' => 'İş bölgeleri arasında en hızlı yollar, havalimanları ve zamanında varmak.',
            'en' => 'The fastest ways between business areas, the airports, and arriving on time.',
        ],
        'items' => [
            [
                'heading' => ['ar' => 'أسرع طريق بين مناطق الأعمال', 'tr' => 'İş bölgeleri arasında en hızlı yol', 'en' => 'Fastest way between business areas'],
                'body' => [
                    'ar' => 'في شبكتنا: تقسيم، وغايرتبه، وليفنت على مترو M2. في صفحة "الطريق" اختر "الأسرع". الأوقات تقريبية ولا تشمل الانتظار.',
                    'tr' => 'Ağımızda: Taksim, Gayrettepe ve Levent, M2 metrosu üzerinde. "Yol" sayfasında "En hızlı"yı seçin. Süreler yaklaşıktır, bekleme dahil değildir.',
                    'en' => 'In our network: Taksim, Gayrettepe and Levent, on the M2 metro. On Route, choose "Fastest". Times are approximate and do not include waiting.',
                ],
                'source_name' => 'TripMate',
                'source_url' => '/route?from=hub:taksim&to=hub:levent&pref=fastest',
                'verified_at' => $checked,
            ],
            [
                'heading' => ['ar' => 'المطاران', 'tr' => 'İki havalimanı', 'en' => 'The two airports'],
                'body' => [
                    'ar' => 'في إسطنبول مطاران: مطار إسطنبول (IST) وصبيحة كوكجن (SAW). مترو M11 يربط غايرتبه بمطار إسطنبول. استخدم "ذاهب إلى المطار" لتعرف متى تخرج.',
                    'tr' => 'İstanbul\'da iki havalimanı var: İstanbul Havalimanı (IST) ve Sabiha Gökçen (SAW). M11 metrosu Gayrettepe\'yi İstanbul Havalimanı\'na bağlar. Ne zaman çıkacağınızı "Havalimanına gidiyorum" ile öğrenin.',
                    'en' => 'Istanbul has two airports: Istanbul Airport (IST) and Sabiha Gökçen (SAW). The M11 metro links Gayrettepe with Istanbul Airport. Use "Going to the airport" to know when to leave.',
                ],
                'source_name' => 'İstanbul Havalimanı',
                'source_url' => 'https://www.istairport.com/en/airport/airport-transportation',
                'verified_at' => '2026-12-05',
            ],
            [
                'heading' => ['ar' => 'عندك موعد؟ "الوصول قبل"', 'tr' => 'Toplantınız mı var? "Şu saatte varış"', 'en' => 'A meeting? Use "Arrive by"'],
                'body' => [
                    'ar' => 'في صفحة "الطريق" اكتب الوقت الذي يجب أن تصل فيه. نقول لك متى تخرج، مع 20 دقيقة إضافية. الأوقات تقريبية ولا تشمل الانتظار.',
                    'tr' => '"Yol" sayfasında varmanız gereken saati yazın. Size ne zaman çıkmanız gerektiğini 20 dakika pay ile söyleriz. Süreler yaklaşıktır, bekleme dahil değildir.',
                    'en' => 'On Route, enter the time you must arrive. We tell you when to leave, with 20 minutes extra. Times are approximate and do not include waiting.',
                ],
                'source_name' => 'TripMate',
                'source_url' => '/route',
                'verified_at' => $checked,
            ],
            $istanbulkart,
            $phrases,
            $emergency,
        ],
    ],
    [
        'slug' => 'visitor',
        'audience' => 'visitor',
        'sort' => 3,
        'title' => ['ar' => 'دليل الزائر والعائلة', 'tr' => 'Ziyaretçi ve aile rehberi', 'en' => 'Visitor and family guide'],
        'summary' => [
            'ar' => 'أساسيات اليوم الأول، والأمان، وكيف تقرأ خطتك وتشاركها.',
            'tr' => 'İlk gün için temel bilgiler, güvenlik, planınızı okumak ve paylaşmak.',
            'en' => 'First-day basics, safety, and how to read and share your plan.',
        ],
        'items' => [
            [
                'heading' => ['ar' => 'اليوم الأول', 'tr' => 'İlk gün', 'en' => 'Your first day'],
                'body' => [
                    'ar' => 'وصلت للتو؟ افتح "وصلت للتو" لترى الطرق من المطار إلى مكانك، و"دليل الوصول" لخطوات الساعة الأولى.',
                    'tr' => 'Yeni mi indiniz? Havalimanından gideceğiniz yere yollar için "Yeni indim"i, ilk saat için "Varış rehberi"ni açın.',
                    'en' => 'Just landed? Open "I just landed" for the ways from the airport to your place, and the "Arrival guide" for your first hour.',
                ],
                'source_name' => 'TripMate',
                'source_url' => '/airport/guide',
                'verified_at' => $checked,
            ],
            $istanbulkart,
            $emergency,
            [
                'heading' => ['ar' => 'كيف تقرأ خطتك', 'tr' => 'Planınızı nasıl okursunuz', 'en' => 'How to read your plan'],
                'body' => [
                    'ar' => 'الخطة تعرض المحطات بالترتيب، والطريق بينها، والأوقات. كل الأوقات تقريبية ولا تشمل الانتظار، ونحن لا نتحقق من مواعيد الفتح: تأكد منها قبل الذهاب.',
                    'tr' => 'Plan durakları sırayla, aralarındaki yolu ve saatleri gösterir. Tüm süreler yaklaşıktır, bekleme dahil değildir; açılış saatlerini kontrol etmeyiz: gitmeden önce siz kontrol edin.',
                    'en' => 'A plan shows the stops in order, the way between them, and the times. All times are approximate and do not include waiting, and we do not check opening hours: check them before you go.',
                ],
                'source_name' => 'TripMate',
                'source_url' => '/plan',
                'verified_at' => $checked,
            ],
            [
                'heading' => ['ar' => 'شارك رحلتك', 'tr' => 'Gezinizi paylaşın', 'en' => 'Share your trip'],
                'body' => [
                    'ar' => 'احفظ الخطة في "رحلاتي"، ثم فعّل "مشاركة" لتحصل على رابط عام. إذا أوقفت المشاركة يتوقف الرابط عن العمل.',
                    'tr' => 'Planı "Gezilerim"e kaydedin, sonra herkese açık bir bağlantı için "Paylaş"ı açın. Paylaşımı kapatırsanız bağlantı çalışmaz.',
                    'en' => 'Save the plan in "My trips", then turn on "Share" to get a public link. Turn sharing off and the link stops working.',
                ],
                'source_name' => 'TripMate',
                'source_url' => '/trips',
                'verified_at' => $checked,
            ],
            $driverCard,
            $phrases,
        ],
    ],
];
