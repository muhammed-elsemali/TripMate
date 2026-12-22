<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validation for the "Create account" form.
 * Laravel runs these rules before the controller. If they fail,
 * the user goes back to the form with error messages in their language.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // anyone (a guest) may register
    }

    /** Clean the input before validating: trim spaces, lowercase the email. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            // At least 8 characters with letters and numbers; must match password_confirmation.
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }
}
