<?php

namespace App\Models;

use Database\Factories\NewsletterSubscriberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'email',
    'name',
    'status',
    'source',
    'consented_at',
    'consent_ip',
    'confirmation_sent_at',
    'confirmed_at',
    'unsubscribed_at',
    'unsubscribe_reason',
])]
class NewsletterSubscriber extends Model
{
    /** @use HasFactory<NewsletterSubscriberFactory> */
    use HasFactory, MassPrunable;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SUBSCRIBED = 'subscribed';

    public const STATUS_UNSUBSCRIBED = 'unsubscribed';

    /**
     * @var array<string, string>
     */
    public const STATUSES = [
        self::STATUS_PENDING => 'Awaiting confirmation',
        self::STATUS_SUBSCRIBED => 'Subscribed',
        self::STATUS_UNSUBSCRIBED => 'Unsubscribed',
    ];

    /**
     * Reasons offered on the unsubscribe page.
     *
     * @var list<string>
     */
    public const UNSUBSCRIBE_REASONS = [
        'Too many emails',
        'The content is not relevant to me',
        'I never signed up',
        'I prefer not to say',
    ];

    /**
     * Hours a confirmation link stays valid.
     */
    public const CONFIRMATION_TTL_HOURS = 72;

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function (NewsletterSubscriber $subscriber): void {
            $subscriber->email = mb_strtolower(trim($subscriber->email));
            $subscriber->token ??= static::newToken();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'consented_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    /**
     * Random, unguessable token used in confirm and unsubscribe links.
     */
    public static function newToken(): string
    {
        return Str::random(48);
    }

    /**
     * Unconfirmed sign-ups older than the configured window are deleted by `model:prune`.
     */
    public function prunable(): Builder
    {
        return static::query()
            ->where('status', self::STATUS_PENDING)
            ->where('created_at', '<', now()->subDays(config('newsletter.prune_unconfirmed_after_days')));
    }

    /**
     * Only confirmed, active subscribers.
     */
    public function scopeSubscribed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SUBSCRIBED);
    }

    /**
     * Whether a pending confirmation link has expired.
     */
    public function confirmationExpired(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->confirmation_sent_at?->lt(now()->subHours(self::CONFIRMATION_TTL_HOURS));
    }

    /**
     * Mark the subscription as confirmed.
     */
    public function confirm(): void
    {
        $this->forceFill([
            'status' => self::STATUS_SUBSCRIBED,
            'confirmed_at' => now(),
            'unsubscribed_at' => null,
            'unsubscribe_reason' => null,
        ])->save();
    }

    /**
     * Mark the subscription as cancelled. The token is kept so the same link can show the status.
     */
    public function unsubscribe(?string $reason = null): void
    {
        $this->forceFill([
            'status' => self::STATUS_UNSUBSCRIBED,
            'unsubscribed_at' => now(),
            'unsubscribe_reason' => $reason,
        ])->save();
    }

    /**
     * Public link that confirms the subscription.
     */
    public function confirmUrl(): string
    {
        return route('subscribe.confirm', $this->token);
    }

    /**
     * Public link that cancels the subscription.
     */
    public function unsubscribeUrl(): string
    {
        return route('subscribe.unsubscribe', $this->token);
    }

    /**
     * Soft badge class used in the admin list.
     */
    public function statusPillClass(): string
    {
        return match ($this->status) {
            self::STATUS_SUBSCRIBED => 'status-publish',
            self::STATUS_PENDING => 'status-need-connection',
            default => 'status-reject',
        };
    }
}
