<?php

namespace App\Console\Commands;

use App\Models\AssistantGap;
use App\Support\SearchText;
use Illuminate\Console\Command;

/**
 * Lists the questions the assistant could not answer, most frequent first.
 *   php artisan assistant:gaps
 *   php artisan assistant:gaps --limit=50 --days=30
 * Similar questions are grouped after simplifying them (case, Turkish letters, Arabic vowel marks).
 */
class AssistantGaps extends Command
{
    protected $signature = 'assistant:gaps {--limit=20 : how many to show} {--days=0 : only the last N days (0 = all)} {--all : include questions already marked as handled in the admin}';

    protected $description = 'Show the most frequent questions the assistant could not answer';

    public function handle(): int
    {
        $query = AssistantGap::query()->when(! $this->option('all'), fn ($q) => $q->whereNull('handled_at'));
        if ((int) $this->option('days') > 0) {
            $query->where('created_at', '>=', now()->subDays((int) $this->option('days')));
        }

        $groups = $query->get()
            ->groupBy(fn (AssistantGap $gap) => $gap->locale.'|'.SearchText::normalize($gap->text))
            ->map(fn ($items) => [
                'count' => $items->count(),
                'locale' => $items->first()->locale,
                'example' => $items->sortByDesc('created_at')->first()->text,
                'last' => $items->max('created_at'),
            ])
            ->sortByDesc('count')
            ->take((int) $this->option('limit'));

        if ($groups->isEmpty()) {
            $this->info('No unanswered questions yet.');

            return self::SUCCESS;
        }

        $this->table(['Times', 'Lang', 'Question', 'Last asked'],
            $groups->map(fn ($g) => [$g['count'], $g['locale'], $g['example'], (string) $g['last']])->values()->all());
        $this->line('Add keywords in config/assistant.php or data in the seeders to answer these.');

        return self::SUCCESS;
    }
}
