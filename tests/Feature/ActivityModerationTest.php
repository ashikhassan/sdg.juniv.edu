<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_regular_user_created_activity_defaults_to_pending(): void
    {
        $user = User::role('user')->first();

        $response = $this->actingAs($user)->post(route('activities.store'), [
            'title' => 'Green Campus Workshop',
            'description' => 'Discussion on renewable energy options for campus buildings.',
            'activity_types' => ['workshops', 'seminars'],
        ]);

        $response->assertRedirect(route('activities.index'));
        $response->assertSessionHas('success');

        $activity = Activity::where('title', 'Green Campus Workshop')->first();
        $this->assertNotNull($activity);
        $this->assertEquals(Activity::STATUS_PENDING, $activity->status);
    }

    public function test_moderator_can_approve_and_publish_activity(): void
    {
        $moderator = User::role('moderator')->first();
        $activity = Activity::factory()->pending()->create();

        $response = $this->actingAs($moderator)->post(route('activities.moderate', $activity), [
            'status' => Activity::STATUS_PUBLISH,
            'moderation_comment' => 'Approved for official university sustainability showcase.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $activity->refresh();
        $this->assertEquals(Activity::STATUS_PUBLISH, $activity->status);
        $this->assertEquals($moderator->id, $activity->reviewed_by);
        $this->assertNotNull($activity->reviewed_at);
        $this->assertEquals('Approved for official university sustainability showcase.', $activity->moderation_comment);
    }

    public function test_moderator_can_step_back_with_comment(): void
    {
        $moderator = User::role('moderator')->first();
        $activity = Activity::factory()->pending()->create();

        $response = $this->actingAs($moderator)->post(route('activities.moderate', $activity), [
            'status' => Activity::STATUS_NEED_CONNECTION,
            'moderation_comment' => 'Please provide a clearer description and attach official activity flyer as evidence.',
        ]);

        $response->assertRedirect();

        $activity->refresh();
        $this->assertEquals(Activity::STATUS_NEED_CONNECTION, $activity->status);
        $this->assertEquals('Please provide a clearer description and attach official activity flyer as evidence.', $activity->moderation_comment);
    }

    public function test_regular_user_cannot_moderate_activity(): void
    {
        $user = User::role('user')->first();
        $activity = Activity::factory()->pending()->create();

        $response = $this->actingAs($user)->post(route('activities.moderate', $activity), [
            'status' => Activity::STATUS_PUBLISH,
        ]);

        $response->assertStatus(403);
    }

    public function test_user_can_edit_activity_needing_correction_and_it_resubmits(): void
    {
        $user = User::role('user')->first();
        $activity = Activity::factory()->needConnection()->create([
            'user_id' => $user->id,
            'title' => 'Original Draft Activity',
        ]);

        $response = $this->actingAs($user)->put(route('activities.update', $activity), [
            'title' => 'Revised Title with Full Documentation',
            'description' => 'Updated comprehensive details.',
            'activity_types' => ['seminars'],
            'evidence_url' => 'https://juniv.edu/corrected-evidence',
        ]);

        $response->assertRedirect(route('activities.index'));

        $activity->refresh();
        $this->assertEquals('Revised Title with Full Documentation', $activity->title);
        $this->assertEquals(Activity::STATUS_PENDING, $activity->status);
    }

    public function test_moderation_note_history_is_preserved_across_multiple_reviews(): void
    {
        $user = User::role('user')->first();
        $moderator = User::role('moderator')->first();

        // 1. User creates activity
        $this->actingAs($user)->post(route('activities.store'), [
            'title' => 'Sustainable Water Initiative',
            'description' => 'Water sanitation and rainwater harvesting.',
            'activity_types' => ['research activities'],
        ]);

        $activity = Activity::where('title', 'Sustainable Water Initiative')->first();
        $this->assertNotNull($activity);
        $this->assertCount(1, $activity->moderationHistories);
        $this->assertEquals('submitted', $activity->moderationHistories->first()->action);

        // 2. Moderator steps back with Note 1
        $this->actingAs($moderator)->post(route('activities.moderate', $activity), [
            'status' => Activity::STATUS_NEED_CONNECTION,
            'moderation_comment' => 'Please provide activity photos or certificate evidence.',
        ]);

        $activity->refresh();
        $this->assertCount(2, $activity->moderationHistories);
        $latest = $activity->moderationHistories->first();
        $this->assertEquals(Activity::STATUS_NEED_CONNECTION, $latest->status);
        $this->assertEquals('Please provide activity photos or certificate evidence.', $latest->comment);
        $this->assertEquals($moderator->id, $latest->user_id);

        // 3. User updates/resubmits
        $this->actingAs($user)->put(route('activities.update', $activity), [
            'title' => $activity->title,
            'description' => $activity->description,
            'activity_types' => $activity->activity_types,
            'evidence_url' => 'https://juniv.edu/water-photos',
        ]);

        $activity->refresh();
        $this->assertCount(3, $activity->moderationHistories);

        // 4. Moderator approves and publishes with Note 2
        $this->actingAs($moderator)->post(route('activities.moderate', $activity), [
            'status' => Activity::STATUS_PUBLISH,
            'moderation_comment' => 'Evidence verified. Approved and published.',
        ]);

        $activity->refresh();
        $this->assertCount(4, $activity->moderationHistories);

        $comments = $activity->moderationHistories->pluck('comment')->filter()->all();
        $this->assertContains('Please provide activity photos or certificate evidence.', $comments);
        $this->assertContains('Evidence verified. Approved and published.', $comments);
    }
}
