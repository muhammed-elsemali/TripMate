<?php

namespace App\Support;

/**
 * Makes text easy to search, so people find a phrase however they type it:
 * - Turkish letters → plain letters:  ç→c ğ→g ı→i İ→i ö→o ş→s ü→u   ("tesekkur" finds "Teşekkür")
 * - Arabic: removes short vowels (ً ُ ِ ّ …) and unifies أ إ آ → ا, ة → ه, ى → ي   ("شكرا" finds "شكراً")
 * - lower case, no punctuation, single spaces.
 *
 * public/js/app.js has the SAME rules in JavaScript (normalizeSearch), for the instant search.
 */
class SearchText
{
    public static function normalize(string $text): string
    {
        $text = Turkish::lower($text);
        $text = strtr($text, ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u']);
        $text = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $text);          // Arabic short vowels + tatweel
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);                       // punctuation → space

        return trim(preg_replace('/\s+/u', ' ', $text));
    }
}
