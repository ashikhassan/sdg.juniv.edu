<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\ActivityAttachment;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class ActivitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Tag::ensurePredefined();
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
                'activity_types' => ['symposiums', 'conferences', 'research activities'],
                'status' => Activity::STATUS_PUBLISH,
                'evidence_url' => 'https://sdg.juniv.edu/symposium-2026',
                'attachments' => [
                    [
                        'type' => ActivityAttachment::TYPE_LINK,
                        'title' => 'Symposium Live Stream & Recording',
                        'url' => 'https://sdg.juniv.edu/symposium-2026',
                    ],
                    [
                        'type' => ActivityAttachment::TYPE_LINK,
                        'title' => 'United Nations SDG Partnership Notice',
                        'url' => 'https://sdgs.un.org/partnerships',
                    ],
                ],
            ],
            [
                'title' => 'Community Engagement Workshop on Clean Water & Sanitation',
                'description' => 'Hands-on grassroots workshop targeting local community stakeholders to deploy water monitoring sensors and promote hygiene best practices.',
                'activity_types' => ['workshops', 'community engagement', 'training programs'],
                'status' => Activity::STATUS_PUBLISH,
                'evidence_url' => 'https://sdg.juniv.edu/clean-water-initiative',
                'attachments' => [
                    [
                        'type' => ActivityAttachment::TYPE_LINK,
                        'title' => 'Water Quality Testing Dataset',
                        'url' => 'https://sdg.juniv.edu/clean-water-initiative',
                    ],
                ],
            ],
            [
                'title' => 'Annual Sustainability Innovation Fair',
                'description' => 'Showcasing student-led green technology projects, zero-waste prototypes, and solar micro-grid designs on the university central campus.',
                'activity_types' => ['fairs', 'seminars'],
                'status' => Activity::STATUS_UNDER_REVIEW,
                'evidence_url' => 'https://sdg.juniv.edu/innovation-fair',
                'attachments' => [
                    [
                        'type' => ActivityAttachment::TYPE_LINK,
                        'title' => 'Innovation Fair Program Schedule',
                        'url' => 'https://sdg.juniv.edu/innovation-fair',
                    ],
                ],
            ],
        ];

        foreach ($samples as $sample) {
            $attachmentsData = $sample['attachments'] ?? [];
            unset($sample['attachments']);

            $activity = Activity::firstOrCreate(
                ['title' => $sample['title']],
                array_merge($sample, [
                    'id' => Activity::generateShortUuid(),
                    'user_id' => $user->id,
                ])
            );

            foreach ($attachmentsData as $att) {
                $activity->attachments()->firstOrCreate(
                    ['title' => $att['title']],
                    $att
                );
            }

            $activity->syncTags(['Biodiversity', 'Research', 'Campus life']);
        }
    }
}
