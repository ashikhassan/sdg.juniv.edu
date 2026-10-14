<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use App\Support\SdgGoals;
use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUniqueStringIds;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'id',
    'user_id',
    'title',
    'intro',
    'description',
    'activity_types',
    'sdg_goals',
    'evidence_url',
    'evidence_file',
    'evidence_original_name',
    'evidence_file_type',
    'status',
    'moderation_comment',
    'reviewed_by',
    'reviewed_at',
])]
class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
    use HasFactory, HasUniqueStringIds;

    /**
     * Database table associated with the model.
     *
     * @var string
     */
    protected $table = 'activities';

    /**
     * Default model attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The data type of the primary key.
     *
     * @var string
     */
    protected $keyType = 'string';

    public const STATUS_PENDING = 'pending';

    public const STATUS_UNDER_REVIEW = 'under review';

    public const STATUS_PUBLISH = 'publish';

    public const STATUS_REJECT = 'reject';

    public const STATUS_NEED_CONNECTION = 'need connection';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_UNDER_REVIEW => 'Under Review',
        self::STATUS_PUBLISH => 'Published',
        self::STATUS_REJECT => 'Rejected',
        self::STATUS_NEED_CONNECTION => 'Need Connection',
    ];

    /**
     * Allowed activity types with human-readable labels.
     *
     * @var array<string, string>
     */
    public const ACTIVITY_TYPES = [
        'seminars' => 'Seminars',
        'workshops' => 'Workshops',
        'fairs' => 'Fairs',
        'symposiums' => 'Symposiums',
        'conferences' => 'Conferences',
        'research activities' => 'Research Activities',
        'community engagement' => 'Community Engagement',
        'training programs' => 'Training Programs',
    ];

    /**
     * Pre-defined recommended tags for sustainability activities.
     *
     * @var list<string>
     */
    public const PREDEFINED_TAGS = [
        'Biodiversity',
        'Campus life',
        'Community',
        'Education',
        'Partnerships',
        'Research',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function (Activity $activity): void {
            if (blank($activity->id)) {
                $activity->id = static::generateShortUuid();
            }

            if (blank($activity->status)) {
                $activity->status = self::STATUS_PENDING;
            }
        });
    }

    /**
     * Generate a new unique key for the model.
     */
    public function newUniqueId(): string
    {
        return static::generateShortUuid();
    }

    /**
     * Determine if given key is valid.
     */
    protected function isValidUniqueId($value): bool
    {
        return is_string($value) && ! empty($value);
    }

    /**
     * Generate a unique random short UUID.
     */
    public static function generateShortUuid(int $length = 10): string
    {
        do {
            $id = strtolower(Str::random($length));
        } while (static::where('id', $id)->exists());

        return $id;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_types' => 'array',
            'sdg_goals' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * SQL expression for the publication date (approval time, falling back to creation).
     */
    public const PUBLISHED_AT_SQL = 'COALESCE(activities.reviewed_at, activities.created_at)';

    /**
     * Only activities that are publicly visible.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('activities.status', self::STATUS_PUBLISH);
    }

    /**
     * Publication date: approval time, falling back to creation.
     */
    public function publishedAt(): Carbon
    {
        return $this->reviewed_at ?? $this->created_at;
    }

    /**
     * Published activities whose publication date falls within the given month.
     */
    public function scopePublishedInMonth(Builder $query, Carbon $month): Builder
    {
        return $query
            ->where('activities.status', self::STATUS_PUBLISH)
            ->whereRaw(self::PUBLISHED_AT_SQL.' BETWEEN ? AND ?', [
                $month->copy()->startOfMonth(),
                $month->copy()->endOfMonth(),
            ]);
    }

    /**
     * Strip unsafe markup from rich-text descriptions before they are stored.
     */
    protected function description(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): string => HtmlSanitizer::clean($value),
        );
    }

    /**
     * Published activities are visible to everyone; others only to their author and moderators.
     */
    public function isVisibleTo(User $user): bool
    {
        return $this->isPublished() || $user->canModerate() || $this->user_id === $user->id;
    }

    /**
     * Authors may edit their own activities; moderators and admins may edit any.
     */
    public function isEditableBy(User $user): bool
    {
        return $user->canModerate() || $this->user_id === $user->id;
    }

    /**
     * Authors may delete their own activities; moderators and admins may delete any.
     */
    public function isDeletableBy(User $user): bool
    {
        return $user->canModerate() || $this->user_id === $user->id;
    }

    /**
     * Tags mapped through activity_tag pivot table.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Get array of tag names.
     *
     * @return list<string>
     */
    public function getTagNamesAttribute(): array
    {
        return $this->tags->pluck('name')->all();
    }

    /**
     * Synchronize tags by names.
     *
     * @param  array<string>  $tagNames
     */
    public function syncTags(array $tagNames): void
    {
        $tagIds = [];
        foreach ($tagNames as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            $tag = Tag::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name)]
            );
            $tagIds[] = $tag->id;
        }

        $this->tags()->sync($tagIds);
    }

    /**
     * Get structured details for all associated SDG goals.
     *
     * @return list<array{id: int, code: string, number: int, title: string, full_title: string, url: string, color: string, icon: string, keywords: list<string>}>
     */
    public function sdgGoalsDetails(): array
    {
        return SdgGoals::findMany($this->sdg_goals);
    }

    /**
     * Get the creator user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the reviewing user (moderator/admin).
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Associated attachments (pdf, doc, link, image).
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(ActivityAttachment::class, 'activity_id');
    }

    /**
     * First uploaded image attachment, used as cover visual.
     */
    public function coverImage(): ?ActivityAttachment
    {
        return $this->attachments
            ->first(fn (ActivityAttachment $attachment): bool => $attachment->isImage() && filled($attachment->file_path));
    }

    /**
     * Plain-text summary: intro when set, otherwise trimmed description.
     */
    public function summary(int $limit = 260): string
    {
        $text = filled($this->intro) ? $this->intro : strip_tags((string) $this->description);

        return Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode($text))), $limit);
    }

    /**
     * Associated moderation note and status history records.
     */
    public function moderationHistories(): HasMany
    {
        return $this->hasMany(ActivityModerationHistory::class, 'activity_id')->latest('id');
    }

    /**
     * Determine if activity is published.
     */
    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISH;
    }

    /**
     * Determine if activity is pending approval.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Determine if activity is under review.
     */
    public function isUnderReview(): bool
    {
        return $this->status === self::STATUS_UNDER_REVIEW;
    }

    /**
     * Determine if activity is rejected.
     */
    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECT;
    }

    /**
     * Determine if activity needs connection / revision.
     */
    public function needsConnection(): bool
    {
        return $this->status === self::STATUS_NEED_CONNECTION;
    }

    /**
     * Badge CSS class for status.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISH => 'text-bg-success',
            self::STATUS_UNDER_REVIEW => 'text-bg-info',
            self::STATUS_REJECT => 'text-bg-danger',
            self::STATUS_NEED_CONNECTION => 'text-bg-warning',
            default => 'text-bg-secondary',
        };
    }

    /**
     * CSS modifier for the soft status pill (status-publish, status-under-review, ...).
     */
    public function statusPillClass(): string
    {
        return 'status-'.Str::slug($this->status);
    }

    /**
     * Determine if evidence file is an image.
     */
    public function isEvidenceImage(): bool
    {
        return $this->evidence_file_type === 'image';
    }

    /**
     * Determine if evidence file is a PDF.
     */
    public function isEvidencePdf(): bool
    {
        return $this->evidence_file_type === 'pdf';
    }

    /**
     * Get public URL for the evidence file if present.
     */
    public function evidenceFileUrl(): ?string
    {
        if (! $this->evidence_file) {
            return null;
        }

        return Storage::url($this->evidence_file);
    }
}
