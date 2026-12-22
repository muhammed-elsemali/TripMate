<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A short walk directly between two places that are close to each other. */
class PlaceLink extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['minutes' => 'integer'];
    }

    public function fromPlace(): BelongsTo
    {
        return $this->belongsTo(Place::class, 'from_place_id');
    }

    public function toPlace(): BelongsTo
    {
        return $this->belongsTo(Place::class, 'to_place_id');
    }
}
