<?php

namespace Database\Factories;

use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterSubscriber>
 */
class NewsletterSubscriberFactory extends Factory
{
    protected $model = NewsletterSubscriber::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->optional()->name(),
            'status' => NewsletterSubscriber::STATUS_SUBSCRIBED,
            'source' => 'website',
            'consented_at' => now()->subDays(3),
            'confirmation_sent_at' => now()->subDays(3),
            'confirmed_at' => now()->subDays(3),
        ];
    }

    /**
     * Subscriber who has not clicked the confirmation link yet.
     */
    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => NewsletterSubscriber::STATUS_PENDING,
            'confirmation_sent_at' => now(),
            'confirmed_at' => null,
        ]);
    }

    /**
     * Subscriber who opted out.
     */
    public function unsubscribed(): static
    {
        return $this->state(fn (): array => [
            'status' => NewsletterSubscriber::STATUS_UNSUBSCRIBED,
            'unsubscribed_at' => now(),
        ]);
    }
}
