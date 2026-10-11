<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    protected $model = Activity::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $allTypes = array_keys(Activity::ACTIVITY_TYPES);
        $selectedTypes = fake()->randomElements($allTypes, fake()->numberBetween(1, 3));

        return [
            'id' => Activity::generateShortUuid(),
            'user_id' => User::factory(),
            'title' => fake()->sentence(5),
            'description' => fake()->paragraphs(2, true),
            'activity_types' => $selectedTypes,
            'evidence_url' => fake()->optional()->url(),
            'evidence_file' => null,
            'evidence_original_name' => null,
            'evidence_file_type' => null,
            'status' => Activity::STATUS_PUBLISH,
            'moderation_comment' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    /**
     * Indicate that the activity is pending moderation.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Activity::STATUS_PENDING,
        ]);
    }

    /**
     * Indicate that the activity requires revision / connection.
     */
    public function needConnection(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Activity::STATUS_NEED_CONNECTION,
            'moderation_comment' => 'Please provide official verification link or pdf document.',
        ]);
    }
}
