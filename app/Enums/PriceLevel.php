<?php

namespace App\Enums;

/**
 * A rough price level instead of exact ticket prices (prices change often in Istanbul).
 */
enum PriceLevel: string
{
    case Free = 'free';
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return __("places.price_levels.{$this->value}");
    }

    /** Short symbol for cards: "—" for free, ₺ / ₺₺ / ₺₺₺ for the others. */
    public function symbol(): string
    {
        return match ($this) {
            self::Free => '',
            self::Low => '₺',
            self::Medium => '₺₺',
            self::High => '₺₺₺',
        };
    }
}
