<?php

namespace App\Support;

/**
 * Small, CAREFUL helpers for Turkish sentences on the driver card.
 *
 * TURKISH IN 30 SECONDS
 * - "to Taksim" = "Taksim'e", "to Beşiktaş" = "Beşiktaş'a" (dative case).
 *   The vowel of the ending follows the LAST vowel of the word ("vowel harmony"):
 *     last vowel a, ı, o, u  → -a        last vowel e, i, ö, ü → -e
 * - After a VOWEL the ending needs an extra letter, and that letter is hard to know:
 *     Ayasofya'ya (y)  but  Galata Kulesi'ne (n, because "Kulesi" already has an ending).
 *   So for names that end with a vowel we do NOT guess: the card uses the safe sentence
 *   "Gitmek istediğim yer: <name>" ("The place I want to go to: <name>").
 * - A few words break the harmony rule (İstiklal'e, not İstiklal'a — the "l" is soft).
 *   Names ending in a back vowel + "l" are treated as risky too.
 * - The question word "mi?" follows the same idea with 4 forms: mı / mi / mu / mü.
 *
 * config('turkish.dative') can hold forms checked by a Turkish speaker; they always win.
 */
class Turkish
{
    private const BACK_UNROUNDED = ['a', 'ı'];

    private const FRONT_UNROUNDED = ['e', 'i'];

    private const BACK_ROUNDED = ['o', 'u'];

    private const FRONT_ROUNDED = ['ö', 'ü'];

    /** Turkish-aware lowercase: I → ı, İ → i. */
    public static function lower(string $text): string
    {
        return mb_strtolower(strtr($text, ['I' => 'ı', 'İ' => 'i']));
    }

    /** The last vowel of the text, or null. */
    public static function lastVowel(string $text): ?string
    {
        $vowels = [...self::BACK_UNROUNDED, ...self::FRONT_UNROUNDED, ...self::BACK_ROUNDED, ...self::FRONT_ROUNDED];
        $chars = mb_str_split(self::lower($text));

        for ($i = count($chars) - 1; $i >= 0; $i--) {
            if (in_array($chars[$i], ['â', 'î', 'û'], true)) {
                return null; // circumflex vowels change the rules: do not guess
            }
            if (in_array($chars[$i], $vowels, true)) {
                return $chars[$i];
            }
        }

        return null;
    }

    /** Why a name is risky for suffixes, or null when it is safe. */
    public static function riskReason(string $name): ?string
    {
        $name = trim($name);
        $last = mb_substr(self::lower($name), -1);
        $lastVowel = self::lastVowel($name);

        return match (true) {
            $name === '' => 'empty',
            (bool) preg_match('/[.\/\-0-9]/u', $name) => 'abbreviation or punctuation',
            ! preg_match('/\p{L}$/u', $name) => 'does not end with a letter',
            $lastVowel === null => 'no clear vowel',
            in_array($last, [...self::BACK_UNROUNDED, ...self::FRONT_UNROUNDED, ...self::BACK_ROUNDED, ...self::FRONT_ROUNDED], true)
                => 'ends with a vowel (y/n buffer letter unknown)',
            $last === 'l' && in_array($lastVowel, [...self::BACK_UNROUNDED, ...self::BACK_ROUNDED], true)
                => 'soft "l" may break vowel harmony',
            default => null,
        };
    }

    /**
     * "Taksim" → "Taksim'e". Null when the name is risky (see riskReason()).
     */
    public static function dative(string $name): ?string
    {
        $override = config('turkish.dative.'.$name);
        if (is_string($override) && $override !== '') {
            return $override;
        }
        if (self::riskReason($name) !== null) {
            return null;
        }

        $suffix = in_array(self::lastVowel($name), [...self::BACK_UNROUNDED, ...self::BACK_ROUNDED], true) ? 'a' : 'e';

        return trim($name)."'".$suffix;
    }

    /** The question word after a name: "Taksim mi", "Kadıköy mü". Null when risky. */
    public static function questionParticle(string $name): ?string
    {
        $vowel = self::lastVowel($name);
        $last = mb_substr(self::lower(trim($name)), -1);

        if ($vowel === null
            || preg_match('/[.\/\-0-9]/u', $name)   // "Ü." is read "Üniversitesi" → the vowel is not what we see
            || ($last === 'l' && in_array($vowel, [...self::BACK_UNROUNDED, ...self::BACK_ROUNDED], true))) {
            return null;
        }

        return match (true) {
            in_array($vowel, self::BACK_UNROUNDED, true) => 'mı',
            in_array($vowel, self::FRONT_UNROUNDED, true) => 'mi',
            in_array($vowel, self::BACK_ROUNDED, true) => 'mu',
            default => 'mü',
        };
    }

    // ---------- Sentences for the driver card ----------

    /** "Merhaba, Taksim'e gitmek istiyorum." — or the safe form when the suffix is risky. */
    public static function goSentence(string $name): string
    {
        $dative = self::dative($name);

        return $dative !== null
            ? "Merhaba, {$dative} gitmek istiyorum."
            : "Merhaba, gitmek istediğim yer: {$name}";
    }

    /** "Pardon, Taksim nerede?" — no suffix needed, always safe. */
    public static function askSentence(string $name): string
    {
        return "Pardon, {$name} nerede?";
    }

    /** "Bu durak Taksim mi?" — null when the question word is risky. */
    public static function stopQuestion(string $name): ?string
    {
        $particle = self::questionParticle($name);

        return $particle !== null ? "Bu durak {$name} {$particle}?" : null;
    }
}
