<?php

namespace App\Enums;

/**
 * Istanbul districts (ilçe) used by our places.
 * Labels live in lang/{ar,tr,en}/places.php.
 */
enum Area: string
{
    case Fatih = 'fatih';
    case Beyoglu = 'beyoglu';
    case Besiktas = 'besiktas';
    case Uskudar = 'uskudar';
    case Kadikoy = 'kadikoy';
    case Sariyer = 'sariyer';
    case Eyupsultan = 'eyupsultan';
    case Adalar = 'adalar';

    public function label(): string
    {
        return __("places.areas.{$this->value}");
    }
}
