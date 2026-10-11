<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'activity_id',
    'user_id',
    'status',
    'comment',
    'action',
])]
class ActivityModerationHistory extends Model
{
    use HasFactory;

    protected $table = 'activity_moderation_histories';

    /**
     * Parent activity relationship.
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'activity_id');
    }

    /**
     * The moderator or user who performed the review action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Human-readable label for status.
     */
    public function statusLabel(): string
    {
        return Activity::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    /**
     * Bootstrap badge class for the historical status.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            Activity::STATUS_PUBLISH => 'text-bg-success',
            Activity::STATUS_UNDER_REVIEW => 'text-bg-info text-white',
            Activity::STATUS_NEED_CONNECTION => 'text-bg-warning',
            Activity::STATUS_REJECT => 'text-bg-danger',
            default => 'text-bg-secondary',
        };
    }
}
