<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PhraseCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PhraseRequest;
use App\Models\AdminAction;
use App\Models\Phrase;
use App\Support\SearchText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin: travel phrases. */
class PhraseController extends Controller
{
    public function index(Request $request): View
    {
        $q = SearchText::normalize((string) $request->query('q', ''));
        $category = PhraseCategory::tryFrom((string) $request->query('category'));

        $phrases = Phrase::query()
            ->when($category, fn ($query) => $query->where('category', $category))
            ->orderBy('category')->orderBy('sort')->get()
            ->filter(fn (Phrase $p) => $q === '' || str_contains($p->searchText(), $q) || str_contains($p->slug, $q));

        return view('admin.phrases.index', [
            'phrases' => $phrases,
            'categories' => PhraseCategory::cases(),
            'category' => $category,
            'q' => $request->query('q', ''),
        ]);
    }

    public function create(): View
    {
        return view('admin.phrases.form', ['phrase' => new Phrase(['sort' => 0]), 'categories' => PhraseCategory::cases()]);
    }

    public function store(PhraseRequest $request): RedirectResponse
    {
        $phrase = Phrase::create($request->phraseData());
        AdminAction::record('create', 'phrase', $phrase->id, "{$phrase->text_tr} ({$phrase->slug})");

        return redirect()->route('admin.phrases.index')->with('status', 'Phrase created.');
    }

    public function edit(Phrase $phrase): View
    {
        return view('admin.phrases.form', ['phrase' => $phrase, 'categories' => PhraseCategory::cases()]);
    }

    public function update(PhraseRequest $request, Phrase $phrase): RedirectResponse
    {
        $phrase->fill($request->phraseData());
        $changed = array_keys($phrase->getDirty());
        $phrase->save();

        AdminAction::record('update', 'phrase', $phrase->id, "{$phrase->slug}: ".($changed ? implode(', ', $changed) : 'no changes'));

        return redirect()->route('admin.phrases.edit', $phrase)->with('status', 'Phrase saved.');
    }

    public function destroy(Phrase $phrase): RedirectResponse
    {
        AdminAction::record('delete', 'phrase', $phrase->id, "{$phrase->text_tr} ({$phrase->slug})");
        $phrase->delete();

        return redirect()->route('admin.phrases.index')->with('status', 'Phrase deleted.');
    }
}
