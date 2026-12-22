<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Validation for the "Log in" form + the actual password check.
 * Protects against password guessing: max 5 wrong attempts per minute (per email + IP address).
 */
class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Try to log the user in. Throws a validation error (shown under the email field) if it fails.
     */
    public function authenticate(): void
    {
        $key = $this->throttleKey();

        // 1) Too many wrong attempts? Tell the user how many seconds to wait.
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        // 2) Compare email + password with the database (the password is stored hashed).
        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($key, 60);   // remember this failed attempt for 60 seconds

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        // 3) Success: reset the counter.
        RateLimiter::clear($key);
    }

    private function throttleKey(): string
    {
        return Str::transliterate($this->input('email').'|'.$this->ip());
    }
}
