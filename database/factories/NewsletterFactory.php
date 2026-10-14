<?php

namespace Database\Factories;

use App\Models\Newsletter;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Newsletter>
 */
class NewsletterFactory extends Factory
{
    protected $model = Newsletter::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $month = Carbon::instance(fake()->unique()->dateTimeBetween('-3 years'))->startOfMonth();

        return [
            'title' => 'SDG Newsletter — '.$month->format('F Y'),
            'month' => $month,
            'intro' => fake()->paragraph(),
            'created_by' => null,
        ];
    }
}
