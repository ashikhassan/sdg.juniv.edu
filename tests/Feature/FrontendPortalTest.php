<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_is_accessible_and_renders_sdg_matrix_and_initiatives(): void
    {
        Tag::ensurePredefined();

        $activity = Activity::factory()->create([
            'title' => 'Campus Wetland Protection Initiative',
            'status' => Activity::STATUS_PUBLISH,
            'sdg_goals' => [14, 15],
            'activity_types' => ['research activities'],
        ]);
        $activity->syncTags(['Biodiversity', 'Campus life']);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('Commitment to a');
        $response->assertSee('Sustainable Future');
        $response->assertSee('JU Sustainability Matrix');
        $response->assertSee('The 17 Sustainable Development Goals');
        $response->assertSee('No Poverty');
        $response->assertSee('Quality Education');
        $response->assertSee('Peace, Justice and Strong Institutions');
        $response->assertSee('Campus Wetland & Migratory Birds Sanctuary Protection', false);
        $response->assertSee('Submit Your SDG-Aligned Research or Community Project');
    }

    public function test_goal_subpage_renders_targets_and_compliance(): void
    {
        $activity = Activity::factory()->create([
            'title' => 'Rural High School Digital Literacy Program',
            'status' => Activity::STATUS_PUBLISH,
            'sdg_goals' => [4],
            'activity_types' => ['community engagement', 'training programs'],
        ]);

        $response = $this->get(route('goals.show', 4));

        $response->assertStatus(200);
        $response->assertSee('SDG 4');
        $response->assertSee('Quality Education');
        $response->assertSee('Ensure inclusive and equitable quality education');
        $response->assertSee('Institutional Targets & Compliance Grid', false);
        $response->assertSee('Target 4.1');
        $response->assertSee('Target 4.7');
        $response->assertSee('Rural High School Digital Literacy Program');
    }

    public function test_goal_subpage_alias_sdg_route_works(): void
    {
        $response = $this->get(route('sdg.show', 13));

        $response->assertStatus(200);
        $response->assertSee('SDG 13');
        $response->assertSee('Climate Action');
    }

    public function test_goal_subpage_returns_404_for_invalid_sdg_id(): void
    {
        $response = $this->get(route('goals.show', 99));

        $response->assertStatus(404);
    }

    public function test_activities_explorer_page_filters_by_sdg(): void
    {
        $match = Activity::factory()->create([
            'title' => 'Clean Water Rural Outreach',
            'status' => Activity::STATUS_PUBLISH,
            'sdg_goals' => [6],
        ]);

        $other = Activity::factory()->create([
            'title' => 'Robotics Championship',
            'status' => Activity::STATUS_PUBLISH,
            'sdg_goals' => [9],
        ]);

        $response = $this->get(route('frontend.activities', ['sdg' => 6]));

        $response->assertStatus(200);
        $response->assertSee('Clean Water Rural Outreach');
        $response->assertDontSee('Robotics Championship');
    }

    public function test_activities_explorer_page_filters_by_tag(): void
    {
        $match = Activity::factory()->create([
            'title' => 'Biodiversity Field Sampling',
            'status' => Activity::STATUS_PUBLISH,
        ]);
        $match->syncTags(['Biodiversity']);

        $other = Activity::factory()->create([
            'title' => 'Accounting Financial Literacy Clinic',
            'status' => Activity::STATUS_PUBLISH,
        ]);
        $other->syncTags(['Education']);

        $response = $this->get(route('frontend.activities', ['tag' => 'Biodiversity']));

        $response->assertStatus(200);
        $response->assertSee('Biodiversity Field Sampling');
        $response->assertDontSee('Accounting Financial Literacy Clinic');
    }

    public function test_activities_explorer_page_filters_by_activity_type(): void
    {
        $match = Activity::factory()->create([
            'title' => 'Annual International Climate Symposium',
            'status' => Activity::STATUS_PUBLISH,
            'activity_types' => ['symposiums'],
        ]);

        $other = Activity::factory()->create([
            'title' => 'Community Blood Donation Drive',
            'status' => Activity::STATUS_PUBLISH,
            'activity_types' => ['community engagement'],
        ]);

        $response = $this->get(route('frontend.activities', ['type' => 'symposiums']));

        $response->assertStatus(200);
        $response->assertSee('Annual International Climate Symposium');
        $response->assertDontSee('Community Blood Donation Drive');
    }

    public function test_single_activity_public_show_page(): void
    {
        $activity = Activity::factory()->create([
            'title' => 'Public Health Nutrition Camp 2026',
            'intro' => 'A community-centered nutritional diagnostics event.',
            'description' => '<p>Over 500 children screened for vitamin deficiencies.</p>',
            'status' => Activity::STATUS_PUBLISH,
            'sdg_goals' => [2, 3],
        ]);
        $activity->syncTags(['Community', 'Research']);

        $response = $this->get(route('frontend.activities.show', $activity));

        $response->assertStatus(200);
        $response->assertSee('Public Health Nutrition Camp 2026');
        $response->assertSee('A community-centered nutritional diagnostics event.');
        $response->assertSee('Over 500 children screened for vitamin deficiencies.');
        $response->assertSee('SDG 2');
        $response->assertSee('SDG 3');
        $response->assertSee('Community');
        $response->assertSee('Research');
    }

    public function test_single_activity_returns_404_if_not_published(): void
    {
        $pendingActivity = Activity::factory()->create([
            'title' => 'Secret Draft Activity',
            'status' => Activity::STATUS_PENDING,
        ]);

        $response = $this->get(route('frontend.activities.show', $pendingActivity));

        $response->assertStatus(404);
    }
}
