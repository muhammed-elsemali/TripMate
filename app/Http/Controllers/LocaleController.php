<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use App\Support\SafeBack;
use Illuminate\Http\Request;

/**
 * Changes the app language: /lang/ar, /lang/tr, /lang/en
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, config('app.available_locales')), 404);

        $request->session()->put('locale', $locale);

        // Logged-in users: save the choice in the database too (for their other devices).
        $request->user()?->update(['locale' => $locale]);

        // Back to the page that contained the link (only our own pages, never /offline).
        // (Remove ?lang=… from that address, or it would keep forcing the old language.)
        $back = SafeBack::url($request, route('home'));
        $back = preg_replace('/([?&])lang=[a-z]{2}(&|$)/', '$1', $back);

        return redirect(rtrim($back, '?&'));
    }
}
