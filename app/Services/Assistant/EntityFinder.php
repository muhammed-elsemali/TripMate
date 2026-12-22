<?php

namespace App\Services\Assistant;

use App\Models\Hub;
use App\Models\Place;

/**
 * Finds our places and stations (hubs) named in a message, in any of the three languages.
 *
 * Each name gives several "variants": "Blue Mosque (Sultan Ahmed Mosque)" →
 * "blue mosque sultan ahmed mosque", "blue mosque", "sultan ahmed mosque".
 * Longer matches win ("Galata Kulesi" before "Galata"), and places win over hubs with the same name.
 *
 * Result: list of ['code' => 'place:galata-kulesi', 'type' => 'place'|'hub', 'model' => …,
 *                  'position' => int, 'is_start' => bool], in the order they appear in the message.
 */
class EntityFinder
{
    /** Words that are not names on their own (from "Emirgan (bus)", "Büyükada pier"…). */
    private const NOT_NAMES = ['bus', 'pier', 'station', 'stop', 'square'];

    /** @var list<array{variant: string, code: string, type: string, model: mixed}>|null */
    private ?array $variants = null;

    public function find(TextMatcher $matcher): array
    {
        $text = $matcher->text;
        $found = [];

        foreach ($this->variants() as $v) {
            $pattern = '/(?<=^| )'.preg_quote($v['variant'], '/').'(?= |$)/u';
            if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
                foreach ($matches[0] as [$string, $offset]) {
                    $found[] = $v + ['start' => $offset, 'end' => $offset + strlen($string)];
                }
            }
        }

        // Longest first; places before hubs; no overlapping matches.
        usort($found, fn ($a, $b) => [strlen($b['variant']), $a['type'] === 'place' ? 0 : 1]
            <=> [strlen($a['variant']), $b['type'] === 'place' ? 0 : 1]);

        $accepted = [];
        foreach ($found as $match) {
            foreach ($accepted as $taken) {
                if ($match['start'] < $taken['end'] && $taken['start'] < $match['end']) {
                    continue 2;
                }
                if ($match['code'] === $taken['code']) {
                    continue 2;
                }
            }
            $accepted[] = $match;
        }
        usort($accepted, fn ($a, $b) => $a['start'] <=> $b['start']);

        return array_map(fn ($m) => [
            'code' => $m['code'],
            'type' => $m['type'],
            'model' => $m['model'],
            'position' => $m['start'],
            'is_start' => $this->isStart($text, $m['start'], $m['end']),
        ], $accepted);
    }

    /** "from Taksim" / "من تقسيم" / "Taksim'den" → this name is where the trip starts. */
    private function isStart(string $text, int $start, int $end): bool
    {
        $before = trim(substr($text, 0, $start));
        $after = trim(substr($text, $end));
        $wordBefore = $before === '' ? '' : (string) last(explode(' ', $before));
        $wordAfter = $after === '' ? '' : explode(' ', $after)[0];

        return in_array($wordBefore, array_map(TextMatcher::canon(...), config('assistant.from_markers.before', [])), true)
            || in_array($wordAfter, config('assistant.from_markers.after', []), true);
    }

    private function variants(): array
    {
        if ($this->variants !== null) {
            return $this->variants;
        }

        $list = [];
        $add = function (string $name, string $code, string $type, $model) use (&$list) {
            $parts = [$name, ...preg_split('/[()\/]|(?<=\p{L})-(?=\p{L})/u', $name)];
            // An airport code alone ("saw", "ist") is NOT a name here: "I saw…" is not Sabiha Gökçen.
            // Codes are only matched in capitals by RuleBasedAssistant::namedAirports().
            $iata = $model instanceof Hub && $model->iata ? mb_strtolower($model->iata) : null;
            foreach ($parts as $part) {
                $variant = TextMatcher::canon($part);
                if (mb_strlen($variant) >= 3 && ! in_array($variant, self::NOT_NAMES, true) && $variant !== $iata) {
                    $list[$variant.'|'.$code] = compact('variant', 'code', 'type', 'model');
                }
            }
        };

        foreach (Place::all() as $place) {
            foreach (['name_ar', 'name_tr', 'name_en'] as $column) {
                $add($place->{$column}, 'place:'.$place->slug, 'place', $place);
            }
            $add(str_replace('-', ' ', $place->slug), 'place:'.$place->slug, 'place', $place);
        }
        foreach (Hub::all() as $hub) {
            foreach (['name_ar', 'name_tr', 'name_en'] as $column) {
                $add($hub->{$column}, 'hub:'.$hub->slug, 'hub', $hub);
            }
        }

        return $this->variants = array_values($list);
    }
}
