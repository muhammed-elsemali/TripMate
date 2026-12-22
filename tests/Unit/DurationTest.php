<?php

namespace Tests\Unit;

use App\Support\Duration;
use Tests\TestCase;

class DurationTest extends TestCase
{
    public function test_arabic_plurals(): void
    {
        app()->setLocale('ar');

        $this->assertSame('دقيقة', Duration::format(1));
        $this->assertSame('دقيقتان', Duration::format(2));
        $this->assertSame('5 دقائق', Duration::format(5));
        $this->assertSame('45 دقيقة', Duration::format(45));
        $this->assertSame('ساعتان', Duration::format(120));
        $this->assertSame('3 ساعات و15 دقيقة', Duration::format(195));
    }

    public function test_turkish_and_english(): void
    {
        app()->setLocale('tr');
        $this->assertSame('3 sa 15 dk', Duration::format(195));

        app()->setLocale('en');
        $this->assertSame('45 min', Duration::format(45));
        $this->assertSame('2 h', Duration::format(120));
    }
}
