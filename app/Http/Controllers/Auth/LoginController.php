<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** GET /login — show the form. */
    public function create(): View
    {
        return view('auth.login');
    }

    /** POST /login — check the password (inside LoginRequest) and log in. */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate(); // new session id after login (security)

        $user = $request->user();
        $request->session()->put('locale', $user->locale); // open the app in the user's saved language

        // Go to the page they wanted before being asked to log in, or Home.
        return redirect()->intended(route('home'))
            ->with('status', __('Welcome back, :name!', ['name' => $user->name]));
    }

    /** POST /logout */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();      // delete the old session
        $request->session()->regenerateToken(); // new CSRF token

        return redirect()->route('home');
    }
}
