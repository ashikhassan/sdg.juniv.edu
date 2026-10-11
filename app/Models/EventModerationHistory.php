<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'event_id',
    'user_id',
    'status',
    'comment',
    'action',
])]
class EventModerationHistory extends Model
{
    use HasFactory;

    /**
     * Parent event relationship.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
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
        return Event::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    /**
     * Bootstrap badge class for the historical status.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            Event::STATUS_PUBLISH => 'text-bg-success',
            Event::STATUS_UNDER_REVIEW => 'text-bg-info text-white',
            Event::STATUS_NEED_CONNECTION => 'text-bg-warning',
            Event::STATUS_REJECT => 'text-bg-danger',
            default => 'text-bg-secondary',
        };
    }
}
