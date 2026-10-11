<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivitySdgAndAiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_user_can_create_activity_with_multiple_sdg_goals(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $user->assignRole('user');

        $response = $this->actingAs($user)->post(route('activities.store'), [
            'title' => 'Clean Water and Renewable Solar Workshop 2026',
            'description' => 'A comprehensive workshop demonstrating renewable solar and clean drinking water purification in local communities.',
            'activity_types' => ['workshops', 'community engagement'],
            'sdg_goals' => [6, 7, 13],
        ]);

        $response->assertRedirect(route('activities.index'));

        $this->assertDatabaseHas('activities', [
            'title' => 'Clean Water and Renewable Solar Workshop 2026',
        ]);

        $activity = Activity::where('title', 'Clean Water and Renewable Solar Workshop 2026')->first();
        $this->assertNotNull($activity);
        $this->assertEquals([6, 7, 13], $activity->sdg_goals);

        // Check helper sdgGoalsDetails()
        $details = $activity->sdgGoalsDetails();
        $this->assertCount(3, $details);
        $this->assertEquals('Clean Water and Sanitation', $details[0]['name']);
        $this->assertEquals('https://ju.ion.bd/goals/clean-water-and-sanitation', $details[0]['url']);
    }

    public function test_activities_can_be_filtered_by_sdg_goal(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $user->assignRole('user');

        $activityA = Activity::factory()->create([
            'user_id' => $user->id,
            'title' => 'Climate Action Summit',
            'sdg_goals' => [13],
        ]);

        $activityB = Activity::factory()->create([
            'user_id' => $user->id,
            'title' => 'No Poverty Initiative',
            'sdg_goals' => [1],
        ]);

        $response = $this->actingAs($user)->get(route('activities.index', ['sdg' => 13]));

        $response->assertOk();
        $response->assertSee('Climate Action Summit');
        $response->assertDontSee('No Poverty Initiative');
    }

    public function test_ai_suggest_sdgs_endpoint_returns_suggestions(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $user->assignRole('user');

        $response = $this->actingAs($user)->postJson(route('activities.suggest-sdgs'), [
            'title' => 'Renewable solar energy and clean water seminar',
            'description' => 'Promoting solar panels, clean energy transition and water sanitation.',
        ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'provider',
            'sdg_ids',
            'suggestions',
        ]);

        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertIsArray($data['sdg_ids']);
        $this->assertTrue(in_array(6, $data['sdg_ids']) || in_array(7, $data['sdg_ids']));
    }

    public function test_admin_can_update_ai_settings_and_test_connection(): void
    {
        $admin = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $admin->assignRole('admin');

        $response = $this->actingAs($admin)->get(route('settings.index'));
        $response->assertOk();
        $response->assertSee('AI Model');
        $response->assertSee('Credential Settings');

        $updateResponse = $this->actingAs($admin)->post(route('settings.update'), [
            'ai_provider' => 'gemini',
            'gemini_api_key' => 'test-key-12345',
            'gemini_model' => 'gemini-1.5-flash',
        ]);

        $updateResponse->assertRedirect(route('settings.index'));
        $updateResponse->assertSessionHas('success');

        $this->assertEquals('gemini', Setting::get('ai_provider'));
        $this->assertEquals('test-key-12345', Setting::get('gemini_api_key'));

        // Test connection endpoint
        $testResponse = $this->actingAs($admin)->postJson(route('settings.test-ai'), [
            'provider' => 'gemini',
        ]);

        $testResponse->assertOk();
        $testResponse->assertJsonStructure(['success', 'message']);
    }

    public function test_non_admin_cannot_access_ai_settings(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $user->assignRole('user');

        $response = $this->actingAs($user)->get(route('settings.index'));
        $response->assertForbidden();

        $updateResponse = $this->actingAs($user)->post(route('settings.update'), [
            'ai_provider' => 'openai',
        ]);
        $updateResponse->assertForbidden();
    }
}
