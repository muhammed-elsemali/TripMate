<?php

/*
 * TripMate — travel phrases.
 *
 * RULES FOR THIS FILE
 * - Short, polite, simple standard Turkish. No difficult grammar.
 * - No prices, no opening hours, no facts that change.
 * - Pronunciations are APPROXIMATE helpers (Arabic letters / simple English sounds).
 * - Every Turkish sentence must be checked by a Turkish speaker before release.
 *
 * Format: [slug, Turkish, Arabic, English, pronunciation in Arabic letters, pronunciation in English sounds]
 */

return [

    'basics' => [
        ['hello', 'Merhaba.', 'مرحباً.', 'Hello.', 'مَرْهابا', 'mehr-hah-bah'],
        ['good-morning', 'Günaydın.', 'صباح الخير.', 'Good morning.', 'غونايْدِن', 'gew-nai-dun'],
        ['thank-you', 'Teşekkür ederim.', 'شكراً.', 'Thank you.', 'تَشَكّور إيدَريم', 'teh-shek-kewr eh-deh-rim'],
        ['please', 'Lütfen.', 'من فضلك.', 'Please.', 'لوتْفَن', 'lewt-fen'],
        ['sorry', 'Özür dilerim.', 'أنا آسف.', 'I am sorry.', 'أوزور ديلَريم', 'er-zewr dee-leh-rim'],
        ['excuse-me', 'Affedersiniz.', 'لو سمحت.', 'Excuse me.', 'أفّيدَرْسينيز', 'ahf-feh-der-see-niz'],
        ['yes', 'Evet.', 'نعم.', 'Yes.', 'إيفَت', 'eh-vet'],
        ['no', 'Hayır.', 'لا.', 'No.', 'هايِر', 'hah-yur'],
        ['dont-understand', 'Anlamıyorum.', 'لا أفهم.', 'I do not understand.', 'أنْلامِيُوروم', 'ahn-lah-muh-yo-rum'],
        ['speak-english', 'İngilizce biliyor musunuz?', 'هل تتكلم الإنجليزية؟', 'Do you speak English?', 'إنغيليزجَه بيليُور موسونوز؟', 'in-gee-leez-jeh bee-lee-yor moo-soo-nooz'],
        ['speak-arabic', 'Arapça biliyor musunuz?', 'هل تتكلم العربية؟', 'Do you speak Arabic?', 'أرابْتْشا بيليُور موسونوز؟', 'ah-rahp-chah bee-lee-yor moo-soo-nooz'],
        ['speak-slowly', 'Lütfen yavaş konuşur musunuz?', 'هل يمكنك التكلم ببطء من فضلك؟', 'Could you speak slowly, please?', 'لوتْفَن ياواش كونوشور موسونوز؟', 'lewt-fen yah-vahsh ko-noo-shoor moo-soo-nooz'],
        ['goodbye', 'Hoşça kalın.', 'مع السلامة.', 'Goodbye.', 'هوشْتْشا كالِن', 'hosh-chah kah-lun'],
    ],

    'transport' => [
        ['metro-station', 'Metro istasyonu nerede?', 'أين محطة المترو؟', 'Where is the metro station?', 'مَترو إسْتاسْيونو نَرَدَه؟', 'met-ro is-tahs-yo-noo neh-reh-deh'],
        ['bus-stop', 'Otobüs durağı nerede?', 'أين موقف الحافلة؟', 'Where is the bus stop?', 'أوتوبوس دوراأِ نَرَدَه؟', 'o-to-bews doo-rah-uh neh-reh-deh'],
        ['ferry-pier', 'İskele nerede?', 'أين رصيف العبّارة؟', 'Where is the ferry pier?', 'إسْكَلَه نَرَدَه؟', 'is-keh-leh neh-reh-deh'],
        ['how-to-go', 'Oraya nasıl gidebilirim?', 'كيف أذهب إلى هناك؟', 'How can I get there?', 'أورايا ناسِل غيدَبيليريم؟', 'o-rah-yah nah-sul gee-deh-bee-lee-rim'],
        ['which-stop', 'Hangi durakta inmeliyim?', 'في أي محطة يجب أن أنزل؟', 'Which stop should I get off at?', 'هانْغي دوراكْتا إنْمَلِيِيم؟', 'hahn-gee doo-rahk-tah in-meh-lee-yim'],
        ['istanbulkart', 'Nereden İstanbulkart alabilirim?', 'من أين أشتري بطاقة إسطنبول كارت؟', 'Where can I buy an Istanbulkart?', 'نَرَدَن إسْتانْبولْكارت آلابيليريم؟', 'neh-reh-den is-tahn-bool-kart ah-lah-bee-lee-rim'],
        ['one-ticket', 'Bir bilet, lütfen.', 'تذكرة واحدة من فضلك.', 'One ticket, please.', 'بير بيلَت، لوتْفَن', 'beer bee-let, lewt-fen'],
        ['stop-here', 'Burada durabilir misiniz?', 'هل يمكنك التوقف هنا؟', 'Can you stop here?', 'بورادا دورابيلير ميسينيز؟', 'boo-rah-dah doo-rah-bee-leer mee-see-niz'],
        ['is-it-far', 'Uzak mı?', 'هل هو بعيد؟', 'Is it far?', 'أوزاك مِ؟', 'oo-zahk muh'],
        ['walk-there', 'Yürüyerek gidebilir miyim?', 'هل يمكنني الذهاب مشياً؟', 'Can I walk there?', 'يورويَرَك غيدَبيلير مِيِيم؟', 'yew-rew-yeh-rek gee-deh-bee-leer mee-yim'],
        ['show-map', 'Haritada gösterebilir misiniz?', 'هل يمكنك أن تريني على الخريطة؟', 'Can you show me on the map?', 'هاريتادا غوسْتَرَبيلير ميسينيز؟', 'hah-ree-tah-dah gers-teh-reh-bee-leer mee-see-niz'],
        ['find-taxi', 'Nereden taksi bulabilirim?', 'أين أجد سيارة أجرة؟', 'Where can I find a taxi?', 'نَرَدَن تاكْسي بولابيليريم؟', 'neh-reh-den tahk-see boo-lah-bee-lee-rim'],
    ],

    'food' => [
        ['table-for-two', 'İki kişilik bir masa, lütfen.', 'طاولة لشخصين من فضلك.', 'A table for two, please.', 'إيكي كيشيليك بير ماسا، لوتْفَن', 'ee-kee kee-shee-lik beer mah-sah, lewt-fen'],
        ['the-menu', 'Menüyü alabilir miyim?', 'هل يمكنني رؤية قائمة الطعام؟', 'Can I have the menu?', 'مَنويو آلابيلير مِيِيم؟', 'meh-new-yew ah-lah-bee-leer mee-yim'],
        ['no-meat', 'Et yemiyorum.', 'أنا لا آكل اللحم.', 'I do not eat meat.', 'إيت يَمِيُوروم', 'et yeh-mee-yo-room'],
        ['vegetarian', 'Vejetaryen yemek var mı?', 'هل يوجد طعام نباتي؟', 'Is there vegetarian food?', 'فَجَتاريَن يَمَك وار مِ؟', 'veh-zheh-tar-yen yeh-mek var muh'],
        ['halal', 'Bu helal mi?', 'هل هذا حلال؟', 'Is this halal?', 'بو هَلال مي؟', 'boo heh-lahl mee'],
        ['pork', 'İçinde domuz eti var mı?', 'هل فيه لحم خنزير؟', 'Does it contain pork?', 'إيتْشينْدَه دوموز إيتي وار مِ؟', 'ee-chin-deh do-mooz eh-tee var muh'],
        ['alcohol', 'İçinde alkol var mı?', 'هل فيه كحول؟', 'Does it contain alcohol?', 'إيتْشينْدَه ألْكول وار مِ؟', 'ee-chin-deh ahl-kol var muh'],
        ['nut-allergy', 'Kuruyemişe alerjim var.', 'عندي حساسية من المكسرات.', 'I am allergic to nuts.', 'كوروِيَميشَه ألَرْجيم وار', 'koo-roo-yeh-mee-sheh ah-ler-zhim var'],
        ['water', 'Su, lütfen.', 'ماء من فضلك.', 'Water, please.', 'سو، لوتْفَن', 'soo, lewt-fen'],
        ['tea', 'Bir çay, lütfen.', 'شاي واحد من فضلك.', 'A tea, please.', 'بير تْشاي، لوتْفَن', 'beer chai, lewt-fen'],
        ['the-bill', 'Hesap, lütfen.', 'الحساب من فضلك.', 'The bill, please.', 'هَساب، لوتْفَن', 'heh-sahp, lewt-fen'],
        ['delicious', 'Çok lezzetliydi, teşekkürler.', 'كان لذيذاً جداً، شكراً.', 'It was delicious, thank you.', 'تْشوك لَزّيتْليدي، تَشَكّورلَر', 'chok lez-zet-lee-dee, teh-shek-kewr-ler'],
    ],

    'shopping' => [
        ['how-much', 'Bu ne kadar?', 'بكم هذا؟', 'How much is this?', 'بو نَه كادار؟', 'boo neh kah-dar'],
        ['too-expensive', 'Çok pahalı.', 'غالٍ جداً.', 'It is too expensive.', 'تْشوك باهالِ', 'chok pah-hah-luh'],
        ['discount', 'İndirim yapabilir misiniz?', 'هل يمكنك أن تخفّض السعر؟', 'Can you give me a discount?', 'إنْديريم يابابيلير ميسينيز؟', 'in-dee-rim yah-pah-bee-leer mee-see-niz'],
        ['pay-by-card', 'Kartla ödeyebilir miyim?', 'هل يمكنني الدفع بالبطاقة؟', 'Can I pay by card?', 'كارْتْلا أودَيَبيلير مِيِيم؟', 'kart-lah er-deh-yeh-bee-leer mee-yim'],
        ['a-bag', 'Bir poşet alabilir miyim?', 'هل يمكنني أخذ كيس؟', 'Can I have a bag?', 'بير بوشَت آلابيلير مِيِيم؟', 'beer po-shet ah-lah-bee-leer mee-yim'],
        ['just-looking', 'Sadece bakıyorum.', 'أنا أتفرج فقط.', 'I am just looking.', 'سادَجَه باكِيُوروم', 'sah-deh-jeh bah-kuh-yo-room'],
        ['receipt', 'Fiş alabilir miyim?', 'هل يمكنني أخذ الإيصال؟', 'Can I have a receipt?', 'فيش آلابيلير مِيِيم؟', 'feesh ah-lah-bee-leer mee-yim'],
    ],

    'help' => [
        ['need-help', 'Yardıma ihtiyacım var.', 'أحتاج إلى مساعدة.', 'I need help.', 'يارْدِما إحْتِياجِم وار', 'yar-duh-mah ih-tee-yah-jum var'],
        ['emergency', 'Acil durum!', 'حالة طوارئ!', 'Emergency!', 'آجيل دوروم!', 'ah-jeel doo-room'],
        ['call-police', 'Polisi arayın!', 'اتصلوا بالشرطة!', 'Call the police!', 'بوليسي آرايِن!', 'po-lee-see ah-rah-yun'],
        ['call-ambulance', 'Ambulans çağırın!', 'اطلبوا سيارة إسعاف!', 'Call an ambulance!', 'أمْبولانْس تْشاأِرِن!', 'ahm-boo-lahns chah-uh-run'],
        ['need-doctor', 'Doktora ihtiyacım var.', 'أحتاج إلى طبيب.', 'I need a doctor.', 'دوكْتورا إحْتِياجِم وار', 'dok-to-rah ih-tee-yah-jum var'],
        ['pharmacy', 'En yakın eczane nerede?', 'أين أقرب صيدلية؟', 'Where is the nearest pharmacy?', 'إن ياكِن إجْزانَه نَرَدَه؟', 'en yah-kun ej-zah-neh neh-reh-deh'],
        ['lost-phone', 'Telefonumu kaybettim.', 'أضعتُ هاتفي.', 'I lost my phone.', 'تَلَفونومو كايْبَتّيم', 'teh-leh-fo-noo-moo kai-bet-tim'],
        ['lost-passport', 'Pasaportumu kaybettim.', 'أضعتُ جواز سفري.', 'I lost my passport.', 'باسابورْتومو كايْبَتّيم', 'pah-sah-por-too-moo kai-bet-tim'],
    ],

    'hotel' => [
        ['reservation', 'Rezervasyonum var.', 'عندي حجز.', 'I have a reservation.', 'رَزَرْفاسْيونوم وار', 'reh-zer-vahs-yo-noom var'],
        ['toilet', 'Tuvalet nerede?', 'أين الحمّام؟', 'Where is the toilet?', 'تووالَت نَرَدَه؟', 'too-vah-let neh-reh-deh'],
        ['wifi-password', 'Wi-Fi şifresi nedir?', 'ما كلمة سر الواي فاي؟', 'What is the Wi-Fi password?', 'واي فاي شيفْرَسي نَدير؟', 'wai-fai sheef-reh-see neh-deer'],
        ['is-it-open', 'Açık mı?', 'هل هو مفتوح؟', 'Is it open?', 'آتْشِك مِ؟', 'ah-chuk muh'],
        ['is-it-closed', 'Kapalı mı?', 'هل هو مغلق؟', 'Is it closed?', 'كابالِ مِ؟', 'kah-pah-luh muh'],
        ['checkout-time', 'Çıkış saati kaçta?', 'متى موعد المغادرة؟', 'What time is check-out?', 'تْشِكِش ساآتي كاتْشْتا؟', 'chuh-kush sah-ah-tee kahch-tah'],
        ['my-room-key', 'Oda anahtarımı alabilir miyim?', 'هل يمكنني أخذ مفتاح غرفتي؟', 'Can I have my room key?', 'أودا أناهْتارِمِ آلابيلير مِيِيم؟', 'o-dah ah-nah-tah-ruh-muh ah-lah-bee-leer mee-yim'],
    ],

    // Check every sentence with a Turkish speaker before release.
    'airport' => [
        ['baggage-claim', 'Bagaj alım yeri nerede?', 'أين مكان استلام الحقائب؟', 'Where is the baggage claim?', 'باغاج آلِم يَري نَرَدَه؟', 'bah-gahzh ah-lum yeh-ree neh-reh-deh'],
        ['bag-not-arrived', 'Bavulum gelmedi.', 'حقيبتي لم تصل.', 'My suitcase did not arrive.', 'باوولوم غَلْمَدي', 'bah-voo-loom gel-meh-dee'],
        ['information-desk', 'Danışma nerede?', 'أين مكتب الاستعلامات؟', 'Where is the information desk?', 'دانِشْما نَرَدَه؟', 'dah-nush-mah neh-reh-deh'],
        ['exit', 'Çıkış nerede?', 'أين المخرج؟', 'Where is the exit?', 'تْشِكِش نَرَدَه؟', 'chuh-kush neh-reh-deh'],
        ['to-the-metro', 'Metroya nasıl gidebilirim?', 'كيف أذهب إلى المترو؟', 'How can I get to the metro?', 'مَترويا ناسِل غيدَبيليريم؟', 'met-ro-yah nah-sul gee-deh-bee-lee-rim'],
        ['havaist-stop', 'Havaist otobüsü nereden kalkıyor?', 'من أين تنطلق حافلة Havaist؟', 'Where does the Havaist bus leave from?', 'هاوائيسْت أوتوبوسو نَرَدَن كالْكِيُور؟', 'hah-vah-ist o-to-bew-sew neh-reh-den kahl-kuh-yor'],
        ['taxi-rank', 'Taksi durağı nerede?', 'أين موقف التاكسي؟', 'Where is the taxi rank?', 'تاكْسي دوراأِ نَرَدَه؟', 'tahk-see doo-rah-uh neh-reh-deh'],
        ['use-meter', 'Taksimetreyi açar mısınız?', 'هل يمكنك تشغيل العدّاد؟', 'Could you turn on the meter?', 'تاكْسيمَتْرَيي آتْشار مِسِنِز؟', 'tahk-see-met-reh-yee ah-char muh-suh-nuz'],
        ['currency-exchange', 'Döviz bürosu nerede?', 'أين مكتب صرف العملات؟', 'Where is the currency exchange?', 'دوفيز بوروسو نَرَدَه؟', 'der-veez bew-ro-soo neh-reh-deh'],
        ['sim-card', 'Nereden SIM kart alabilirim?', 'من أين أشتري شريحة اتصال (SIM)؟', 'Where can I buy a SIM card?', 'نَرَدَن سيم كارت آلابيليريم؟', 'neh-reh-den sim kart ah-lah-bee-lee-rim'],
    ],
];
