<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One change made in the admin area. Write it with AdminAction::record(...).
 */
class AdminAction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'summary'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Log a change by the logged-in admin, e.g. AdminAction::record('verify', 'place', $place->id, 'Galata Kulesi'). */
    public static function record(string $action, string $subjectType, ?int $subjectId, string $summary): self
    {
        return self::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'summary' => mb_substr($summary, 0, 200),
        ]);
    }
}
