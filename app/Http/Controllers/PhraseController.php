<?php

namespace App\Http\Controllers;

use App\Enums\PhraseCategory;
use App\Models\Phrase;
use App\Support\SearchText;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * GET /phrases — all travel phrases, grouped by category.
 * ?q=… filters on the server (works without JavaScript); with JavaScript the search is instant.
 */
class PhraseController extends Controller
{
    public function index(Request $request): View
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $needle = SearchText::normalize($q);

        $phrases = Phrase::query()->orderBy('sort')->get()
            ->filter(fn (Phrase $phrase) => $needle === '' || str_contains($phrase->searchText(), $needle))
            ->sortBy(fn (Phrase $phrase) => [$phrase->category->order(), $phrase->sort]);

        $groups = collect(PhraseCategory::cases())
            ->map(fn (PhraseCategory $category) => [
                'category' => $category,
                'phrases' => $phrases->where('category', $category)->values(),
            ])
            ->filter(fn ($group) => $group['phrases']->isNotEmpty())
            ->values();

        return view('phrases.index', [
            'groups' => $groups,
            'categories' => PhraseCategory::cases(),
            'q' => $q,
            'total' => $phrases->count(),
        ]);
    }
}
