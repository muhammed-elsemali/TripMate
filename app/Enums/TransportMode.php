<?php

namespace App\Enums;

/**
 * How you move along one link of the graph.
 * Labels live in lang/{ar,tr,en}/transport.php.
 */
enum TransportMode: string
{
    case Walk = 'walk';
    case Tram = 'tram';
    case Metro = 'metro';
    case Funicular = 'funicular';
    case Marmaray = 'marmaray';
    case Ferry = 'ferry';
    case Bus = 'bus';
    case Boat = 'boat';

    public function label(): string
    {
        return __("transport.modes.{$this->value}");
    }

    /** Icon name for <x-icon>. */
    public function icon(): string
    {
        return match ($this) {
            self::Walk => 'walk',
            self::Tram, self::Funicular => 'tram',
            self::Metro => 'metro',
            self::Marmaray => 'train',
            self::Ferry, self::Boat => 'ship',
            self::Bus => 'bus',
        };
    }

    public function isWalk(): bool
    {
        return $this === self::Walk;
    }
}
