<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\AssistantGap;
use App\Support\SearchText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Admin: questions the assistant could not answer, grouped (same words, same language)
 * and sorted by how often they were asked.
 */
class GapController extends Controller
{
    public function index(Request $request): View
    {
        $showHandled = $request->boolean('handled');

        $groups = AssistantGap::query()
            ->when(! $showHandled, fn ($q) => $q->whereNull('handled_at'))
            ->get()
            ->groupBy(fn (AssistantGap $gap) => $this->key($gap))
            ->map(fn (Collection $items) => [
                'gap' => $items->sortByDesc('id')->first(),   // the newest one stands for the group
                'count' => $items->count(),
                'handled' => $items->every(fn ($g) => $g->handled_at !== null),
                'last' => $items->max('created_at'),
            ])
            ->sortByDesc('count')
            ->values();

        return view('admin.gaps', compact('groups', 'showHandled'));
    }

    /** Mark the whole group (all same questions) as handled. */
    public function handle(AssistantGap $gap): RedirectResponse
    {
        $ids = $this->groupIds($gap);
        AssistantGap::whereIn('id', $ids)->update(['handled_at' => now()]);
        AdminAction::record('handle', 'gap', $gap->id, '"'.$gap->text.'" ×'.count($ids));

        return back()->with('status', 'Marked as handled.');
    }

    public function destroy(AssistantGap $gap): RedirectResponse
    {
        $ids = $this->groupIds($gap);
        AdminAction::record('delete', 'gap', $gap->id, '"'.$gap->text.'" ×'.count($ids));
        AssistantGap::whereIn('id', $ids)->delete();

        return back()->with('status', 'Deleted.');
    }

    private function key(AssistantGap $gap): string
    {
        return $gap->locale.'|'.SearchText::normalize($gap->text);
    }

    private function groupIds(AssistantGap $gap): array
    {
        $key = $this->key($gap);

        return AssistantGap::where('locale', $gap->locale)->get()
            ->filter(fn ($g) => $this->key($g) === $key)->pluck('id')->all();
    }
}
