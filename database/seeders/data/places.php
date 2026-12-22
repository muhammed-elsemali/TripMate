<?php

/*
 * TripMate — 24 well-known places in Istanbul.
 *
 * RULES FOR THIS FILE
 * - Only well-established facts: what the place is, its district, its category.
 * - NO opening hours and NO ticket prices (they change often). Only a rough price_level.
 * - price_level, visit_minutes, family_friendly and indoor are our own estimates.
 * - Coordinates (lat, lng) are APPROXIMATE (good enough to open the right area in Google Maps).
 *   They must be checked by a human before release.
 * - last_verified_at stays empty until a human checks each place.
 */

return [

    // ======================= Religious =======================
    [
        'slug' => 'ayasofya',
        'category' => 'religious', 'area' => 'fatih',
        'lat' => 41.008600, 'lng' => 28.980200,
        'price_level' => 'high', 'visit_minutes' => 60,
        'family_friendly' => true, 'indoor' => true, 'featured' => true,
        'name' => ['ar' => 'آيا صوفيا', 'tr' => 'Ayasofya', 'en' => 'Hagia Sophia'],
        'summary' => [
            'ar' => 'أشهر معالم إسطنبول، بقبّته الضخمة وتاريخه الممتد لنحو 1500 عام.',
            'tr' => 'Dev kubbesi ve yaklaşık 1500 yıllık geçmişiyle İstanbul\'un en ünlü yapısı.',
            'en' => 'Istanbul\'s most famous landmark, with a giant dome and about 1,500 years of history.',
        ],
        'description' => [
            'ar' => 'بُني في القرن السادس الميلادي في عهد الإمبراطور جستنيان كنيسةً، ثم صار مسجداً بعد فتح إسطنبول عام 1453. تحوّل إلى متحف عام 1934، وعاد مسجداً عام 2020.',
            'tr' => '6. yüzyılda İmparator Justinianus döneminde kilise olarak yapıldı, 1453\'teki fetihten sonra camiye dönüştürüldü. 1934\'te müze oldu, 2020\'de yeniden cami olarak ibadete açıldı.',
            'en' => 'Built as a church in the 6th century under Emperor Justinian, it became a mosque after the conquest of 1453. It was a museum from 1934 and became a mosque again in 2020.',
        ],
        'tip' => [
            'ar' => 'إنه مسجد عامل: البس ملابس محتشمة، وعلى النساء تغطية الشعر، وتجنّب أوقات الصلاة.',
            'tr' => 'İbadete açık bir camidir: kapalı kıyafetler giyin, kadınlar başlarını örtsün ve namaz vakitlerinden kaçının.',
            'en' => 'It is a working mosque: dress modestly, women should cover their hair, and avoid prayer times.',
        ],
    ],
    [
        'slug' => 'sultanahmet-camii',
        'category' => 'religious', 'area' => 'fatih',
        'lat' => 41.005400, 'lng' => 28.976800,
        'price_level' => 'free', 'visit_minutes' => 45,
        'family_friendly' => true, 'indoor' => true, 'featured' => false,
        'name' => ['ar' => 'جامع السلطان أحمد (المسجد الأزرق)', 'tr' => 'Sultanahmet Camii', 'en' => 'Blue Mosque (Sultan Ahmed Mosque)'],
        'summary' => [
            'ar' => 'جامع عثماني بستّ مآذن، اشتهر باسم «المسجد الأزرق» بسبب بلاطه الأزرق.',
            'tr' => 'Altı minareli Osmanlı camisi; iç mekândaki mavi çinileri yüzünden "Mavi Cami" olarak da bilinir.',
            'en' => 'An Ottoman mosque with six minarets, nicknamed the "Blue Mosque" for its blue tiles.',
        ],
        'description' => [
            'ar' => 'بناه السلطان أحمد الأول بين عامي 1609 و1616، والمعمار هو صدفكار محمد آغا. يزيّن داخله آلاف من بلاطات إزنيق.',
            'tr' => 'Sultan I. Ahmed tarafından 1609–1616 yılları arasında yaptırıldı; mimarı Sedefkâr Mehmed Ağa\'dır. İçi binlerce İznik çinisiyle süslüdür.',
            'en' => 'Built for Sultan Ahmed I between 1609 and 1616 by the architect Sedefkâr Mehmed Ağa. The interior is decorated with thousands of Iznik tiles.',
        ],
        'tip' => [
            'ar' => 'يقع مقابل آيا صوفيا، فيمكنك زيارتهما في الصباح نفسه.',
            'tr' => 'Ayasofya\'nın tam karşısındadır; ikisini aynı sabah gezebilirsiniz.',
            'en' => 'It faces Hagia Sophia, so you can visit both in the same morning.',
        ],
    ],
    [
        'slug' => 'suleymaniye-camii',
        'category' => 'religious', 'area' => 'fatih',
        'lat' => 41.016200, 'lng' => 28.964000,
        'price_level' => 'free', 'visit_minutes' => 45,
        'family_friendly' => true, 'indoor' => true, 'featured' => false,
        'name' => ['ar' => 'جامع السليمانية', 'tr' => 'Süleymaniye Camii', 'en' => 'Süleymaniye Mosque'],
        'summary' => [
            'ar' => 'تحفة المعمار سنان على تلّة تطلّ على القرن الذهبي.',
            'tr' => 'Haliç\'e bakan bir tepede, Mimar Sinan\'ın başyapıtlarından biri.',
            'en' => 'A masterpiece by the architect Sinan on a hill above the Golden Horn.',
        ],
        'description' => [
            'ar' => 'بناه المعمار سنان للسلطان سليمان القانوني، واكتمل عام 1557. في حديقته ضريحا السلطان سليمان وزوجته خُرّم سلطان.',
            'tr' => 'Mimar Sinan tarafından Kanuni Sultan Süleyman için yapıldı ve 1557\'de tamamlandı. Bahçesinde Kanuni ile Hürrem Sultan\'ın türbeleri bulunur.',
            'en' => 'Built by Sinan for Suleiman the Magnificent and completed in 1557. Suleiman and Hürrem Sultan are buried in tombs in its garden.',
        ],
        'tip' => [
            'ar' => 'اذهب إلى الساحة الخلفية للمسجد لمشاهدة منظر رائع للقرن الذهبي.',
            'tr' => 'Haliç manzarası için caminin arka avlusuna gidin.',
            'en' => 'Walk to the back terrace of the mosque for a great view of the Golden Horn.',
        ],
    ],
    [
        'slug' => 'eyup-sultan-camii',
        'category' => 'religious', 'area' => 'eyupsultan',
        'lat' => 41.048000, 'lng' => 28.933600,
        'price_level' => 'free', 'visit_minutes' => 60,
        'family_friendly' => true, 'indoor' => true, 'featured' => false,
        'name' => ['ar' => 'جامع أبي أيوب الأنصاري', 'tr' => 'Eyüp Sultan Camii', 'en' => 'Eyüp Sultan Mosque'],
        'summary' => [
            'ar' => 'جامع وضريح الصحابي أبي أيوب الأنصاري، من أكثر الأماكن روحانية في إسطنبول.',
            'tr' => 'Sahabe Ebu Eyyub el-Ensari\'nin türbesinin yanındaki cami; İstanbul\'un en manevi mekânlarından.',
            'en' => 'The mosque beside the tomb of Abu Ayyub al-Ansari, a companion of the Prophet — one of Istanbul\'s most spiritual places.',
        ],
        'description' => [
            'ar' => 'يقع بجانب ضريح الصحابي أبي أيوب الأنصاري على ضفة القرن الذهبي. يُعدّ من أوائل المساجد التي بناها العثمانيون بعد فتح إسطنبول.',
            'tr' => 'Haliç kıyısında, Ebu Eyyub el-Ensari\'nin türbesinin yanındadır. Fetihten sonra Osmanlıların İstanbul\'da yaptırdığı ilk camilerdendir.',
            'en' => 'It stands next to the tomb of Abu Ayyub al-Ansari on the Golden Horn. It was one of the first mosques the Ottomans built in Istanbul after the conquest.',
        ],
        'tip' => [
            'ar' => 'اركب التلفريك من قرب المسجد إلى تلّة بيير لوتي لمشاهدة القرن الذهبي.',
            'tr' => 'Haliç manzarası için caminin yakınından teleferikle Pierre Loti Tepesi\'ne çıkın.',
            'en' => 'Take the cable car from near the mosque up to Pierre Loti Hill for a view of the Golden Horn.',
        ],
    ],

    // ======================= Historic =======================
    [
        'slug' => 'topkapi-sarayi',
        'category' => 'historic', 'area' => 'fatih',
        'lat' => 41.011500, 'lng' => 28.983400,
        'price_level' => 'high', 'visit_minutes' => 180,
        'family_friendly' => true, 'indoor' => false, 'featured' => true,
        'name' => ['ar' => 'قصر طوب قابي', 'tr' => 'Topkapı Sarayı', 'en' => 'Topkapı Palace'],
        'summary' => [
            'ar' => 'قصر السلاطين العثمانيين لنحو 400 عام، واليوم متحف كبير بحدائق تطل على البوسفور.',
            'tr' => 'Yaklaşık 400 yıl Osmanlı padişahlarının sarayı; bugün Boğaz\'a bakan avlularıyla büyük bir müze.',
            'en' => 'Home of the Ottoman sultans for about 400 years, now a large museum with courtyards above the Bosphorus.',
        ],
        'description' => [
            'ar' => 'بدأ بناؤه بعد فتح إسطنبول في عهد السلطان محمد الفاتح. يضم الحرملك والخزينة وجناح الأمانات المقدسة.',
            'tr' => 'Fatih Sultan Mehmed döneminde, fetihten sonra yapılmaya başlandı. Harem, Hazine ve Kutsal Emanetler Dairesi gibi bölümleri vardır.',
            'en' => 'Construction began after the conquest, under Sultan Mehmed II. It includes the Harem, the Treasury and the Chamber of Sacred Relics.',
        ],
        'tip' => [
            'ar' => 'القصر واسع جداً: تعال مبكراً والبس حذاءً مريحاً.',
            'tr' => 'Saray çok büyük: erken gelin ve rahat ayakkabı giyin.',
            'en' => 'The palace is very large: come early and wear comfortable shoes.',
        ],
    ],
    [
        'slug' => 'yerebatan-sarnici',
        'category' => 'historic', 'area' => 'fatih',
        'lat' => 41.008400, 'lng' => 28.977900,
        'price_level' => 'high', 'visit_minutes' => 45,
        'family_friendly' => true, 'indoor' => true, 'featured' => true,
        'name' => ['ar' => 'صهريج البازيليك', 'tr' => 'Yerebatan Sarnıcı', 'en' => 'Basilica Cistern'],
        'summary' => [
            'ar' => 'خزان مياه بيزنطي تحت الأرض، تحمل سقفَه مئات الأعمدة.',
            'tr' => 'Tavanı yüzlerce sütunla taşınan, yer altındaki Bizans dönemi su sarnıcı.',
            'en' => 'An underground Byzantine water cistern whose roof rests on hundreds of columns.',
        ],
        'description' => [
            'ar' => 'بُني في القرن السادس الميلادي في عهد جستنيان لتخزين مياه المدينة. أشهر ما فيه قاعدتا عمودين على شكل رأس ميدوسا.',
            'tr' => '6. yüzyılda Justinianus döneminde şehrin suyunu depolamak için yapıldı. En ünlü parçaları Medusa başlı iki sütun kaidesidir.',
            'en' => 'Built in the 6th century under Justinian to store the city\'s water. Its most famous features are two column bases carved as Medusa heads.',
        ],
        'tip' => [
            'ar' => 'المكان رطب وخافت الإضاءة، وهو مكان جيد للهروب من حرّ الصيف.',
            'tr' => 'İçerisi serin, nemli ve loştur; yaz sıcağından kaçmak için iyi bir yer.',
            'en' => 'It is cool, damp and dim inside — a good escape from the summer heat.',
        ],
    ],
    [
        'slug' => 'galata-kulesi',
        'category' => 'historic', 'area' => 'beyoglu',
        'lat' => 41.025600, 'lng' => 28.974100,
        'price_level' => 'high', 'visit_minutes' => 45,
        'family_friendly' => true, 'indoor' => false, 'featured' => true,
        'name' => ['ar' => 'برج غلطة', 'tr' => 'Galata Kulesi', 'en' => 'Galata Tower'],
        'summary' => [
            'ar' => 'برج حجري من العصور الوسطى، شرفته تطل على إسطنبول من كل الجهات.',
            'tr' => 'Seyir terasından İstanbul\'u dört bir yandan gösteren Orta Çağ\'dan kalma taş kule.',
            'en' => 'A medieval stone tower whose balcony shows Istanbul in every direction.',
        ],
        'description' => [
            'ar' => 'بناه الجنويون عام 1348 فوق حي غلطة. من شرفته ترى القرن الذهبي والبوسفور والمدينة القديمة.',
            'tr' => 'Cenevizliler tarafından 1348\'de Galata\'nın üst kısmına yapıldı. Terasından Haliç, Boğaz ve Tarihi Yarımada görünür.',
            'en' => 'Built by the Genoese in 1348 above the Galata district. From its balcony you see the Golden Horn, the Bosphorus and the old city.',
        ],
        'tip' => [
            'ar' => 'يكون الطابور طويلاً قبل الغروب. بعد الزيارة انزل مشياً إلى كاراكوي.',
            'tr' => 'Gün batımından önce kuyruk uzun olur. Ziyaretten sonra yokuştan Karaköy\'e yürüyebilirsiniz.',
            'en' => 'The queue is long before sunset. Afterwards, walk downhill to Karaköy.',
        ],
    ],
    [
        'slug' => 'dolmabahce-sarayi',
        'category' => 'historic', 'area' => 'besiktas',
        'lat' => 41.039100, 'lng' => 29.000400,
        'price_level' => 'high', 'visit_minutes' => 120,
        'family_friendly' => true, 'indoor' => true, 'featured' => false,
        'name' => ['ar' => 'قصر دولمة بهجة', 'tr' => 'Dolmabahçe Sarayı', 'en' => 'Dolmabahçe Palace'],
        'summary' => [
            'ar' => 'قصر عثماني فخم على شاطئ البوسفور، بطراز أوروبي.',
            'tr' => 'Boğaz kıyısında, Avrupa üslubunda görkemli bir Osmanlı sarayı.',
            'en' => 'A grand Ottoman palace on the Bosphorus shore, built in European styles.',
        ],
        'description' => [
            'ar' => 'بُني بين 1843 و1856 في عهد السلطان عبد المجيد، وصار مقر السلاطين بدلاً من طوب قابي. توفي فيه أتاتورك عام 1938.',
            'tr' => 'Sultan Abdülmecid döneminde 1843–1856 yılları arasında yapıldı ve Topkapı\'nın yerine padişahların sarayı oldu. Atatürk 1938\'de burada vefat etti.',
            'en' => 'Built between 1843 and 1856 under Sultan Abdülmecid, it replaced Topkapı as the sultans\' palace. Atatürk died here in 1938.',
        ],
        'tip' => [
            'ar' => 'بعد الزيارة امشِ على الشاطئ إلى بشكطاش لتناول الطعام.',
            'tr' => 'Ziyaretten sonra sahil boyunca Beşiktaş\'a yürüyüp yemek yiyebilirsiniz.',
            'en' => 'After your visit, walk along the shore to Beşiktaş for something to eat.',
        ],
    ],
    [
        'slug' => 'rumeli-hisari',
        'category' => 'historic', 'area' => 'sariyer',
        'lat' => 41.084700, 'lng' => 29.056700,
        'price_level' => 'medium', 'visit_minutes' => 60,
        'family_friendly' => true, 'indoor' => false, 'featured' => false,
        'name' => ['ar' => 'قلعة روملي حصار', 'tr' => 'Rumeli Hisarı', 'en' => 'Rumeli Fortress'],
        'summary' => [
            'ar' => 'قلعة بناها السلطان محمد الفاتح في أضيق نقطة من البوسفور.',
            'tr' => 'Fatih Sultan Mehmed\'in Boğaz\'ın en dar yerine yaptırdığı hisar.',
            'en' => 'A fortress built by Sultan Mehmed II at the narrowest point of the Bosphorus.',
        ],
        'description' => [
            'ar' => 'بُنيت عام 1452، أي قبل فتح إسطنبول بعام، للسيطرة على مرور السفن في البوسفور. أسوارها وأبراجها تطل على الماء مباشرة.',
            'tr' => 'İstanbul\'un fethinden bir yıl önce, 1452\'de, Boğaz\'dan geçen gemileri kontrol etmek için yapıldı. Surları ve kuleleri doğrudan denize bakar.',
            'en' => 'Built in 1452, a year before the conquest of Istanbul, to control ships on the Bosphorus. Its walls and towers rise straight above the water.',
        ],
        'tip' => [
            'ar' => 'فيها درج حجري شديد الانحدار، فانتبه مع الأطفال.',
            'tr' => 'Dik taş merdivenler var; çocuklarla dikkatli olun.',
            'en' => 'There are steep stone stairs, so take care with children.',
        ],
    ],
    [
        'slug' => 'kiz-kulesi',
        'category' => 'historic', 'area' => 'uskudar',
        'lat' => 41.021100, 'lng' => 29.004100,
        'price_level' => 'high', 'visit_minutes' => 60,
        'family_friendly' => true, 'indoor' => false, 'featured' => true,
        'name' => ['ar' => 'برج الفتاة', 'tr' => 'Kız Kulesi', 'en' => 'Maiden\'s Tower'],
        'summary' => [
            'ar' => 'برج صغير على جزيرة صخرية في البوسفور قبالة أسكودار.',
            'tr' => 'Üsküdar açıklarında, Boğaz\'daki küçük bir adacığın üzerindeki kule.',
            'en' => 'A small tower on a rocky islet in the Bosphorus, off Üsküdar.',
        ],
        'description' => [
            'ar' => 'من أشهر رموز إسطنبول، وله حكايات وأساطير كثيرة. أُعيد افتتاحه متحفاً عام 2023 بعد الترميم.',
            'tr' => 'İstanbul\'un en bilinen simgelerinden biridir ve hakkında birçok efsane anlatılır. Restorasyondan sonra 2023\'te müze olarak yeniden açıldı.',
            'en' => 'One of Istanbul\'s best-known symbols, with many legends about it. It reopened as a museum in 2023 after restoration.',
        ],
        'tip' => [
            'ar' => 'تصل إليه بالقارب من ساحل أسكودار. منظر الغروب من الشاطئ جميل جداً.',
            'tr' => 'Üsküdar sahilinden tekneyle gidilir. Sahilden gün batımı manzarası çok güzeldir.',
            'en' => 'You reach it by boat from the Üsküdar shore. The sunset seen from the shore is beautiful.',
        ],
    ],
    [
        'slug' => 'sultanahmet-meydani',
        'category' => 'historic', 'area' => 'fatih',
        'lat' => 41.006300, 'lng' => 28.975300,
        'price_level' => 'free', 'visit_minutes' => 30,
        'family_friendly' => true, 'indoor' => false, 'featured' => false,
        'name' => ['ar' => 'ميدان السلطان أحمد (الهيبودروم)', 'tr' => 'Sultanahmet Meydanı', 'en' => 'Hippodrome (Sultanahmet Square)'],
        'summary' => [
            'ar' => 'ميدان سباق العربات البيزنطي القديم، وفيه مسلّة مصرية وعمود الأفاعي.',
            'tr' => 'Bizans döneminin at yarışı alanı; Dikilitaş ve Yılanlı Sütun buradadır.',
            'en' => 'The old Byzantine chariot-racing ground, with an Egyptian obelisk and the Serpent Column.',
        ],
        'description' => [
            'ar' => 'كان الهيبودروم مركز الحياة العامة في القسطنطينية. بقي منه اليوم المسلة المصرية وعمود الأفاعي والسبيل الألماني.',
            'tr' => 'Hipodrom, Konstantinopolis\'te halkın toplandığı merkezdi. Bugün Dikilitaş, Yılanlı Sütun ve Alman Çeşmesi ayaktadır.',
            'en' => 'The Hippodrome was the centre of public life in Constantinople. Today the Egyptian Obelisk, the Serpent Column and the German Fountain remain.',
        ],
        'tip' => [
            'ar' => 'يقع بين المسجد الأزرق وآيا صوفيا، ويمكن رؤيته مجاناً في أي وقت.',
            'tr' => 'Sultanahmet Camii ile Ayasofya arasındadır ve ücretsiz gezilebilir.',
            'en' => 'It lies between the Blue Mosque and Hagia Sophia and is free to walk around.',
        ],
    ],

    // ======================= Museum =======================
    [
        'slug' => 'istanbul-arkeoloji-muzeleri',
        'category' => 'museum', 'area' => 'fatih',
        'lat' => 41.011700, 'lng' => 28.981300,
        'price_level' => 'medium', 'visit_minutes' => 120,
        'family_friendly' => true, 'indoor' => true, 'featured' => false,
        'name' => ['ar' => 'متاحف إسطنبول الأثرية', 'tr' => 'İstanbul Arkeoloji Müzeleri', 'en' => 'Istanbul Archaeology Museums'],
        'summary' => [
            'ar' => 'ثلاثة متاحف في مجمع واحد، فيها آثار من حضارات كثيرة.',
            'tr' => 'Bir arada üç müze; birçok uygarlıktan eserler sergilenir.',
            'en' => 'Three museums in one complex, with finds from many civilisations.',
        ],
        'description' => [
            'ar' => 'أسسه الرسام وعالم الآثار عثمان حمدي بك، وافتُتح المبنى الرئيسي عام 1891. أشهر قطعه «تابوت الإسكندر».',
            'tr' => 'Ressam ve arkeolog Osman Hamdi Bey tarafından kuruldu; ana bina 1891\'de açıldı. En ünlü eseri İskender Lahdi\'dir.',
            'en' => 'Founded by the painter and archaeologist Osman Hamdi Bey; the main building opened in 1891. Its most famous piece is the Alexander Sarcophagus.',
        ],
        'tip' => [
            'ar' => 'المدخل من جهة حديقة غولهانه، قريباً من قصر طوب قابي.',
            'tr' => 'Girişi Gülhane Parkı tarafındadır, Topkapı Sarayı\'na çok yakındır.',
            'en' => 'The entrance is on the Gülhane Park side, very close to Topkapı Palace.',
        ],
    ],
    [
        'slug' => 'istanbul-modern',
        'category' => 'museum', 'area' => 'beyoglu',
        'lat' => 41.026600, 'lng' => 28.982900,
        'price_level' => 'high', 'visit_minutes' => 90,
        'family_friendly' => true, 'indoor' => true, 'featured' => false,
        'name' => ['ar' => 'متحف إسطنبول للفن الحديث', 'tr' => 'İstanbul Modern', 'en' => 'Istanbul Modern'],
        'summary' => [
            'ar' => 'متحف للفن الحديث والمعاصر على شاطئ كاراكوي.',
            'tr' => 'Karaköy sahilinde modern ve çağdaş sanat müzesi.',
            'en' => 'A museum of modern and contemporary art on the Karaköy waterfront.',
        ],
        'description' => [
            'ar' => 'يعرض أعمال فنانين أتراك وعالميين. انتقل عام 2023 إلى مبنى جديد صمّمه المعماري رينزو بيانو.',
            'tr' => 'Türk ve dünya sanatçılarının eserlerini sergiler. 2023\'te mimar Renzo Piano\'nun tasarladığı yeni binasına taşındı.',
            'en' => 'It shows work by Turkish and international artists. In 2023 it moved into a new building designed by Renzo Piano.',
        ],
        'tip' => [
            'ar' => 'مكان جيد في يوم ممطر، ومنظر البوسفور من المبنى جميل.',
            'tr' => 'Yağmurlu bir gün için iyi bir seçenek; binadan Boğaz manzarası da güzel.',
            'en' => 'A good choice on a rainy day, with nice Bosphorus views from the building.',
        ],
    ],
    [
        'slug' => 'rahmi-m-koc-muzesi',
        'category' => 'museum', 'area' => 'beyoglu',
        'lat' => 41.042300, 'lng' => 28.949000,
        'price_level' => 'medium', 'visit_minutes' => 120,
        'family_friendly' => true, 'indoor' => true, 'featured' => false,
        'name' => ['ar' => 'متحف رحمي م. كوتش', 'tr' => 'Rahmi M. Koç Müzesi', 'en' => 'Rahmi M. Koç Museum'],
        'summary' => [
            'ar' => 'متحف للنقل والصناعة: سيارات وقطارات وسفن وطائرات.',
            'tr' => 'Ulaşım ve sanayi müzesi: otomobiller, trenler, gemiler ve uçaklar.',
            'en' => 'A museum of transport and industry: cars, trains, ships and planes.',
        ],
        'description' => [
            'ar' => 'يقع على ضفة القرن الذهبي في حي هاسكوي. يحبه الأطفال والكبار لأنه مليء بالآلات الحقيقية.',
            'tr' => 'Haliç kıyısında, Hasköy\'dedir. Gerçek makinelerle dolu olduğu için çocuklar da büyükler de çok sever.',
            'en' => 'It is on the Golden Horn in Hasköy. Children and adults love it because it is full of real machines.',
        ],
        'tip' => [
            'ar' => 'من أفضل الخيارات لعائلة معها أطفال.',
            'tr' => 'Çocuklu aileler için en iyi seçeneklerden biri.',
            'en' => 'One of the best choices for families with children.',
        ],
    ],

    // ======================= Shopping =======================
    [
        'slug' => 'kapalicarsi',
        'category' => 'shopping', 'area' => 'fatih',
        'lat' => 41.010700, 'lng' => 28.968000,
        'price_level' => 'free', 'visit_minutes' => 90,
        'family_friendly' => true, 'indoor' => true, 'featured' => true,
        'name' => ['ar' => 'البازار الكبير (السوق المسقوف)', 'tr' => 'Kapalıçarşı', 'en' => 'Grand Bazaar'],
        'summary' => [
            'ar' => 'من أقدم وأكبر الأسواق المسقوفة في العالم، بآلاف المحلات.',
            'tr' => 'Binlerce dükkânıyla dünyanın en eski ve en büyük kapalı çarşılarından biri.',
            'en' => 'One of the oldest and largest covered markets in the world, with thousands of shops.',
        ],
        'description' => [
            'ar' => 'بدأ بناؤه في عهد السلطان محمد الفاتح في القرن الخامس عشر. فيه السجاد والذهب والفوانيس والجلود والتحف.',
            'tr' => '15. yüzyılda Fatih Sultan Mehmed döneminde kurulmaya başlandı. Halı, mücevher, lamba, deri ve antika satan dükkânlar vardır.',
            'en' => 'It was started under Sultan Mehmed II in the 15th century. You will find carpets, jewellery, lamps, leather and antiques.',
        ],
        'tip' => [
            'ar' => 'المساومة أمر عادي هنا. احفظ رقم البوابة التي دخلت منها حتى لا تضيع.',
            'tr' => 'Pazarlık yapmak normaldir. Kaybolmamak için girdiğiniz kapının numarasını aklınızda tutun.',
            'en' => 'Bargaining is normal here. Remember the number of the gate you came in through so you don\'t get lost.',
        ],
    ],
    [
        'slug' => 'misir-carsisi',
        'category' => 'shopping', 'area' => 'fatih',
        'lat' => 41.016600, 'lng' => 28.970600,
        'price_level' => 'free', 'visit_minutes' => 45,
        'family_friendly' => true, 'indoor' => true, 'featured' => false,
        'name' => ['ar' => 'سوق التوابل (السوق المصري)', 'tr' => 'Mısır Çarşısı', 'en' => 'Spice Bazaar'],
        'summary' => [
            'ar' => 'سوق مسقوف للتوابل والحلقوم والفواكه المجففة في أمينونو.',
            'tr' => 'Eminönü\'nde baharat, lokum ve kuru meyve satılan kapalı çarşı.',
            'en' => 'A covered market in Eminönü for spices, Turkish delight and dried fruit.',
        ],
        'description' => [
            'ar' => 'بُني في القرن السابع عشر ضمن مجمّع الجامع الجديد (يني جامع). سُمّي «المصري» لأن بضائعه كانت تأتي من مصر.',
            'tr' => '17. yüzyılda Yeni Cami külliyesinin bir parçası olarak yapıldı. Adını, mallarının Mısır\'dan gelmesinden alır.',
            'en' => 'It was built in the 17th century as part of the New Mosque (Yeni Cami) complex. Its Turkish name, "Egyptian Bazaar", comes from goods once shipped from Egypt.',
        ],
        'tip' => [
            'ar' => 'اطلب التذوق قبل الشراء، وقارن الأسعار بين أكثر من محل.',
            'tr' => 'Almadan önce tadına bakın ve birkaç dükkânın fiyatını karşılaştırın.',
            'en' => 'Ask to taste before you buy and compare prices between a few shops.',
        ],
    ],
    [
        'slug' => 'istiklal-caddesi',
        'category' => 'shopping', 'area' => 'beyoglu',
        'lat' => 41.034000, 'lng' => 28.978000,
        'price_level' => 'free', 'visit_minutes' => 90,
        'family_friendly' => true, 'indoor' => false, 'featured' => false,
        'name' => ['ar' => 'شارع الاستقلال', 'tr' => 'İstiklal Caddesi', 'en' => 'İstiklal Avenue'],
        'summary' => [
            'ar' => 'شارع مشاة طويل بين ميدان تقسيم ونفق، مليء بالمحلات والمقاهي.',
            'tr' => 'Taksim Meydanı ile Tünel arasında, dükkân ve kafelerle dolu uzun bir yaya caddesi.',
            'en' => 'A long pedestrian street between Taksim Square and Tünel, full of shops and cafés.',
        ],
        'description' => [
            'ar' => 'من أشهر شوارع إسطنبول، تحيط به مبانٍ تاريخية جميلة. يسير فيه الترام الأحمر القديم (الترام الحنيني).',
            'tr' => 'İstanbul\'un en ünlü caddelerinden biridir ve tarihi binalarla çevrilidir. Ortasından kırmızı nostaljik tramvay geçer.',
            'en' => 'One of Istanbul\'s most famous streets, lined with historic buildings. The red nostalgic tram runs along it.',
        ],
        'tip' => [
            'ar' => 'يزدحم كثيراً في مساء عطلة نهاية الأسبوع، فانتبه لحقيبتك.',
            'tr' => 'Hafta sonu akşamları çok kalabalık olur; çantanıza dikkat edin.',
            'en' => 'It gets very crowded on weekend evenings, so keep an eye on your bag.',
        ],
    ],

    // ======================= Food =======================
    [
        'slug' => 'kadikoy-carsisi',
        'category' => 'food', 'area' => 'kadikoy',
        'lat' => 40.990500, 'lng' => 29.025500,
        'price_level' => 'low', 'visit_minutes' => 90,
        'family_friendly' => true, 'indoor' => false, 'featured' => false,
        'name' => ['ar' => 'سوق قاضي كوي', 'tr' => 'Kadıköy Çarşısı', 'en' => 'Kadıköy Market'],
        'summary' => [
            'ar' => 'شوارع سوق مفعمة بالحياة في الجانب الآسيوي، للسمك والأجبان والمخللات والحلويات.',
            'tr' => 'Anadolu Yakası\'nda balık, peynir, turşu ve tatlı satan canlı çarşı sokakları.',
            'en' => 'Lively market streets on the Asian side, with fish, cheese, pickles and sweets.',
        ],
        'description' => [
            'ar' => 'يقع قرب رصيف عبّارات قاضي كوي. مكان مثالي لتذوّق الأكل التركي اليومي مع أهل المدينة.',
            'tr' => 'Kadıköy vapur iskelesinin hemen yakınındadır. Şehir halkıyla birlikte günlük Türk mutfağını tatmak için ideal bir yer.',
            'en' => 'It is right by the Kadıköy ferry pier. A great place to taste everyday Turkish food alongside locals.',
        ],
        'tip' => [
            'ar' => 'تعال بالعبّارة من أمينونو أو كاراكوي، فالرحلة نفسها جميلة.',
            'tr' => 'Eminönü ya da Karaköy\'den vapurla gelin; yolculuğun kendisi de çok keyifli.',
            'en' => 'Come by ferry from Eminönü or Karaköy — the trip itself is lovely.',
        ],
    ],
    [
        'slug' => 'eminonu-balik-ekmek',
        'category' => 'food', 'area' => 'fatih',
        'lat' => 41.017500, 'lng' => 28.973000,
        'price_level' => 'low', 'visit_minutes' => 30,
        'family_friendly' => true, 'indoor' => false, 'featured' => false,
        'name' => ['ar' => 'ساندويتش السمك في أمينونو', 'tr' => 'Eminönü Balık Ekmek', 'en' => 'Eminönü Fish Sandwiches'],
        'summary' => [
            'ar' => 'ساندويتش السمك المشوي (بالق إكمك) على الواجهة البحرية قرب جسر غلطة.',
            'tr' => 'Galata Köprüsü yanındaki sahilde meşhur balık ekmek.',
            'en' => 'The famous grilled-fish sandwich (balık ekmek) on the waterfront by the Galata Bridge.',
        ],
        'description' => [
            'ar' => '«بالق إكمك» يعني «سمك وخبز»، وهو من أشهر الأكلات الشعبية في إسطنبول. تُباع على واجهة أمينونو البحرية مع مخلل اللفت.',
            'tr' => 'Balık ekmek İstanbul\'un en bilinen sokak lezzetlerindendir. Eminönü sahilinde, yanında turşu suyuyla satılır.',
            'en' => '"Balık ekmek" means "fish and bread" and is one of Istanbul\'s best-known street foods. It is sold on the Eminönü waterfront, often with pickle juice on the side.',
        ],
        'tip' => [
            'ar' => 'كُله وأنت تشاهد العبّارات ومنظر غلطة على الجهة الأخرى.',
            'tr' => 'Vapurları ve karşıdaki Galata manzarasını izleyerek yiyin.',
            'en' => 'Eat it while watching the ferries and the view of Galata across the water.',
        ],
    ],

    // ======================= Nature =======================
    [
        'slug' => 'gulhane-parki',
        'category' => 'nature', 'area' => 'fatih',
        'lat' => 41.013200, 'lng' => 28.981400,
        'price_level' => 'free', 'visit_minutes' => 45,
        'family_friendly' => true, 'indoor' => false, 'featured' => false,
        'name' => ['ar' => 'حديقة غولهانه', 'tr' => 'Gülhane Parkı', 'en' => 'Gülhane Park'],
        'summary' => [
            'ar' => 'حديقة خضراء هادئة بجانب قصر طوب قابي، وسط المدينة القديمة.',
            'tr' => 'Tarihi Yarımada\'nın ortasında, Topkapı Sarayı\'nın yanında sakin ve yeşil bir park.',
            'en' => 'A quiet green park next to Topkapı Palace, in the heart of the old city.',
        ],
        'description' => [
            'ar' => 'كانت في الماضي جزءاً من الحدائق الخارجية لقصر طوب قابي. في الربيع تمتلئ بأزهار التوليب.',
            'tr' => 'Eskiden Topkapı Sarayı\'nın dış bahçelerinin bir parçasıydı. İlkbaharda lalelerle dolar.',
            'en' => 'It was once part of the outer gardens of Topkapı Palace. In spring it fills with tulips.',
        ],
        'tip' => [
            'ar' => 'استراحة مثالية بين زيارة طوب قابي والمتاحف الأثرية.',
            'tr' => 'Topkapı Sarayı ile Arkeoloji Müzeleri arasında mükemmel bir mola yeri.',
            'en' => 'A perfect break between Topkapı Palace and the Archaeology Museums.',
        ],
    ],
    [
        'slug' => 'emirgan-korusu',
        'category' => 'nature', 'area' => 'sariyer',
        'lat' => 41.108600, 'lng' => 29.053800,
        'price_level' => 'free', 'visit_minutes' => 120,
        'family_friendly' => true, 'indoor' => false, 'featured' => false,
        'name' => ['ar' => 'غابة أميرغان', 'tr' => 'Emirgan Korusu', 'en' => 'Emirgan Park'],
        'summary' => [
            'ar' => 'من أكبر حدائق إسطنبول، على تلّة فوق البوسفور.',
            'tr' => 'Boğaz\'a bakan yamaçta, İstanbul\'un en büyük parklarından biri.',
            'en' => 'One of Istanbul\'s largest parks, on a hillside above the Bosphorus.',
        ],
        'description' => [
            'ar' => 'فيها أشجار كبيرة وبحيرات صغيرة وأكشاك تاريخية. في الربيع تشتهر بأزهار التوليب.',
            'tr' => 'Büyük ağaçları, küçük gölleri ve tarihi köşkleri vardır. İlkbaharda laleleriyle ünlüdür.',
            'en' => 'It has big trees, small ponds and historic pavilions. In spring it is famous for its tulips.',
        ],
        'tip' => [
            'ar' => 'مكان رائع لنزهة عائلية في يوم مشمس.',
            'tr' => 'Güneşli bir günde aile pikniği için harika bir yer.',
            'en' => 'A wonderful spot for a family picnic on a sunny day.',
        ],
    ],
    [
        'slug' => 'camlica-tepesi',
        'category' => 'nature', 'area' => 'uskudar',
        'lat' => 41.027200, 'lng' => 29.069700,
        'price_level' => 'free', 'visit_minutes' => 60,
        'family_friendly' => true, 'indoor' => false, 'featured' => false,
        'name' => ['ar' => 'تلّة تشامليجا', 'tr' => 'Büyük Çamlıca Tepesi', 'en' => 'Çamlıca Hill'],
        'summary' => [
            'ar' => 'تلّة في الجانب الآسيوي، منها ترى البوسفور والمدينة كلها.',
            'tr' => 'Anadolu Yakası\'nda, Boğaz\'ı ve şehri baştan başa gösteren bir tepe.',
            'en' => 'A hill on the Asian side with a view over the Bosphorus and the whole city.',
        ],
        'description' => [
            'ar' => 'من أعلى نقاط إسطنبول، وفيها حدائق ومقاهٍ. بالقرب منها جامع تشامليجا الكبير.',
            'tr' => 'İstanbul\'un en yüksek noktalarından biridir; parkları ve kafeleri vardır. Yakınında Büyük Çamlıca Camii bulunur.',
            'en' => 'One of the highest points in Istanbul, with gardens and cafés. The large Çamlıca Mosque is nearby.',
        ],
        'tip' => [
            'ar' => 'أجمل وقت للزيارة قبل الغروب في يوم صافٍ.',
            'tr' => 'En güzel zaman, açık bir günde gün batımından hemen öncesidir.',
            'en' => 'The best time is just before sunset on a clear day.',
        ],
    ],

    // ======================= Family =======================
    [
        'slug' => 'miniaturk',
        'category' => 'family', 'area' => 'beyoglu',
        'lat' => 41.061700, 'lng' => 28.947900,
        'price_level' => 'medium', 'visit_minutes' => 90,
        'family_friendly' => true, 'indoor' => false, 'featured' => false,
        'name' => ['ar' => 'مينياتورك', 'tr' => 'Miniatürk', 'en' => 'Miniatürk'],
        'summary' => [
            'ar' => 'حديقة في الهواء الطلق فيها مجسّمات صغيرة لأشهر مباني تركيا.',
            'tr' => 'Türkiye\'nin ünlü yapılarının küçük maketlerinin sergilendiği açık hava parkı.',
            'en' => 'An open-air park with small-scale models of famous buildings from Turkey.',
        ],
        'description' => [
            'ar' => 'تقع على ضفة القرن الذهبي. ترى فيها في ساعة واحدة مجسّمات لمعالم من إسطنبول وتركيا والأراضي العثمانية القديمة.',
            'tr' => 'Haliç kıyısındadır. Bir saat içinde İstanbul\'dan, Türkiye\'den ve eski Osmanlı topraklarından yapıların maketlerini görebilirsiniz.',
            'en' => 'It is on the Golden Horn. In about an hour you can see models of landmarks from Istanbul, Turkey and former Ottoman lands.',
        ],
        'tip' => [
            'ar' => 'ممتعة جداً للأطفال، وتساعدهم على التعرف على المعالم قبل زيارتها.',
            'tr' => 'Çocuklar için çok eğlencelidir ve yerleri gezmeden önce tanımalarına yardım eder.',
            'en' => 'Great fun for children, and it helps them recognise places before visiting them.',
        ],
    ],
    [
        'slug' => 'buyukada',
        'category' => 'family', 'area' => 'adalar',
        // The town centre next to the pier (where visitors arrive), not the middle of the island.
        'lat' => 40.875000, 'lng' => 29.092500,
        'price_level' => 'low', 'visit_minutes' => 300,
        'family_friendly' => true, 'indoor' => false, 'featured' => false,
        'name' => ['ar' => 'جزيرة بيوك أدا', 'tr' => 'Büyükada', 'en' => 'Büyükada'],
        'summary' => [
            'ar' => 'أكبر جزر الأميرات: بيوت خشبية قديمة، ولا سيارات خاصة فيها.',
            'tr' => 'Adalar\'ın en büyüğü: eski ahşap köşkler var, özel araba yok.',
            'en' => 'The largest of the Princes\' Islands: old wooden mansions and no private cars.',
        ],
        'description' => [
            'ar' => 'تصل إليها بالعبّارة عبر بحر مرمرة. يتنقل الناس فيها مشياً أو بالدراجات أو بالمركبات الكهربائية.',
            'tr' => 'Marmara Denizi\'nde vapurla gidilir. Adada yürüyerek, bisikletle ya da elektrikli araçlarla dolaşılır.',
            'en' => 'You reach it by ferry across the Sea of Marmara. People get around on foot, by bicycle or in electric vehicles.',
        ],
        'tip' => [
            'ar' => 'خصّص لها نصف يوم على الأقل، وتجنّب عبّارات عطلة نهاية الأسبوع المزدحمة إن استطعت.',
            'tr' => 'En az yarım gün ayırın; mümkünse kalabalık hafta sonu vapurlarından kaçının.',
            'en' => 'Plan at least half a day, and avoid the crowded weekend ferries if you can.',
        ],
    ],
];
