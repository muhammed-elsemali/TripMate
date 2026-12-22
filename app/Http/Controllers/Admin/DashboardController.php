<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAction;
use App\Models\AssistantGap;
use App\Models\Phrase;
use App\Models\Place;
use App\Models\Trip;
use App\Models\User;
use Illuminate\View\View;

/** GET /admin — counts, places that need checking, recent changes. */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'counts' => [
                'Places' => Place::count(),
                'Phrases' => Phrase::count(),
                'Users' => User::count(),
                'Saved trips' => Trip::count(),
                'Unanswered questions' => AssistantGap::whereNull('handled_at')->count(),
            ],
            // Never verified, or verified more than 6 months ago.
            'stalePlaces' => Place::query()
                ->where(fn ($q) => $q->whereNull('last_verified_at')->orWhere('last_verified_at', '<', now()->subMonths(6)))
                ->orderBy('last_verified_at')->orderBy('name_en')
                ->get(),
            'recent' => AdminAction::with('user:id,name')->latest('created_at')->latest('id')->limit(15)->get(),
        ]);
    }
}
