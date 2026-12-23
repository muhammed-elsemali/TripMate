<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\RoutePreference;
use App\Enums\TravelerType;
use App\Services\Trips\StartPoint;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',   // NOT fillable: only `php artisan admin:make` changes it
            'traveler_type' => TravelerType::class,
        ];
    }

    /**
     * The user's base as a start point, or null (not set, or the place no longer exists).
     * `base` and `traveler_type` are not fillable: only AccountController sets them, after validation.
     */
    public function baseStart(): ?StartPoint
    {
        return $this->base ? StartPoint::resolve($this->base) : null;
    }

    /** Default route preference: from the traveller type, else fastest. */
    public function defaultPreference(): RoutePreference
    {
        return $this->traveler_type?->preference() ?? RoutePreference::Fastest;
    }

    /** The user's saved trips, newest first. */
    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class)->latest();
    }
}
