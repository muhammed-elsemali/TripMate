<?php

namespace App\Models;

use App\Enums\HubType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A station or pier in the transport graph (see the create_transport_tables migration). */
class Hub extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => HubType::class,
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    /** Name in the current language, falling back to Turkish (the name on the station signs). */
    public function t(string $field = 'name', ?string $locale = null): string
    {
        $value = $this->getAttribute("{$field}_".($locale ?? app()->getLocale()));

        return filled($value) ? $value : $this->getAttribute("{$field}_tr");
    }

    public function isAirport(): bool
    {
        return $this->type === HubType::Airport;
    }

    /** Only the two airports (IST, SAW). */
    public function scopeAirports($query)
    {
        return $query->where('type', HubType::Airport->value);
    }

    /** Every hub except the airports (for "start from a station" lists). */
    public function scopeNotAirports($query)
    {
        return $query->where('type', '!=', HubType::Airport->value);
    }

    public function outgoingLinks(): HasMany
    {
        return $this->hasMany(Link::class, 'from_hub_id');
    }

    public function incomingLinks(): HasMany
    {
        return $this->hasMany(Link::class, 'to_hub_id');
    }
}
