<?php

namespace App\Contracts;

use App\Services\Assistant\AssistantReply;

/**
 * The TripMate assistant. Today: App\Services\Assistant\RuleBasedAssistant (our own data only).
 * Later an LLM-based class can implement this interface and be chosen in config/tripmate.php
 * ('assistant' => '...') without changing the controller or the screen.
 */
interface AssistantInterface
{
    /**
     * @param  string  $message  what the visitor typed (max 300 characters)
     * @param  string  $locale  ar, tr or en — the reply is written in this language
     * @param  array  $context  small memory from earlier messages (e.g. the last place mentioned)
     */
    public function reply(string $message, string $locale, array $context = []): AssistantReply;
}
