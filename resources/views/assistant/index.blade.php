@extends('layouts.app')

@section('title', __('AI Assistant'))

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
    <section class="page-head chat-head">
        <div class="container">
            <h1>{{ __('Assistant') }}</h1>
            <p>{{ __('Ask about places, routes, day plans or Turkish phrases — in Arabic, Turkish or English.') }}</p>
        </div>
    </section>

    <div class="container chat-wrap">
        <ol class="chat-log" data-chat-log aria-live="polite"
            data-thinking="{{ __('Thinking…') }}"
            data-error="{{ __('Something went wrong. Please try again.') }}"
            data-too-many="{{ __('Too many questions in a short time. Please wait a minute.') }}"
            data-offline="{{ __('You are offline. The assistant needs internet.') }}">

            {{-- Welcome message --}}
            <li class="msg msg-bot">
                <span class="bot-avatar" aria-hidden="true"><x-icon name="sparkles" class="icon icon-sm" /></span>
                <div class="bot-body">
                    <div class="bubble">{{ __('Hello! I answer from TripMate data only: places, routes, day plans and Turkish phrases. Try one of these:') }}</div>
                    @if ($messages === [])
                        <div class="suggestions" data-suggestions>
                            @foreach ($welcomeSuggestions as $suggestion)
                                <form method="POST" action="{{ route('assistant.ask') }}" data-assistant-form>
                                    @csrf
                                    <input type="hidden" name="message" value="{{ $suggestion }}">
                                    <button type="submit" class="chip">{{ $suggestion }}</button>
                                </form>
                            @endforeach
                        </div>
                    @endif
                </div>
            </li>

            @foreach ($messages as $i => $message)
                @include('assistant._message', ['message' => $message, 'last' => $i === count($messages) - 1])
            @endforeach
        </ol>
        <span id="chat-end"></span>

        {{-- The question box (a normal form: works without JavaScript) --}}
        <form method="POST" action="{{ route('assistant.ask') }}" class="chat-box" data-assistant-form data-chat-main>
            @csrf
            <label for="chat-message" class="visually-hidden">{{ __('Your question') }}</label>
            <input id="chat-message" name="message" type="text" maxlength="300" required autocomplete="off"
                   class="input" placeholder="{{ __('Ask a question…') }}" data-chat-input
                   @error('message') aria-invalid="true" aria-describedby="chat-error" @enderror>
            <button type="submit" class="btn btn-accent" aria-label="{{ __('Send') }}">
                <x-icon name="chevron" class="icon icon-sm flip-ltr" /> <span class="chat-send-label">{{ __('Send') }}</span>
            </button>
        </form>
        @error('message')
            <p id="chat-error" class="field-error">{{ $message }}</p>
        @enderror

        <div class="chat-notes">
            <p><x-icon name="info" class="icon icon-xs" /> {{ __('Answers come from TripMate data. Check times and prices before you go.') }}</p>
            <p><x-icon name="info" class="icon icon-xs" /> {{ __('Questions the assistant cannot answer are saved without your name or IP address, to improve TripMate.') }}</p>
            @if ($messages !== [])
                <form method="POST" action="{{ route('assistant.clear') }}">
                    @csrf
                    <button type="submit" class="link-clear"><x-icon name="x" class="icon icon-xs" /> {{ __('Clear chat') }}</button>
                </form>
            @endif
        </div>
    </div>
@endsection
