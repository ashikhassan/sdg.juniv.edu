<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventAttachment>
 */
class EventAttachmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'type' => EventAttachment::TYPE_LINK,
            'title' => fake()->sentence(3),
            'url' => fake()->url(),
            'file_path' => null,
            'file_name' => null,
            'file_size' => null,
            'mime_type' => null,
        ];
    }

    /**
     * Define a PDF attachment state.
     */
    public function pdf(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => EventAttachment::TYPE_PDF,
            'url' => null,
            'file_path' => 'events/attachments/sample.pdf',
            'file_name' => 'sample_proceedings.pdf',
            'file_size' => 1024 * 512,
            'mime_type' => 'application/pdf',
        ]);
    }

    /**
     * Define a Doc attachment state.
     */
    public function doc(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => EventAttachment::TYPE_DOC,
            'url' => null,
            'file_path' => 'events/attachments/sample.docx',
            'file_name' => 'concept_note.docx',
            'file_size' => 1024 * 256,
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    /**
     * Define an Image attachment state.
     */
    public function image(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => EventAttachment::TYPE_IMAGE,
            'url' => null,
            'file_path' => 'events/attachments/photo.jpg',
            'file_name' => 'session_photo.jpg',
            'file_size' => 1024 * 300,
            'mime_type' => 'image/jpeg',
        ]);
    }
}
