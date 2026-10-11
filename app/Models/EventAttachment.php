<?php

namespace App\Models;

use Database\Factories\EventAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'event_id',
    'type',
    'title',
    'url',
    'file_path',
    'file_name',
    'file_size',
    'mime_type',
])]
class EventAttachment extends Model
{
    /** @use HasFactory<EventAttachmentFactory> */
    use HasFactory;

    public const TYPE_PDF = 'pdf';

    public const TYPE_DOC = 'doc';

    public const TYPE_LINK = 'link';

    public const TYPE_IMAGE = 'image';

    public const TYPES = [
        self::TYPE_PDF => 'PDF Document',
        self::TYPE_DOC => 'Word / Document',
        self::TYPE_LINK => 'Web Link',
        self::TYPE_IMAGE => 'Image File',
    ];

    /**
     * Parent event relationship.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    /**
     * Check if attachment is a web link.
     */
    public function isLink(): bool
    {
        return $this->type === self::TYPE_LINK;
    }

    /**
     * Check if attachment is an image.
     */
    public function isImage(): bool
    {
        return $this->type === self::TYPE_IMAGE;
    }

    /**
     * Check if attachment is a PDF.
     */
    public function isPdf(): bool
    {
        return $this->type === self::TYPE_PDF;
    }

    /**
     * Check if attachment is a DOC / DOCX file.
     */
    public function isDoc(): bool
    {
        return $this->type === self::TYPE_DOC;
    }

    /**
     * Resolve the target URL for download or viewing.
     */
    public function targetUrl(): ?string
    {
        if ($this->isLink()) {
            return $this->url;
        }

        if ($this->file_path) {
            return Storage::url($this->file_path);
        }

        return null;
    }

    /**
     * Bootstrap icon for the attachment type.
     */
    public function iconClass(): string
    {
        return match ($this->type) {
            self::TYPE_PDF => 'bi-file-earmark-pdf-fill text-danger',
            self::TYPE_DOC => 'bi-file-earmark-word-fill text-primary',
            self::TYPE_IMAGE => 'bi-file-earmark-image-fill text-info',
            self::TYPE_LINK => 'bi-link-45deg text-success',
            default => 'bi-file-earmark text-secondary',
        };
    }

    /**
     * Human-readable file size format.
     */
    public function formattedSize(): ?string
    {
        if (! $this->file_size) {
            return null;
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($this->file_size, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2).' '.$units[$pow];
    }
}
