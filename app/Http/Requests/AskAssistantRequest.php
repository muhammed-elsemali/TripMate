<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** One chat message: required, at most 300 characters. */
class AskAssistantRequest extends FormRequest
{
    /** Without JavaScript, errors go back to the chat page. (With fetch, Laravel answers JSON 422.) */
    protected $redirectRoute = 'assistant.show';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['message' => trim((string) $this->input('message'))]);
    }

    public function rules(): array
    {
        return ['message' => ['required', 'string', 'max:300']];
    }

    public function attributes(): array
    {
        return ['message' => __('Your question')];
    }
}
