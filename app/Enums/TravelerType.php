<?php

namespace App\Enums;

/**
 * Who is travelling. It ONLY changes defaults and what Home shows first.
 * Nothing is hidden from anybody.
 */
enum TravelerType: string
{
    case Visitor = 'visitor';
    case Student = 'student';
    case Business = 'business';

    public function label(): string
    {
        return match ($this) {
            self::Visitor => __('Visitor or family'),
            self::Student => __('Student'),
            self::Business => __('Business traveller'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Visitor => 'family',
            self::Student => 'academic',
            self::Business => 'briefcase',
        };
    }

    /** Default route preference on /plan and /route. */
    public function preference(): RoutePreference
    {
        return match ($this) {
            self::Student => RoutePreference::Cheapest,
            self::Business, self::Visitor => RoutePreference::Fastest,
        };
    }

    /** The guide for this audience (guides.audience). */
    public function guideAudience(): string
    {
        return $this->value;
    }
}
