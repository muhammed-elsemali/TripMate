<?php

namespace App\Http\Controllers;

use App\Services\DriverCard;
use App\Support\SafeBack;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * GET /driver/{destination}?mode=go|ask
 * destination = "place:galata-kulesi" or "hub:taksim". Open to everyone (no login).
 */
class DriverController extends Controller
{
    public function __invoke(Request $request, string $destination): View
    {
        $card = DriverCard::forCode($destination, (string) $request->query('mode', 'go'));
        abort_if($card === null, 404);

        return view('driver.show', [
            'card' => $card,
            'backUrl' => SafeBack::url($request, route('home'), ['/offline', '/driver']),
        ]);
    }
}
