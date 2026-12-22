<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TravelerType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GuideRequest;
use App\Models\AdminAction;
use App\Models\Guide;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Admin: guides and their items (one form for a guide with all its items). */
class GuideController extends Controller
{
    public function index(): View
    {
        return view('admin.guides.index', [
            'guides' => Guide::withCount([
                'items',
                'items as unchecked_count' => fn ($q) => $q->where(fn ($q) => $q->whereNull('verified_at')->orWhere('needs_check', true)),
            ])->orderBy('sort')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.guides.form', ['guide' => new Guide(['sort' => 0]), 'items' => collect(), 'audiences' => TravelerType::cases()]);
    }

    public function store(GuideRequest $request): RedirectResponse
    {
        $guide = DB::transaction(function () use ($request) {
            $guide = Guide::create($request->guideData());
            $this->saveItems($guide, $request->itemRows());

            return $guide;
        });
        AdminAction::record('create', 'guide', $guide->id, "{$guide->title_en} ({$guide->slug})");

        return redirect()->route('admin.guides.edit', $guide)->with('status', 'Guide created.');
    }

    public function edit(Guide $guide): View
    {
        return view('admin.guides.form', ['guide' => $guide, 'items' => $guide->items()->get(), 'audiences' => TravelerType::cases()]);
    }

    public function update(GuideRequest $request, Guide $guide): RedirectResponse
    {
        $summary = DB::transaction(function () use ($request, $guide) {
            $guide->fill($request->guideData());
            $changed = array_keys($guide->getDirty());
            $guide->save();
            $items = $this->saveItems($guide, $request->itemRows());

            return ($changed ? implode(', ', $changed) : 'no guide changes')."; items: {$items}";
        });
        AdminAction::record('update', 'guide', $guide->id, "{$guide->slug}: {$summary}");

        return redirect()->route('admin.guides.edit', $guide)->with('status', 'Guide saved.');
    }

    public function destroy(Guide $guide): RedirectResponse
    {
        AdminAction::record('delete', 'guide', $guide->id, "{$guide->title_en} ({$guide->slug})");
        $guide->delete(); // items are deleted with it (cascade)

        return redirect()->route('admin.guides.index')->with('status', 'Guide deleted.');
    }

    /** Create, update or delete items. Only items of THIS guide can be changed. Returns a short summary. */
    private function saveItems(Guide $guide, array $rows): string
    {
        $count = ['added' => 0, 'changed' => 0, 'deleted' => 0];
        foreach ($rows as $row) {
            $item = $row['id'] ? $guide->items()->whereKey($row['id'])->first() : null;
            if ($row['id'] && $item === null) {
                continue; // an id from another guide (or a deleted one): ignore
            }
            if ($row['delete']) {
                if ($item) {
                    $item->delete();
                    $count['deleted']++;
                }

                continue;
            }
            if ($item) {
                $item->fill($row['values']);
                if ($item->isDirty()) {
                    $item->save();
                    $count['changed']++;
                }
            } else {
                $guide->items()->create($row['values']);
                $count['added']++;
            }
        }

        return "{$count['added']} added, {$count['changed']} changed, {$count['deleted']} deleted";
    }
}
