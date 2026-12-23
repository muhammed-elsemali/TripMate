<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AirportController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PhraseController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\PublicTripController;
use App\Http\Controllers\RouteController;
use App\Http\Controllers\TripController;
use Illuminate\Support\Facades\Route;

// Home
Route::get('/', HomeController::class)->name('home');

// Places: list (with ?q= search and filters) and one place by its slug
Route::get('/places', [PlaceController::class, 'index'])->name('places.index');
Route::get('/places/{place}', [PlaceController::class, 'show'])->name('places.show');

// Plan a trip: the form, and the result (all choices are in the URL, so a plan can be shared)
Route::get('/plan', [PlanController::class, 'create'])->name('plan.create');
Route::get('/plan/result', [PlanController::class, 'result'])->name('plan.result');

// Quick route: from A to B, with an optional "arrive by" (all choices in the URL, shareable)
Route::get('/route', [RouteController::class, 'show'])->name('route.show');

// Assistant (rule-based, answers only from our data). Max 30 questions per minute per visitor.
Route::get('/assistant', [AssistantController::class, 'show'])->name('assistant.show');
Route::post('/assistant/ask', [AssistantController::class, 'ask'])->middleware('throttle:assistant')->name('assistant.ask');
Route::post('/assistant/clear', [AssistantController::class, 'clear'])->middleware('throttle:assistant')->name('assistant.clear');

// Airports (IST, SAW): "I just landed", "Going to the airport", and the arrival guide (offline once opened)
Route::get('/airport/arrive', [AirportController::class, 'arrive'])->name('airport.arrive');
Route::get('/airport/depart', [AirportController::class, 'depart'])->name('airport.depart');
Route::get('/airport/guide', [AirportController::class, 'guide'])->name('airport.guide');

// Guides for students, business travellers and visitors (work offline once opened, see public/sw.js)
Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
Route::get('/guides/{guide}', [GuideController::class, 'show'])->name('guides.show');

// Travel phrases (works offline once opened, see public/sw.js)
Route::get('/phrases', [PhraseController::class, 'index'])->name('phrases.index');

// "Show the driver" card: /driver/place:galata-kulesi or /driver/hub:taksim (?mode=ask for directions)
Route::get('/driver/{destination}', DriverController::class)->name('driver.show');

// ----- My trips -----
// Saving is open to guests: they are sent to log in, and the trip is saved right after.
Route::post('/trips', [TripController::class, 'store'])->middleware('throttle:trips-save')->name('trips.store');

Route::middleware('auth')->group(function () {
    Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    Route::get('/trips/resume', [TripController::class, 'resume'])->name('trips.resume');
    Route::get('/trips/{trip}', [TripController::class, 'show'])->whereNumber('trip')->name('trips.show');
    Route::patch('/trips/{trip}', [TripController::class, 'update'])->whereNumber('trip')->name('trips.update');
    Route::patch('/trips/{trip}/share', [TripController::class, 'share'])->whereNumber('trip')->name('trips.share');
    Route::delete('/trips/{trip}', [TripController::class, 'destroy'])->whereNumber('trip')->name('trips.destroy');

    // My account: my base and "who are you?" (always the logged-in user only)
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::patch('/account/base', [AccountController::class, 'updateBase'])->middleware('throttle:20,1')->name('account.base');
    Route::patch('/account/traveler-type', [AccountController::class, 'updateTravelerType'])->middleware('throttle:20,1')->name('account.traveler');
});

// A shared trip: public, read-only. Max 60 requests per minute per visitor.
Route::get('/t/{token}', PublicTripController::class)->middleware('throttle:60,1')->name('trips.public');

// Shown by the service worker (public/sw.js) when there is no internet.
Route::view('/offline', 'offline')->name('offline');

// Change language: /lang/ar, /lang/tr, /lang/en
Route::get('/lang/{locale}', LocaleController::class)->middleware('throttle:60,1')->name('lang.switch');

// ----- Accounts -----
// "guest" = only for visitors who are NOT logged in (logged-in users are sent to Home).
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:auth-forms');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:auth-forms');
});

// Log out is a POST form (not a link), so other websites can't log users out.
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// ----- Admin area -----
// "admin" = logged-in admin only; everybody else gets a 404 (see EnsureAdmin). 120 requests/minute.
Route::prefix('admin')->name('admin.')->middleware(['admin', 'throttle:admin'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::resource('places', Admin\PlaceController::class)->except('show');
    Route::post('places/{place}/verify', [Admin\PlaceController::class, 'verify'])->name('places.verify');

    Route::resource('phrases', Admin\PhraseController::class)->except('show');

    Route::resource('guides', Admin\GuideController::class)->except('show');

    Route::get('gaps', [Admin\GapController::class, 'index'])->name('gaps.index');
    Route::post('gaps/{gap}/handle', [Admin\GapController::class, 'handle'])->name('gaps.handle');
    Route::delete('gaps/{gap}', [Admin\GapController::class, 'destroy'])->name('gaps.destroy');

    // Read-only on purpose
    Route::get('transport', Admin\TransportController::class)->name('transport');
    Route::get('users', Admin\UserController::class)->name('users');
});

// Any unknown address: our styled 404 page, in the visitor's language
// (going through the web middleware, so the language is known).
Route::fallback(fn () => abort(404));
