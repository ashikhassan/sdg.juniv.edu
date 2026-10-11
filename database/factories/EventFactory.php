<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $allTypes = array_keys(Event::EVENT_TYPES);
        $selectedTypes = fake()->randomElements($allTypes, fake()->numberBetween(1, 3));

        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(5),
            'description' => fake()->paragraphs(2, true),
            'event_types' => $selectedTypes,
            'evidence_url' => fake()->optional()->url(),
            'evidence_file' => null,
            'evidence_original_name' => null,
            'evidence_file_type' => null,
            'status' => Event::STATUS_PUBLISH,
            'moderation_comment' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    /**
     * Indicate that the event is pending moderation.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Event::STATUS_PENDING,
        ]);
    }

    /**
     * Indicate that the event requires revision / connection.
     */
    public function needConnection(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Event::STATUS_NEED_CONNECTION,
            'moderation_comment' => 'Please provide official verification link or pdf document.',
        ]);
    }
}
