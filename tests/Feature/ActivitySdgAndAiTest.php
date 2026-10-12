<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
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

    public function test_ai_generate_endpoint_validates_required_input(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $user->assignRole('user');

        $response = $this->actingAs($user)->postJson(route('activities.ai-generate'), []);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_ai_generate_endpoint_generates_activity_from_raw_text(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $user->assignRole('user');

        $rawText = 'Jahangirnagar University Department of Environmental Sciences organized an International Conference on Climate Resilience, Renewable Energy, and Sustainable Water Systems 2026. Experts from across the globe gathered to discuss solar adoption and clean drinking water purification techniques for local rural communities.';

        $response = $this->actingAs($user)->postJson(route('activities.ai-generate'), [
            'raw_text' => $rawText,
            'hint_title' => 'International Climate and Water Conference 2026',
        ]);

        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'title',
            'description',
            'sdg_ids',
            'activity_types',
            'provider',
        ]);

        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertNotEmpty($data['title']);
        $this->assertNotEmpty($data['description']);
        $this->assertIsArray($data['sdg_ids']);
        $this->assertIsArray($data['activity_types']);
        $this->assertTrue(in_array('conferences', $data['activity_types']));
    }

    public function test_ai_generate_endpoint_generates_from_uploaded_document(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $user->assignRole('user');

        $content = 'National Workshop on Community Health, Disease Prevention, and Quality Medical Education held at Jahangirnagar University Medical Center.';
        $file = UploadedFile::fake()->createWithContent('health_seminar_notes.txt', $content);

        $response = $this->actingAs($user)->post(route('activities.ai-generate'), [
            'file' => $file,
        ], ['Accept' => 'application/json']);

        $response->assertOk();
        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertNotEmpty($data['title']);
        $this->assertNotEmpty($data['description']);
        $this->assertTrue(in_array(3, $data['sdg_ids']) || in_array(4, $data['sdg_ids']));
    }

    public function test_ai_generate_endpoint_generates_from_web_link(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $user->assignRole('user');

        Http::fake([
            'https://juniv.edu/news/tree-plantation-drive-2026' => Http::response(
                '<!DOCTYPE html><html><head><title>Jahangirnagar University Mega Tree Plantation Drive 2026</title><meta name="description" content="Campus-wide green campaign planting 10,000 indigenous trees for climate action and terrestrial biodiversity."></head><body><h1>Green Campus Initiative</h1><p>Students and faculty joined to plant native saplings across the campus wetlands and forests to protect biodiversity and promote ecosystem restoration.</p></body></html>',
                200
            ),
        ]);

        $response = $this->actingAs($user)->postJson(route('activities.ai-generate'), [
            'url' => 'https://juniv.edu/news/tree-plantation-drive-2026',
        ]);

        $response->assertOk();
        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertEquals('https://juniv.edu/news/tree-plantation-drive-2026', $data['evidence_url']);
        $this->assertNotEmpty($data['title']);
        $this->assertNotEmpty($data['description']);
        $this->assertTrue(in_array(13, $data['sdg_ids']) || in_array(15, $data['sdg_ids']));
    }
}
