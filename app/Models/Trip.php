<?php

namespace App\Models;

use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A plan the user saved. See the create_trips_table migration for the columns.
 */
class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use HasFactory;

    protected $fillable = ['title', 'plan', 'query', 'is_shared', 'public_token'];

    /** Never put the secret token in arrays/JSON by accident. */
    protected $hidden = ['public_token'];

    protected function casts(): array
    {
        return [
            'plan' => 'array',
            'query' => 'array',
            'is_shared' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Turn the public link on (with a NEW random token) or off (token removed → old link gives 404). */
    public function setShared(bool $shared): void
    {
        $this->is_shared = $shared;
        $this->public_token = $shared ? Str::random(40) : null;
        $this->save();
    }

    public function publicUrl(): ?string
    {
        return $this->is_shared && $this->public_token ? route('trips.public', $this->public_token) : null;
    }

    public function stopsCount(): int
    {
        return count($this->plan['stops'] ?? []);
    }

    public function totalMinutes(): int
    {
        return (int) (($this->plan['totals']['travel'] ?? 0) + ($this->plan['totals']['visit'] ?? 0));
    }
}
