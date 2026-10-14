<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ActivityCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_activities(): void
    {
        $response = $this->get(route('activities.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_view_activities_list(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->create([
            'title' => 'Climate Action Workshop 2026',
            'activity_types' => ['workshops', 'seminars'],
        ]);

        $response = $this->actingAs($user)->get(route('activities.index'));

        $response->assertStatus(200);
        $response->assertSee('Activities / Programs');
        $response->assertSee('Add Activity / Program');
        $response->assertSee('Climate Action Workshop 2026');
        $response->assertSee('Workshops');
        $response->assertSee('Seminars');
    }

    public function test_user_can_create_activity_with_multiple_types_and_url(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('activities.store'), [
            'title' => 'Annual Renewable Energy Conference',
            'description' => 'A gathering of national researchers and scientists.',
            'activity_types' => ['conferences', 'symposiums', 'research activities'],
            'evidence_url' => 'https://juniv.edu/conference-proceedings',
        ]);

        $response->assertRedirect(route('activities.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('activities', [
            'title' => 'Annual Renewable Energy Conference',
            'evidence_url' => 'https://juniv.edu/conference-proceedings',
        ]);

        $activity = Activity::where('title', 'Annual Renewable Energy Conference')->first();
        $this->assertNotNull($activity);
        $this->assertEquals(['conferences', 'symposiums', 'research activities'], $activity->activity_types);
        $this->assertIsString($activity->id);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{10}$/', $activity->id);
    }

    public function test_activity_id_is_random_short_uuid(): void
    {
        $activity = Activity::factory()->create();

        $this->assertIsString($activity->id);
        $this->assertEquals(10, strlen($activity->id));
        $this->assertMatchesRegularExpression('/^[a-z0-9]{10}$/', $activity->id);
    }

    public function test_user_can_create_activity_with_pdf_evidence_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('activity_report.pdf', 1024, 'application/pdf');

        $response = $this->actingAs($user)->post(route('activities.store'), [
            'title' => 'Community Training on Water Quality',
            'description' => 'Field training for local villagers and students.',
            'activity_types' => ['training programs', 'community engagement'],
            'evidence_file' => $file,
        ]);

        $response->assertRedirect(route('activities.index'));

        $activity = Activity::where('title', 'Community Training on Water Quality')->first();
        $this->assertNotNull($activity);
        $this->assertNotNull($activity->evidence_file);
        $this->assertEquals('pdf', $activity->evidence_file_type);
        $this->assertEquals('activity_report.pdf', $activity->evidence_original_name);
        Storage::disk('public')->assertExists($activity->evidence_file);
    }

    public function test_activity_requires_title_description_and_at_least_one_activity_type(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('activities.store'), [
            'title' => '',
            'description' => '',
            'activity_types' => [],
        ]);

        $response->assertSessionHasErrors(['title', 'description', 'activity_types']);
    }

    public function test_user_can_view_single_activity(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->create([
            'title' => 'Innovation Fair 2026',
            'activity_types' => ['fairs'],
        ]);

        $response = $this->actingAs($user)->get(route('activities.show', $activity));

        $response->assertStatus(200);
        $response->assertSee('Activity / Program Details');
        $response->assertSee('Innovation Fair 2026');
        $response->assertSee('Fairs');
    }

    public function test_user_can_update_activity(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->create([
            'user_id' => $user->id,
            'title' => 'Old Title',
            'activity_types' => ['seminars'],
        ]);

        $response = $this->actingAs($user)->put(route('activities.update', $activity), [
            'title' => 'Updated Activity Title',
            'description' => 'Updated description content.',
            'activity_types' => ['workshops', 'fairs'],
            'evidence_url' => 'https://juniv.edu/updated',
        ]);

        $response->assertRedirect(route('activities.index'));

        $activity->refresh();
        $this->assertEquals('Updated Activity Title', $activity->title);
        $this->assertEquals(['workshops', 'fairs'], $activity->activity_types);
        $this->assertEquals('https://juniv.edu/updated', $activity->evidence_url);
    }

    public function test_user_can_delete_activity(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $activity = Activity::factory()->create([
            'user_id' => $user->id,
            'evidence_file' => 'activities/test.pdf',
        ]);
        Storage::disk('public')->put('activities/test.pdf', 'dummy content');

        $response = $this->actingAs($user)->delete(route('activities.destroy', $activity));

        $response->assertRedirect(route('activities.index'));
        $this->assertDatabaseMissing('activities', ['id' => $activity->id]);
        Storage::disk('public')->assertMissing('activities/test.pdf');
    }

    public function test_user_can_create_activity_with_multiple_attachment_types(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $pdf = UploadedFile::fake()->create('report.pdf', 500, 'application/pdf');
        $img = UploadedFile::fake()->image('banner.jpg', 600, 400);
        $doc = UploadedFile::fake()->create('summary.docx', 250, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $response = $this->actingAs($user)->post(route('activities.store'), [
            'title' => 'Multi-Attachment SDG Workshop',
            'description' => 'Activity with PDF, image, document, and link attachments.',
            'activity_types' => ['workshops', 'research activities'],
            'attachment_files' => [$pdf, $img, $doc],
            'attachment_urls' => ['https://juniv.edu/reports/sdg-2026', 'https://sdg.un.org'],
        ]);

        $response->assertRedirect(route('activities.index'));

        $activity = Activity::where('title', 'Multi-Attachment SDG Workshop')->first();
        $this->assertNotNull($activity);
        $this->assertCount(5, $activity->attachments);

        $this->assertDatabaseHas('activity_attachments', [
            'activity_id' => $activity->id,
            'type' => 'pdf',
            'file_name' => 'report.pdf',
        ]);
        $this->assertDatabaseHas('activity_attachments', [
            'activity_id' => $activity->id,
            'type' => 'image',
            'file_name' => 'banner.jpg',
        ]);
        $this->assertDatabaseHas('activity_attachments', [
            'activity_id' => $activity->id,
            'type' => 'doc',
            'file_name' => 'summary.docx',
        ]);
        $this->assertDatabaseHas('activity_attachments', [
            'activity_id' => $activity->id,
            'type' => 'link',
            'url' => 'https://juniv.edu/reports/sdg-2026',
        ]);
        $this->assertDatabaseHas('activity_attachments', [
            'activity_id' => $activity->id,
            'type' => 'link',
            'url' => 'https://sdg.un.org',
        ]);

        foreach ($activity->attachments as $attachment) {
            if ($attachment->file_path) {
                Storage::disk('public')->assertExists($attachment->file_path);
            }
        }
    }

    public function test_user_can_delete_specific_attachments_on_update(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $activity = Activity::factory()->create(['user_id' => $user->id]);
        $filePath = 'activities/attachments/delete_me.pdf';
        Storage::disk('public')->put($filePath, 'file content');

        $attachment1 = $activity->attachments()->create([
            'type' => 'pdf',
            'title' => 'Old Attachment',
            'file_path' => $filePath,
            'file_name' => 'delete_me.pdf',
        ]);
        $attachment2 = $activity->attachments()->create([
            'type' => 'link',
            'title' => 'Keep Link',
            'url' => 'https://juniv.edu/keep',
        ]);

        $response = $this->actingAs($user)->put(route('activities.update', $activity), [
            'title' => $activity->title,
            'description' => $activity->description,
            'activity_types' => $activity->activity_types,
            'delete_attachment_ids' => [$attachment1->id],
        ]);

        $response->assertRedirect(route('activities.index'));

        $this->assertDatabaseMissing('activity_attachments', ['id' => $attachment1->id]);
        $this->assertDatabaseHas('activity_attachments', ['id' => $attachment2->id]);
        Storage::disk('public')->assertMissing($filePath);
    }

    public function test_user_can_search_activities(): void
    {
        $user = User::factory()->create();

        $matchActivity = Activity::factory()->create([
            'title' => 'Special Bio-Diversity Symposium 2026',
            'description' => 'Comprehensive look at local flora and fauna.',
        ]);

        $nonMatchActivity = Activity::factory()->create([
            'title' => 'Annual Robotics Championship',
            'description' => 'Autonomous robots competition.',
        ]);

        $response = $this->actingAs($user)->get(route('activities.index', ['search' => 'Bio-Diversity']));

        $response->assertStatus(200);
        $response->assertSee('Special Bio-Diversity Symposium 2026');
        $response->assertDontSee('Annual Robotics Championship');
    }

    public function test_user_can_create_activity_with_intro_and_tags(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('activities.store'), [
            'title' => 'Biodiversity Conservation Forum',
            'intro' => 'A cross-department forum highlighting campus botanical assets.',
            'description' => '<p>Detailed discussion on ecosystem protection and wetlands management.</p>',
            'activity_types' => ['conferences', 'research activities'],
            'tags' => ['Biodiversity', 'Campus life', 'Research'],
            'sdg_goals' => [14, 15],
        ]);

        $response->assertRedirect(route('activities.index'));

        $this->assertDatabaseHas('activities', [
            'title' => 'Biodiversity Conservation Forum',
            'intro' => 'A cross-department forum highlighting campus botanical assets.',
        ]);

        $activity = Activity::where('title', 'Biodiversity Conservation Forum')->first();
        $this->assertNotNull($activity);
        $this->assertEquals(['Biodiversity', 'Campus life', 'Research'], $activity->tags->pluck('name')->all());
        $this->assertDatabaseHas('tags', ['name' => 'Biodiversity']);
        $this->assertDatabaseHas('tags', ['name' => 'Campus life']);
        $this->assertDatabaseHas('tags', ['name' => 'Research']);
        $this->assertDatabaseCount('activity_tag', 3);

        // Verify show page renders intro and tags
        $showResponse = $this->actingAs($user)->get(route('activities.show', $activity));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('A cross-department forum highlighting campus botanical assets.');
        $showResponse->assertSee('Biodiversity');
        $showResponse->assertSee('Campus life');
        $showResponse->assertSee('Research');
    }

    public function test_user_can_create_activity_with_dynamic_repeater_attachments(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('custom_report.pdf', 500, 'application/pdf');

        $response = $this->actingAs($user)->post(route('activities.store'), [
            'title' => 'Community Clean Water Initiative',
            'intro' => 'Clean water outreach in surrounding communities.',
            'description' => '<p>Water sampling and community outreach results.</p>',
            'activity_types' => ['community engagement'],
            'tags' => ['Community', 'Education'],
            'attachments' => [
                [
                    'type' => 'pdf',
                    'title' => 'Official Water Quality Assessment',
                    'file' => $file,
                ],
                [
                    'type' => 'link',
                    'title' => 'Public Online Dashboard',
                    'url' => 'https://juniv.edu/clean-water-dashboard',
                ],
            ],
        ]);

        $response->assertRedirect(route('activities.index'));

        $activity = Activity::where('title', 'Community Clean Water Initiative')->first();
        $this->assertNotNull($activity);
        $this->assertCount(2, $activity->attachments);

        $this->assertDatabaseHas('activity_attachments', [
            'activity_id' => $activity->id,
            'type' => 'pdf',
            'title' => 'Official Water Quality Assessment',
            'file_name' => 'custom_report.pdf',
        ]);

        $this->assertDatabaseHas('activity_attachments', [
            'activity_id' => $activity->id,
            'type' => 'link',
            'title' => 'Public Online Dashboard',
            'url' => 'https://juniv.edu/clean-water-dashboard',
        ]);
    }

    public function test_description_html_is_sanitized_on_save(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('activities.store'), [
            'title' => 'Sanitized Activity',
            'description' => '<p onclick="steal()">Safe <strong>text</strong></p><script>alert(1)</script><a href="javascript:alert(1)">x</a><img src=x onerror=alert(1)>',
            'activity_types' => ['seminars'],
        ])->assertRedirect(route('activities.index'));

        $description = Activity::where('title', 'Sanitized Activity')->value('description');

        $this->assertSame('<p>Safe <strong>text</strong></p><a>x</a>', $description);
    }

    public function test_user_cannot_view_another_users_unpublished_activity(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $pending = Activity::factory()->pending()->create(['user_id' => $owner->id]);

        $this->actingAs($otherUser)->get(route('activities.show', $pending))->assertForbidden();
        $this->actingAs($owner)->get(route('activities.show', $pending))->assertOk();
    }

    public function test_invalid_status_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('activities.store'), [
            'title' => 'Bad Status',
            'description' => 'Description',
            'activity_types' => ['seminars'],
            'status' => 'hacked',
        ])->assertSessionHasErrors('status');
    }

    public function test_mine_filter_lists_only_own_activities(): void
    {
        $user = User::factory()->create();
        Activity::factory()->create(['user_id' => $user->id, 'title' => 'My Own Seminar']);
        Activity::factory()->create(['title' => 'Someone Else Seminar']);

        $this->actingAs($user)->get(route('activities.index', ['mine' => 1]))
            ->assertOk()
            ->assertSee('My Own Seminar')
            ->assertDontSee('Someone Else Seminar');
    }

    public function test_create_page_renders_shared_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('activities.create'))
            ->assertOk()
            ->assertSee('Add Activity / Program')
            ->assertSee('Sustainable Development Goals')
            ->assertSee('Submit for review')
            ->assertDontSee('name="status"', false);
    }

    public function test_edit_page_shows_existing_values_attachments_and_feedback(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->needConnection()->create([
            'user_id' => $user->id,
            'title' => 'Wetland Survey 2026',
            'activity_types' => ['research activities'],
            'sdg_goals' => [14, 15],
        ]);
        $activity->attachments()->create(['type' => 'link', 'title' => 'Survey dataset', 'url' => 'https://example.com/data']);
        $activity->syncTags(['Biodiversity', 'Wetlands']);

        $this->actingAs($user)->get(route('activities.edit', $activity))
            ->assertOk()
            ->assertSee('value="Wetland Survey 2026"', false)
            ->assertSee('Survey dataset')
            ->assertSee('Please provide official verification link')
            ->assertSee('Save &amp; resubmit', false)
            ->assertSee('#Wetlands')
            ->assertSee('id="sdg_input_14"', false);
    }
}
