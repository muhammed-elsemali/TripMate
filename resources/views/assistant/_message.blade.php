{{--
    One chat message. $message = ['role' => 'user'|'assistant', 'text' => …, 'cards' => […], 'suggestions' => […]].
    $last = true → show the suggestion chips (only under the newest answer).
    Everything is escaped with {{ }}: user text can never add HTML.
--}}
@if ($message['role'] === 'user')
    <li class="msg msg-user">
        <div class="bubble">{{ $message['text'] }}</div>
    </li>
@else
    <li class="msg msg-bot" data-intent="{{ $message['intent'] ?? '' }}">
        <span class="bot-avatar" aria-hidden="true"><x-icon name="sparkles" class="icon icon-sm" /></span>
        <div class="bot-body">
            <div class="bubble">{{ $message['text'] }}</div>
            @foreach ($message['cards'] ?? [] as $card)
                <x-assistant-card :card="$card" />
            @endforeach
            @if ($last && ! empty($message['suggestions']))
                <div class="suggestions" data-suggestions>
                    @foreach ($message['suggestions'] as $suggestion)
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
@endif
