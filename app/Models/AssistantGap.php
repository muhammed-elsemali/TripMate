<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A question the assistant could not answer. No personal data (see the migration). */
class AssistantGap extends Model
{
    public const UPDATED_AT = null; // only created_at

    protected $fillable = ['text', 'locale'];
}
