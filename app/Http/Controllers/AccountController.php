<?php

namespace App\Http\Controllers;

use App\Enums\TravelerType;
use App\Http\Requests\UpdateBaseRequest;
use App\Http\Requests\UpdateTravelerTypeRequest;
use App\Services\Trips\StartPoint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "My account": the user's base and "who are you?".
 * Every action works only on the logged-in user (auth middleware), never on another account.
 */
class AccountController extends Controller
{
    /** GET /account */
    public function show(Request $request): View
    {
        return view('account.show', [
            'user' => $request->user(),
            'base' => $request->user()->baseStart(),
            'options' => StartPoint::options(withAirports: false),
            'types' => TravelerType::cases(),
        ]);
    }

    /** PATCH /account/base — save or remove (empty field) the base. */
    public function updateBase(UpdateBaseRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->base = $request->baseCode();
        $user->save();

        return back()->with('status', $user->base ? __('Your base is saved.') : __('Your base is removed.'));
    }

    /** PATCH /account/traveler-type */
    public function updateTravelerType(UpdateTravelerTypeRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->traveler_type = $request->travelerType();
        $user->save();

        return back()->with('status', __('Saved. We show what fits you first; everything else is still there.'));
    }
}
