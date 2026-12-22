<?php

namespace App\Services\Assistant;

use App\Support\SearchText;

/**
 * Finds keywords in a message, whatever the language or the way it is typed.
 *
 * Every text (message, keywords, place names) goes through canon():
 *   1. SearchText::normalize — no Turkish letters, no Arabic vowel marks, lower case;
 *   2. Arabic words lose a short prefix: وال / بال / لل / ال / و / ب / ل / ف …
 *      ("والتاريخ" → "تاريخ", "لبرج" → "رج", and "برج" → "رج" too — the SAME rule on both
 *      sides, so they still match).
 * A one-word Latin keyword (4+ letters) also matches the start of a word, for Turkish endings:
 * "tarih" matches "tarihi", "müze" matches "müzeleri".
 */
class TextMatcher
{
    private const ARABIC_PREFIXES = ['وال', 'بال', 'فال', 'كال', 'لل', 'ال', 'و', 'ب', 'ل', 'ف'];

    /** The message after canon(). */
    public readonly string $text;

    /** @var list<string> */
    public readonly array $tokens;

    public function __construct(string $message)
    {
        $this->text = self::canon($message);
        $this->tokens = $this->text === '' ? [] : explode(' ', $this->text);
    }

    public static function canon(string $text): string
    {
        $words = array_filter(explode(' ', SearchText::normalize($text)), fn ($w) => $w !== '');

        return implode(' ', array_map(self::stripArabicPrefix(...), $words));
    }

    private static function stripArabicPrefix(string $word): string
    {
        if (! preg_match('/\p{Arabic}/u', $word)) {
            return $word;
        }
        foreach (self::ARABIC_PREFIXES as $prefix) {
            if (str_starts_with($word, $prefix) && mb_strlen($word) - mb_strlen($prefix) >= 3) {
                return mb_substr($word, mb_strlen($prefix));
            }
        }

        return $word;
    }

    /** Does the message contain one of these keywords? */
    public function has(array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if ($this->contains((string) $keyword)) {
                return true;
            }
        }

        return false;
    }

    /** Keywords from config for all three languages: ['en' => [...], 'tr' => [...], 'ar' => [...]]. */
    public function hasAny(array $byLanguage): bool
    {
        return $this->has(array_merge(...array_values(array_map(fn ($list) => (array) $list, $byLanguage))));
    }

    public function contains(string $keyword): bool
    {
        $keyword = self::canon($keyword);
        if ($keyword === '') {
            return false;
        }

        if (str_contains($keyword, ' ')) {
            return str_contains(' '.$this->text.' ', ' '.$keyword.' ');
        }

        foreach ($this->tokens as $token) {
            if ($token === $keyword) {
                return true;
            }
            // Turkish endings on Latin words: "tarih" → "tarihi"
            if (mb_strlen($keyword) >= 4 && ! preg_match('/\p{Arabic}/u', $keyword) && str_starts_with($token, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /** The message without these words (used to find what to search, e.g. in "how do I say thank you"). */
    public function without(array $words): string
    {
        $remove = array_map(self::canon(...), $words);
        $text = ' '.$this->text.' ';
        foreach ($remove as $word) {
            if ($word !== '') {
                $text = str_replace(' '.$word.' ', ' ', $text);
            }
        }

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
