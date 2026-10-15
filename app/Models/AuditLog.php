<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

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
     * Action groups used for filtering, keyed by category.
     *
     * @var array<string, array{label: string, patterns: list<string>}>
     */
    public const CATEGORIES = [
        'auth' => ['label' => 'Sign-in', 'patterns' => ['login', 'logout', 'user_registered', 'password_reset']],
        'activity' => ['label' => 'Activities', 'patterns' => ['activity_%', 'event_%']],
        'user' => ['label' => 'Users', 'patterns' => ['user_created', 'user_updated', 'user_deleted', 'user_status_changed']],
        'system' => ['label' => 'System', 'patterns' => ['settings_%', 'newsletter_%', 'subscriber_%', 'audit_%']],
    ];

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
            'password_reset' => 'Password Reset',
            'settings_updated' => 'Settings Updated',
            'newsletter_created' => 'Newsletter Created',
            'newsletter_updated' => 'Newsletter Updated',
            'newsletter_deleted' => 'Newsletter Deleted',
            'subscriber_added' => 'Subscriber Added',
            'subscriber_unsubscribed' => 'Subscriber Removed',
            'subscriber_restored' => 'Subscriber Restored',
            'subscriber_confirmation_resent' => 'Confirmation Resent',
            'subscriber_deleted' => 'Subscriber Deleted',
            'subscriber_exported' => 'Subscribers Exported',
            default => str_replace('_', ' ', ucfirst($this->action)),
        };
    }

    /**
     * Apply the audit trail filters (search, action, category, user, date range).
     *
     * @param  array{search?: string, action?: string, category?: string, user_id?: string|int, from?: string, to?: string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, fn (Builder $q, string $search) => $q->where(function (Builder $inner) use ($search): void {
                $inner->where('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('subject_id', $search)
                    ->orWhereHas('user', fn (Builder $uq) => $uq->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            }))
            ->when($filters['action'] ?? null, fn (Builder $q, string $action) => $q->where('action', $action))
            ->when(isset(self::CATEGORIES[$filters['category'] ?? '']), function (Builder $q) use ($filters): void {
                $q->where(function (Builder $inner) use ($filters): void {
                    foreach (self::CATEGORIES[$filters['category']]['patterns'] as $pattern) {
                        $inner->orWhere('action', str_contains($pattern, '%') ? 'like' : '=', $pattern);
                    }
                });
            })
            ->when($filters['user_id'] ?? null, fn (Builder $q, string|int $userId) => $q->where('user_id', $userId))
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->where('created_at', '<=', Carbon::parse($to)->endOfDay()));
    }

    /**
     * Soft colour + icon for the action, e.g. ['success', 'bi-plus-circle'].
     *
     * @return array{0: string, 1: string}
     */
    public function actionTone(): array
    {
        return match (true) {
            in_array($this->action, ['login', 'logout'], true) => ['info', 'bi-box-arrow-in-right'],
            $this->action === 'user_registered' => ['primary', 'bi-person-plus'],
            str_ends_with($this->action, '_created') => ['success', 'bi-plus-circle'],
            str_ends_with($this->action, '_updated') => ['primary', 'bi-pencil'],
            str_ends_with($this->action, '_deleted') => ['danger', 'bi-trash'],
            str_ends_with($this->action, '_moderated') => ['warning', 'bi-shield-check'],
            $this->action === 'user_status_changed' => ['warning', 'bi-toggle-on'],
            default => ['secondary', 'bi-gear'],
        };
    }

    /**
     * Admin routes for subjects that can be linked from the audit trail.
     *
     * @var array<class-string, string>
     */
    public const SUBJECT_ROUTES = [
        Activity::class => 'activities.show',
        User::class => 'users.edit',
        Newsletter::class => 'newsletters.edit',
    ];

    /**
     * Admin URL of the affected record, given the ids that still exist per subject type.
     *
     * @param  array<class-string, array<string, true>>  $existingSubjects
     */
    public function subjectUrl(array $existingSubjects): ?string
    {
        $route = self::SUBJECT_ROUTES[$this->subject_type] ?? null;

        return $route && isset($existingSubjects[$this->subject_type][$this->subject_id])
            ? route($route, $this->subject_id)
            : null;
    }
}
