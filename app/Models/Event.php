<?php

namespace App\Models;

use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'title',
    'description',
    'event_types',
    'evidence_url',
    'evidence_file',
    'evidence_original_name',
    'evidence_file_type',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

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

    /**
     * Allowed event types with human-readable labels.
     *
     * @var array<string, string>
     */
    public const EVENT_TYPES = [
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
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function (Event $event): void {
            if (blank($event->id)) {
                $event->id = static::generateShortUuid();
            }
        });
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
            'event_types' => 'array',
        ];
    }

    /**
     * Get the creator user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
