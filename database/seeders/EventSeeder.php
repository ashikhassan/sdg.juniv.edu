<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first() ?? User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@juniv.edu',
            'password' => 'password',
        ]);

        $samples = [
            [
                'title' => 'International Symposium on Renewable Energy and Climate Resilience',
                'description' => 'A flagship university symposium bringing together global environmental researchers and local policymakers to discuss sustainable transitions in higher education institutions.',
                'event_types' => ['symposiums', 'conferences', 'research activities'],
                'evidence_url' => 'https://sdg.juniv.edu/symposium-2026',
            ],
            [
                'title' => 'Community Engagement Workshop on Clean Water & Sanitation',
                'description' => 'Hands-on grassroots workshop targeting local community stakeholders to deploy water monitoring sensors and promote hygiene best practices.',
                'event_types' => ['workshops', 'community engagement', 'training programs'],
                'evidence_url' => 'https://sdg.juniv.edu/clean-water-initiative',
            ],
            [
                'title' => 'Annual Sustainability Innovation Fair',
                'description' => 'Showcasing student-led green technology projects, zero-waste prototypes, and solar micro-grid designs on the university central campus.',
                'event_types' => ['fairs', 'seminars'],
                'evidence_url' => 'https://sdg.juniv.edu/innovation-fair',
            ],
        ];

        foreach ($samples as $sample) {
            Event::firstOrCreate(
                ['title' => $sample['title']],
                array_merge($sample, ['user_id' => $user->id])
            );
        }
    }
}
