<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * "Go back to the page the user came from" — safely.
 * We read the Referer header (the previous page) but only accept pages of OUR site,
 * never another website, and never pages listed in $avoid (e.g. /offline).
 */
class SafeBack
{
    public static function url(Request $request, string $fallback, array $avoidPrefixes = ['/offline']): string
    {
        $referer = (string) $request->headers->get('referer');

        $port = parse_url($referer, PHP_URL_PORT);
        $host = parse_url($referer, PHP_URL_HOST).($port ? ':'.$port : '');
        $path = (string) parse_url($referer, PHP_URL_PATH);

        $sameSite = $referer !== '' && $host === $request->getHttpHost();
        $avoided = collect($avoidPrefixes)->contains(fn ($prefix) => str_starts_with($path, $prefix));

        return $sameSite && ! $avoided ? $referer : $fallback;
    }
}
