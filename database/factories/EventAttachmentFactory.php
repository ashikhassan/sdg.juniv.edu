<?php

namespace Database\Factories;

use App\Models\EventAttachment;

/**
 * @deprecated Use Database\Factories\ActivityAttachmentFactory instead.
 *
 * @extends ActivityAttachmentFactory
 */
class EventAttachmentFactory extends ActivityAttachmentFactory
{
    protected $model = EventAttachment::class;
}
