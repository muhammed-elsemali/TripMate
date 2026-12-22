<?php

namespace App\Models;

use App\Enums\TransportMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A ride or a short walk between two hubs. Minutes are approximate. */
class Link extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'mode' => TransportMode::class,
            'minutes' => 'integer',
            'fare_units' => 'float',
            'bidirectional' => 'boolean',
        ];
    }

    public function fromHub(): BelongsTo
    {
        return $this->belongsTo(Hub::class, 'from_hub_id');
    }

    public function toHub(): BelongsTo
    {
        return $this->belongsTo(Hub::class, 'to_hub_id');
    }
}
