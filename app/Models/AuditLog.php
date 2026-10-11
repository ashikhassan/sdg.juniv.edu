<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'action',
    'description',
    'subject_type',
    'subject_id',
    'properties',
    'ip_address',
    'user_agent',
])]
class AuditLog extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    /**
     * User who initiated the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Reusable recorder for any admin or user activity.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function record(
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?User $user = null
    ): self {
        $currentUser = $user ?? auth()->user();

        return static::create([
            'user_id' => $currentUser?->id,
            'action' => $action,
            'description' => $description,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id' => $subject ? (string) $subject->getKey() : null,
            'properties' => $properties ?: null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Bootstrap badge class for the action.
     */
    public function actionBadgeClass(): string
    {
        return match ($this->action) {
            'login' => 'text-bg-info text-white',
            'logout' => 'text-bg-secondary',
            'user_registered' => 'text-bg-primary',
            'activity_created', 'event_created', 'user_created' => 'text-bg-success',
            'activity_updated', 'event_updated', 'user_updated' => 'text-bg-primary',
            'activity_moderated', 'event_moderated' => 'text-bg-warning',
            'activity_deleted', 'event_deleted', 'user_deleted' => 'text-bg-danger',
            'user_status_changed' => 'text-bg-dark',
            default => 'text-bg-secondary',
        };
    }

    /**
     * Human-readable label for the action.
     */
    public function actionLabel(): string
    {
        return match ($this->action) {
            'activity_created', 'event_created' => 'Activity Created',
            'activity_updated', 'event_updated' => 'Activity Updated',
            'activity_deleted', 'event_deleted' => 'Activity Deleted',
            'activity_moderated', 'event_moderated' => 'Activity Moderated',
            'user_created' => 'User Created',
            'user_updated' => 'User Updated',
            'user_deleted' => 'User Deleted',
            'user_status_changed' => 'Status Changed',
            'user_registered' => 'Registration',
            'login' => 'Login',
            'logout' => 'Logout',
            default => str_replace('_', ' ', ucfirst($this->action)),
        };
    }
}
