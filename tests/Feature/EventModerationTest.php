<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_regular_user_created_event_defaults_to_pending(): void
    {
        $user = User::role('user')->first();

        $response = $this->actingAs($user)->post(route('events.store'), [
            'title' => 'Green Campus Workshop',
            'description' => 'Discussion on renewable energy options for campus buildings.',
            'event_types' => ['workshops', 'seminars'],
        ]);

        $response->assertRedirect(route('events.index'));
        $response->assertSessionHas('success');

        $event = Event::where('title', 'Green Campus Workshop')->first();
        $this->assertNotNull($event);
        $this->assertEquals(Event::STATUS_PENDING, $event->status);
    }

    public function test_moderator_can_approve_and_publish_event(): void
    {
        $moderator = User::role('moderator')->first();
        $event = Event::factory()->pending()->create();

        $response = $this->actingAs($moderator)->post(route('events.moderate', $event), [
            'status' => Event::STATUS_PUBLISH,
            'moderation_comment' => 'Approved for official university sustainability showcase.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $event->refresh();
        $this->assertEquals(Event::STATUS_PUBLISH, $event->status);
        $this->assertEquals($moderator->id, $event->reviewed_by);
        $this->assertNotNull($event->reviewed_at);
        $this->assertEquals('Approved for official university sustainability showcase.', $event->moderation_comment);
    }

    public function test_moderator_can_step_back_with_comment(): void
    {
        $moderator = User::role('moderator')->first();
        $event = Event::factory()->pending()->create();

        $response = $this->actingAs($moderator)->post(route('events.moderate', $event), [
            'status' => Event::STATUS_NEED_CONNECTION,
            'moderation_comment' => 'Please provide a clearer description and attach official event flyer as evidence.',
        ]);

        $response->assertRedirect();

        $event->refresh();
        $this->assertEquals(Event::STATUS_NEED_CONNECTION, $event->status);
        $this->assertEquals('Please provide a clearer description and attach official event flyer as evidence.', $event->moderation_comment);
    }

    public function test_regular_user_cannot_moderate_event(): void
    {
        $user = User::role('user')->first();
        $event = Event::factory()->pending()->create();

        $response = $this->actingAs($user)->post(route('events.moderate', $event), [
            'status' => Event::STATUS_PUBLISH,
        ]);

        $response->assertStatus(403);
    }

    public function test_user_can_edit_event_needing_correction_and_it_resubmits(): void
    {
        $user = User::role('user')->first();
        $event = Event::factory()->needConnection()->create([
            'user_id' => $user->id,
            'title' => 'Original Draft Event',
        ]);

        $response = $this->actingAs($user)->put(route('events.update', $event), [
            'title' => 'Revised Title with Full Documentation',
            'description' => 'Updated comprehensive details.',
            'event_types' => ['seminars'],
            'evidence_url' => 'https://juniv.edu/corrected-evidence',
        ]);

        $response->assertRedirect(route('events.index'));

        $event->refresh();
        $this->assertEquals('Revised Title with Full Documentation', $event->title);
        $this->assertEquals(Event::STATUS_PENDING, $event->status);
    }

    public function test_moderation_note_history_is_preserved_across_multiple_reviews(): void
    {
        $user = User::role('user')->first();
        $moderator = User::role('moderator')->first();

        // 1. User creates event
        $this->actingAs($user)->post(route('events.store'), [
            'title' => 'Sustainable Water Initiative',
            'description' => 'Water sanitation and rainwater harvesting.',
            'event_types' => ['research activities'],
        ]);

        $event = Event::where('title', 'Sustainable Water Initiative')->first();
        $this->assertNotNull($event);
        $this->assertCount(1, $event->moderationHistories);
        $this->assertEquals('submitted', $event->moderationHistories->first()->action);

        // 2. Moderator steps back with Note 1
        $this->actingAs($moderator)->post(route('events.moderate', $event), [
            'status' => Event::STATUS_NEED_CONNECTION,
            'moderation_comment' => 'Please provide event photos or certificate evidence.',
        ]);

        $event->refresh();
        $this->assertCount(2, $event->moderationHistories);
        $latest = $event->moderationHistories->first();
        $this->assertEquals(Event::STATUS_NEED_CONNECTION, $latest->status);
        $this->assertEquals('Please provide event photos or certificate evidence.', $latest->comment);
        $this->assertEquals($moderator->id, $latest->user_id);

        // 3. User updates/resubmits
        $this->actingAs($user)->put(route('events.update', $event), [
            'title' => $event->title,
            'description' => $event->description,
            'event_types' => $event->event_types,
            'evidence_url' => 'https://juniv.edu/water-photos',
        ]);

        $event->refresh();
        $this->assertCount(3, $event->moderationHistories);

        // 4. Moderator approves and publishes with Note 2
        $this->actingAs($moderator)->post(route('events.moderate', $event), [
            'status' => Event::STATUS_PUBLISH,
            'moderation_comment' => 'Evidence verified. Approved and published.',
        ]);

        $event->refresh();
        $this->assertCount(4, $event->moderationHistories);

        $comments = $event->moderationHistories->pluck('comment')->filter()->all();
        $this->assertContains('Please provide event photos or certificate evidence.', $comments);
        $this->assertContains('Evidence verified. Approved and published.', $comments);
    }
}
