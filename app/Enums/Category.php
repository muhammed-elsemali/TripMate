<?php

namespace App\Enums;

/**
 * Place categories. The value (e.g. "museum") is what is stored in the database.
 * Labels live in lang/{ar,tr,en}/places.php.
 */
enum Category: string
{
    case Historic = 'historic';
    case Museum = 'museum';
    case Nature = 'nature';
    case Food = 'food';
    case Shopping = 'shopping';
    case Family = 'family';
    case Religious = 'religious';

    public function label(): string
    {
        return __("places.categories.{$this->value}");
    }

    /** Icon name for <x-icon>. */
    public function icon(): string
    {
        return match ($this) {
            self::Historic => 'castle',
            self::Museum => 'museum',
            self::Nature => 'tree',
            self::Food => 'food',
            self::Shopping => 'bag',
            self::Family => 'family',
            self::Religious => 'dome',
        };
    }

    /**
     * Colours for the category visual: [main, dark, pattern].
     * Tuned to the emerald + tangerine palette (docs/design.md); no blue.
     */
    public function colors(): array
    {
        return match ($this) {
            self::Historic => ['#a8561a', '#5c2c0b', '#fbd9b5'],
            self::Museum => ['#14735a', '#0a4333', '#a9d8c5'],
            self::Nature => ['#4c7a2b', '#263f14', '#cfe5b4'],
            self::Food => ['#b23a3a', '#6b1f1f', '#f2b8ad'],
            self::Shopping => ['#8a4a63', '#4a2233', '#f0c8d6'],
            self::Family => ['#b27a12', '#6b4806', '#f6dc9e'],
            self::Religious => ['#0f5c45', '#052a20', '#b9dccd'],
        };
    }
}
