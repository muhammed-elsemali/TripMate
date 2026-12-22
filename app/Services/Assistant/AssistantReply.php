<?php

namespace App\Services\Assistant;

/**
 * One answer of the assistant.
 *
 * cards:       small boxes shown under the text. Each card is an array with a 'type':
 *              'place', 'hub', 'route', 'phrase', 'plan', 'link'  (see components/assistant-card).
 * suggestions: short follow-up questions shown as chips.
 * intent:      what we understood (route, place_info, fallback, …) — useful for tests and gaps.
 * confidence:  0 to 1, how sure the rules are.
 * context:     the updated small memory to keep in the session (last place, last start).
 */
final readonly class AssistantReply
{
    public function __construct(
        public string $text,
        public array $cards = [],
        public array $suggestions = [],
        public string $intent = 'fallback',
        public float $confidence = 0.0,
        public array $context = [],
    ) {}

    public function isFallback(): bool
    {
        return $this->intent === 'fallback';
    }

    /** Plain array: stored in the session and sent as JSON. */
    public function toArray(): array
    {
        return [
            'text' => $this->text,
            'cards' => $this->cards,
            'suggestions' => $this->suggestions,
            'intent' => $this->intent,
            'confidence' => $this->confidence,
        ];
    }
}
