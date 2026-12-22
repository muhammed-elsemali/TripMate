<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /** GET /register — show the form. */
    public function create(): View
    {
        return view('auth.register');
    }

    /** POST /register — the form was sent and already passed RegisterRequest validation. */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'), // hashed automatically (see User::casts)
            'locale' => app()->getLocale(),                 // remember the language they signed up in
        ]);

        Auth::login($user);
        $request->session()->regenerate(); // new session id after login (security)

        // Back to where they wanted to go (e.g. saving a trip), or Home.
        return redirect()->intended(route('home'))
            ->with('status', __('Welcome, :name!', ['name' => $user->name]));
    }
}
