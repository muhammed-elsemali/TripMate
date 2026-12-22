<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the language for every page, in this order:
 * 0. ?lang=xx in the URL, for this one page only (not saved). Used by the service worker
 *    to keep an offline copy of /phrases in each language.
 * 1. The language the visitor chose from the menu (saved in the session).
 * 2. The logged-in user's saved language (users.locale column).
 * 3. The language of the visitor's browser, if we support it.
 * 4. The site default (APP_LOCALE in .env) = Arabic.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('app.available_locales'));

        $fromUrl = $request->query('lang');
        $locale = (is_string($fromUrl) && in_array($fromUrl, $supported, true))
            ? $fromUrl
            : ($request->session()->get('locale') ?? $request->user()?->locale);

        if (! in_array($locale, $supported, true)) {
            $locale = $this->browserLocale($request, $supported) ?? config('app.locale');
        }

        App::setLocale($locale);

        return $next($request);
    }

    /**
     * Returns the first browser language we support, or null if none match.
     * Example: "tr-TR,tr;q=0.9,en;q=0.8" → "tr".  "fr-FR,fr" → null.
     *
     * Note: we don't use $request->getPreferredLanguage() because it returns
     * the first supported language when nothing matches, instead of null.
     */
    private function browserLocale(Request $request, array $supported): ?string
    {
        foreach ($request->getLanguages() as $language) {
            $code = strtolower(substr($language, 0, 2)); // "tr_TR" → "tr"

            if (in_array($code, $supported, true)) {
                return $code;
            }
        }

        return null;
    }
}
