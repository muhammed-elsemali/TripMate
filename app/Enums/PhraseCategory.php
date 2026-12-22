<?php

namespace App\Enums;

/**
 * Phrase categories, in the order they are shown. Labels: lang/{ar,tr,en}/phrases.php
 */
enum PhraseCategory: string
{
    case Basics = 'basics';
    case Transport = 'transport';
    case Food = 'food';
    case Shopping = 'shopping';
    case Help = 'help';
    case Hotel = 'hotel';
    case Airport = 'airport';

    public function label(): string
    {
        return __("phrases.categories.{$this->value}");
    }

    public function icon(): string
    {
        return match ($this) {
            self::Basics => 'chat',
            self::Transport => 'tram',
            self::Food => 'food',
            self::Shopping => 'bag',
            self::Help => 'warning',
            self::Hotel => 'home',
            self::Airport => 'plane',
        };
    }

    /** Position in the list (0 = first). */
    public function order(): int
    {
        return array_search($this, self::cases(), true);
    }
}
