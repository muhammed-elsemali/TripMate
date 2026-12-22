<?php

namespace Tests\Unit;

use App\Support\Turkish;
use Tests\TestCase;

/**
 * The Turkish suffix helper. Every expected form here must be checked by a Turkish speaker.
 */
class TurkishTest extends TestCase
{
    public function test_dative_follows_vowel_harmony_for_names_ending_in_a_consonant(): void
    {
        $expected = [
            'Taksim' => "Taksim'e",
            'Beşiktaş' => "Beşiktaş'a",
            'Kadıköy' => "Kadıköy'e",
            'Karaköy' => "Karaköy'e",
            'Üsküdar' => "Üsküdar'a",
            'Eyüp' => "Eyüp'e",
            'Levent' => "Levent'e",
            'Salacak' => "Salacak'a",
            'Tünel' => "Tünel'e",           // "l" after a FRONT vowel is fine
            'Miniatürk' => "Miniatürk'e",
            'İstanbul Modern' => "İstanbul Modern'e",
            'Emirgan' => "Emirgan'a",
        ];

        foreach ($expected as $name => $form) {
            $this->assertSame($form, Turkish::dative($name), $name);
        }
    }

    public function test_risky_names_get_no_suffix(): void
    {
        foreach (['Ayasofya', 'Galata Kulesi', 'Topkapı Sarayı', 'Eminönü', 'Sirkeci', 'Kapalıçarşı',
                     'Rahmi M. Koç Müzesi', 'Beyazıt-Kapalıçarşı', 'Boğaziçi Ü./Hisarüstü', 'İstiklal', 'Kemal'] as $name) {
            $this->assertNull(Turkish::dative($name), $name);
        }
    }

    public function test_go_sentence_uses_the_safe_form_when_risky(): void
    {
        $this->assertSame("Merhaba, Taksim'e gitmek istiyorum.", Turkish::goSentence('Taksim'));
        $this->assertSame('Merhaba, gitmek istediğim yer: Galata Kulesi', Turkish::goSentence('Galata Kulesi'));
    }

    public function test_overrides_from_config_win(): void
    {
        config(['turkish.dative' => ['Ayasofya' => "Ayasofya'ya"]]);

        $this->assertSame("Merhaba, Ayasofya'ya gitmek istiyorum.", Turkish::goSentence('Ayasofya'));
    }

    public function test_question_particle_has_four_forms(): void
    {
        $this->assertSame('Bu durak Taksim mi?', Turkish::stopQuestion('Taksim'));
        $this->assertSame('Bu durak Kabataş mı?', Turkish::stopQuestion('Kabataş'));
        $this->assertSame('Bu durak Kadıköy mü?', Turkish::stopQuestion('Kadıköy'));
        $this->assertSame('Bu durak Salacak mı?', Turkish::stopQuestion('Salacak'));
        $this->assertSame('Bu durak Eminönü mü?', Turkish::stopQuestion('Eminönü'));
        $this->assertNull(Turkish::stopQuestion('Boğaziçi Ü./Hisarüstü'));
    }

    public function test_ask_sentence_needs_no_suffix(): void
    {
        $this->assertSame('Pardon, Galata Kulesi nerede?', Turkish::askSentence('Galata Kulesi'));
    }

    public function test_turkish_lowercase(): void
    {
        $this->assertSame('ıstanbul', Turkish::lower('Istanbul'));
        $this->assertSame('istanbul', Turkish::lower('İstanbul'));
    }
}
