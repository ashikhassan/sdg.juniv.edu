<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\ActivityAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityAttachment>
 */
class ActivityAttachmentFactory extends Factory
{
    protected $model = ActivityAttachment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'activity_id' => Activity::factory(),
            'type' => ActivityAttachment::TYPE_LINK,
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
            'type' => ActivityAttachment::TYPE_PDF,
            'url' => null,
            'file_path' => 'activities/attachments/sample.pdf',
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
            'type' => ActivityAttachment::TYPE_DOC,
            'url' => null,
            'file_path' => 'activities/attachments/sample.docx',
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
            'type' => ActivityAttachment::TYPE_IMAGE,
            'url' => null,
            'file_path' => 'activities/attachments/banner.jpg',
            'file_name' => 'banner.jpg',
            'file_size' => 1024 * 768,
            'mime_type' => 'image/jpeg',
        ]);
    }
}
