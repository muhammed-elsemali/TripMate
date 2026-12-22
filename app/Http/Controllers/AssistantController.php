<?php

namespace App\Http\Controllers;

use App\Contracts\AssistantInterface;
use App\Http\Requests\AskAssistantRequest;
use App\Models\AssistantGap;
use App\Models\Hub;
use App\Models\Place;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The chat screen. The same engine (AssistantInterface) answers both ways:
 * - normal form POST (no JavaScript): the page is shown again with the conversation,
 * - fetch with "Accept: application/json": we return the new answer as HTML inside JSON.
 * The conversation (last 20 messages) and a small context live in the session only.
 */
class AssistantController extends Controller
{
    private const MESSAGES = 'assistant.messages';

    private const CONTEXT = 'assistant.context';

    /** GET /assistant */
    public function show(Request $request): View
    {
        return view('assistant.index', [
            'messages' => $request->session()->get(self::MESSAGES, []),
            'welcomeSuggestions' => $this->welcomeSuggestions(),
        ]);
    }

    /** POST /assistant/ask */
    public function ask(AskAssistantRequest $request, AssistantInterface $assistant): RedirectResponse|JsonResponse
    {
        $text = $request->validated('message');
        $locale = app()->getLocale();
        $session = $request->session();

        // The user's base is passed fresh on every question (never kept in the session context).
        $user = $request->user();
        $context = array_merge($session->get(self::CONTEXT, []), [
            'logged_in' => $user !== null,
            'base' => $user?->baseStart()?->code(),
        ]);

        $reply = $assistant->reply($text, $locale, $context);

        // Questions we could not answer are saved WITHOUT personal data, to learn what to add.
        if ($reply->isFallback()) {
            AssistantGap::create(['text' => $text, 'locale' => $locale]);
        }

        $answer = ['role' => 'assistant'] + $reply->toArray();
        $messages = [...$session->get(self::MESSAGES, []), ['role' => 'user', 'text' => $text], $answer];
        $session->put(self::MESSAGES, array_slice($messages, -config('assistant.max_messages', 20)));
        $session->put(self::CONTEXT, collect($reply->context)->except(['logged_in', 'base'])->all());

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('assistant._message', ['message' => $answer, 'last' => true])->render(),
                'reply' => $reply->toArray(),
            ]);
        }

        return redirect()->to(route('assistant.show').'#chat-end');
    }

    /** POST /assistant/clear */
    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget([self::MESSAGES, self::CONTEXT]);

        return redirect()->route('assistant.show');
    }

    /** Example questions for an empty chat, with names in the current language. */
    private function welcomeSuggestions(): array
    {
        $taksim = Hub::where('slug', 'taksim')->first()?->t('name') ?? 'Taksim';
        $galata = Place::where('slug', 'galata-kulesi')->first()?->t('name') ?? 'Galata';

        return [
            __('Where should I go for :mood?', ['mood' => mb_strtolower(__('plan.moods.history.title'))]),
            __('How do I go from :from to :to?', ['from' => $taksim, 'to' => $galata]),
            __('How do I say thank you?'),
            __('Plan a calm half day from Taksim'),
        ];
    }
}
