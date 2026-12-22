<?php

namespace App\Models;

use App\Enums\TransportMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** How to get from a place to a nearby hub (usually a walk; a boat for Kız Kulesi). */
class PlaceHub extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'mode' => TransportMode::class,
            'minutes' => 'integer',
            'fare_units' => 'float',
        ];
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class);
    }

    public function hub(): BelongsTo
    {
        return $this->belongsTo(Hub::class);
    }
}
