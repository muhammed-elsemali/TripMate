<?php

namespace Tests\Unit;

use App\Services\Assistant\TextMatcher;
use Tests\TestCase;

class TextMatcherTest extends TestCase
{
    public function test_turkish_letters_and_endings_do_not_matter(): void
    {
        $m = new TextMatcher('Tarihi müzeleri gezmek istiyorum');

        $this->assertTrue($m->contains('tarih'));    // tarih → tarihi
        $this->assertTrue($m->contains('müze'));     // müze → müzeleri
        $this->assertTrue($m->contains('MUZE'));
        $this->assertFalse($m->contains('saray'));
    }

    public function test_arabic_prefixes_and_vowel_marks_do_not_matter(): void
    {
        $m = new TextMatcher('أريد زيارة الأماكنِ التاريخية والمتاحف');

        $this->assertTrue($m->contains('تاريخية'));
        $this->assertTrue($m->contains('متاحف'));    // والمتاحف
        $this->assertTrue($m->contains('أماكن'));    // الأماكنِ
    }

    public function test_multi_word_keywords_need_the_whole_phrase(): void
    {
        $m = new TextMatcher('How do I go to Taksim?');

        $this->assertTrue($m->contains('how do i go'));
        $this->assertFalse($m->contains('how do i say'));
    }

    public function test_short_keywords_match_whole_words_only(): void
    {
        $this->assertFalse((new TextMatcher('history museums'))->contains('hi'));
        $this->assertTrue((new TextMatcher('hi there'))->contains('hi'));
    }
}
