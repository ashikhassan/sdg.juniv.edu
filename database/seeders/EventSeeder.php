<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventAttachment;
use App\Models\User;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'admin@juniv.edu')->first() ?? User::first() ?? User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@juniv.edu',
            'password' => 'password',
            'status' => User::STATUS_ACTIVE,
        ]);

        $samples = [
            [
                'title' => 'International Symposium on Renewable Energy and Climate Resilience',
                'description' => 'A flagship university symposium bringing together global environmental researchers and local policymakers to discuss sustainable transitions in higher education institutions.',
                'event_types' => ['symposiums', 'conferences', 'research activities'],
                'status' => Event::STATUS_PUBLISH,
                'evidence_url' => 'https://sdg.juniv.edu/symposium-2026',
                'attachments' => [
                    [
                        'type' => EventAttachment::TYPE_LINK,
                        'title' => 'Symposium Live Stream & Recording',
                        'url' => 'https://sdg.juniv.edu/symposium-2026',
                    ],
                    [
                        'type' => EventAttachment::TYPE_LINK,
                        'title' => 'United Nations SDG Partnership Notice',
                        'url' => 'https://sdgs.un.org/partnerships',
                    ],
                ],
            ],
            [
                'title' => 'Community Engagement Workshop on Clean Water & Sanitation',
                'description' => 'Hands-on grassroots workshop targeting local community stakeholders to deploy water monitoring sensors and promote hygiene best practices.',
                'event_types' => ['workshops', 'community engagement', 'training programs'],
                'status' => Event::STATUS_PUBLISH,
                'evidence_url' => 'https://sdg.juniv.edu/clean-water-initiative',
                'attachments' => [
                    [
                        'type' => EventAttachment::TYPE_LINK,
                        'title' => 'Water Quality Testing Dataset',
                        'url' => 'https://sdg.juniv.edu/clean-water-initiative',
                    ],
                ],
            ],
            [
                'title' => 'Annual Sustainability Innovation Fair',
                'description' => 'Showcasing student-led green technology projects, zero-waste prototypes, and solar micro-grid designs on the university central campus.',
                'event_types' => ['fairs', 'seminars'],
                'status' => Event::STATUS_UNDER_REVIEW,
                'evidence_url' => 'https://sdg.juniv.edu/innovation-fair',
                'attachments' => [
                    [
                        'type' => EventAttachment::TYPE_LINK,
                        'title' => 'Innovation Fair Program Schedule',
                        'url' => 'https://sdg.juniv.edu/innovation-fair',
                    ],
                ],
            ],
        ];

        foreach ($samples as $sample) {
            $attachmentsData = $sample['attachments'] ?? [];
            unset($sample['attachments']);

            $event = Event::firstOrCreate(
                ['title' => $sample['title']],
                array_merge($sample, ['user_id' => $user->id])
            );

            foreach ($attachmentsData as $att) {
                $event->attachments()->firstOrCreate(
                    ['title' => $att['title']],
                    $att
                );
            }
        }
    }
}
