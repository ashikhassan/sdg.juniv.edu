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
        ];
    }
}
