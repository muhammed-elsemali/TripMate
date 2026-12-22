<?php

namespace App\Services\Routing;

use App\Enums\TransportMode;

/**
 * One part of a route done the same way, e.g. "T1 tram from Sultanahmet to Karaköy, 9 min".
 * Several stops on the same line are merged into one leg.
 */
final readonly class Leg
{
    /**
     * @param  array<string, string>  $fromNames  ['ar' => ..., 'tr' => ..., 'en' => ...]
     * @param  array<string, string>  $toNames
     */
    public function __construct(
        public TransportMode $mode,
        public ?string $line,
        public string $fromKey,
        public array $fromNames,
        public string $toKey,
        public array $toNames,
        public int $minutes,
        public float $fareUnits,
        public int $stops = 1,
        public bool $needsCheck = false,   // a less certain connection: check the timetable
        public ?string $toCode = null,     // "hub:karakoy" / "place:galata-kulesi" (for the driver card)
    ) {}

    /** "Tram T1", "Ferry Eminönü – Kadıköy", "Marmaray", "Walk" — in the current language. */
    public function title(): string
    {
        return match (true) {
            $this->isWalk(), $this->line === null, $this->line === $this->mode->label() => $this->mode->label(),
            default => $this->mode->label().' '.$this->line,
        };
    }

    public function isWalk(): bool
    {
        return $this->mode->isWalk();
    }

    /** Name of the start point in the current language (Turkish if missing). */
    public function from(?string $locale = null): string
    {
        return $this->fromNames[$locale ?? app()->getLocale()] ?? $this->fromNames['tr'] ?? $this->fromKey;
    }

    public function to(?string $locale = null): string
    {
        return $this->toNames[$locale ?? app()->getLocale()] ?? $this->toNames['tr'] ?? $this->toKey;
    }
}
