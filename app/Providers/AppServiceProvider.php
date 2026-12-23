<?php

namespace App\Providers;

use App\Contracts\AssistantInterface;
use App\Models\Trip;
use App\Models\User;
use App\Policies\TripPolicy;
use App\Services\Assistant\RuleBasedAssistant;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The assistant is chosen in config/tripmate.php → 'assistant'.
        $this->app->bind(AssistantInterface::class, function ($app) {
            return match (config('tripmate.assistant')) {
                'rule_based' => $app->make(RuleBasedAssistant::class),
                default => throw new \InvalidArgumentException('Unknown assistant: '.config('tripmate.assistant')),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Who may do what with a trip (only the owner) — see app/Policies/TripPolicy.php
        Gate::policy(Trip::class, TripPolicy::class);

        // Admin area: only users with is_admin = true (see app/Http/Middleware/EnsureAdmin.php).
        Gate::define('access-admin', fn (User $user) => $user->is_admin === true);
        RateLimiter::for('admin', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));

        // Assistant: at most 30 messages per minute per visitor (IP address).
        RateLimiter::for('assistant', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        // Login and register forms: at most 10 tries per minute per IP address.
        // (Login also has its own stricter limit per email: app/Http/Requests/Auth/LoginRequest.php.)
        RateLimiter::for('auth-forms', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // Saving a trip: at most 20 per minute per user (or IP for guests).
        RateLimiter::for('trips-save', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
    }
}
