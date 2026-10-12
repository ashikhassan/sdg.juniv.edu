<?php

namespace App\Models;

use Database\Factories\ActivityAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'activity_id',
    'type',
    'title',
    'url',
    'file_path',
    'file_name',
    'file_size',
    'mime_type',
])]
class ActivityAttachment extends Model
{
    /** @use HasFactory<ActivityAttachmentFactory> */
    use HasFactory;

    protected $table = 'activity_attachments';

    public const TYPE_PDF = 'pdf';

    public const TYPE_DOC = 'doc';

    public const TYPE_LINK = 'link';

    public const TYPE_IMAGE = 'image';

    public const TYPE_REPORT = 'report';

    public const TYPE_OTHER = 'other';

    public const TYPES = [
        self::TYPE_PDF => 'PDF Document',
        self::TYPE_DOC => 'Word / Document',
        self::TYPE_IMAGE => 'Image File',
        self::TYPE_LINK => 'Web Link',
        self::TYPE_REPORT => 'Report / Publication',
        self::TYPE_OTHER => 'Other Evidence',
    ];

    /**
     * Parent activity relationship.
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class, 'activity_id');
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
            self::TYPE_IMAGE => 'bi-file-earmark-image-fill text-success',
            self::TYPE_LINK => 'bi-link-45deg text-info',
            default => 'bi-file-earmark text-secondary',
        };
    }

    /**
     * Formatted file size string.
     */
    public function formattedSize(): ?string
    {
        if (! $this->file_size) {
            return null;
        }

        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        for ($i = 0; $bytes >= 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 1).' '.$units[$i];
    }
}
