<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_events(): void
    {
        $response = $this->get(route('events.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_view_events_list(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->create([
            'title' => 'Climate Action Workshop 2026',
            'event_types' => ['workshops', 'seminars'],
        ]);

        $response = $this->actingAs($user)->get(route('events.index'));

        $response->assertStatus(200);
        $response->assertSee('Activities');
        $response->assertSee('Add Activity');
        $response->assertSee('Climate Action Workshop 2026');
        $response->assertSee('Workshops');
        $response->assertSee('Seminars');
    }

    public function test_user_can_create_event_with_multiple_types_and_url(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('events.store'), [
            'title' => 'Annual Renewable Energy Conference',
            'description' => 'A gathering of national researchers and scientists.',
            'event_types' => ['conferences', 'symposiums', 'research activities'],
            'evidence_url' => 'https://juniv.edu/conference-proceedings',
        ]);

        $response->assertRedirect(route('events.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('events', [
            'title' => 'Annual Renewable Energy Conference',
            'evidence_url' => 'https://juniv.edu/conference-proceedings',
        ]);

        $event = Event::where('title', 'Annual Renewable Energy Conference')->first();
        $this->assertNotNull($event);
        $this->assertEquals(['conferences', 'symposiums', 'research activities'], $event->event_types);
        $this->assertIsString($event->id);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{10}$/', $event->id);
    }

    public function test_event_id_is_random_short_uuid(): void
    {
        $event = Event::factory()->create();

        $this->assertIsString($event->id);
        $this->assertEquals(10, strlen($event->id));
        $this->assertMatchesRegularExpression('/^[a-z0-9]{10}$/', $event->id);
    }

    public function test_user_can_create_event_with_pdf_evidence_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $file = UploadedFile::fake()->create('event_report.pdf', 1024, 'application/pdf');

        $response = $this->actingAs($user)->post(route('events.store'), [
            'title' => 'Community Training on Water Quality',
            'description' => 'Field training for local villagers and students.',
            'event_types' => ['training programs', 'community engagement'],
            'evidence_file' => $file,
        ]);

        $response->assertRedirect(route('events.index'));

        $event = Event::where('title', 'Community Training on Water Quality')->first();
        $this->assertNotNull($event);
        $this->assertNotNull($event->evidence_file);
        $this->assertEquals('pdf', $event->evidence_file_type);
        $this->assertEquals('event_report.pdf', $event->evidence_original_name);
        Storage::disk('public')->assertExists($event->evidence_file);
    }

    public function test_event_requires_title_description_and_at_least_one_event_type(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('events.store'), [
            'title' => '',
            'description' => '',
            'event_types' => [],
        ]);

        $response->assertSessionHasErrors(['title', 'description', 'event_types']);
    }

    public function test_user_can_view_single_event(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->create([
            'title' => 'Innovation Fair 2026',
            'event_types' => ['fairs'],
        ]);

        $response = $this->actingAs($user)->get(route('events.show', $event));

        $response->assertStatus(200);
        $response->assertSee('Activity Details');
        $response->assertSee('Innovation Fair 2026');
        $response->assertSee('Fairs');
    }

    public function test_user_can_update_event(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->create([
            'user_id' => $user->id,
            'title' => 'Old Title',
            'event_types' => ['seminars'],
        ]);

        $response = $this->actingAs($user)->put(route('events.update', $event), [
            'title' => 'Updated Event Title',
            'description' => 'Updated description content.',
            'event_types' => ['workshops', 'fairs'],
            'evidence_url' => 'https://juniv.edu/updated',
        ]);

        $response->assertRedirect(route('events.index'));

        $event->refresh();
        $this->assertEquals('Updated Event Title', $event->title);
        $this->assertEquals(['workshops', 'fairs'], $event->event_types);
        $this->assertEquals('https://juniv.edu/updated', $event->evidence_url);
    }

    public function test_user_can_delete_event(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $event = Event::factory()->create([
            'user_id' => $user->id,
            'evidence_file' => 'events/test.pdf',
        ]);
        Storage::disk('public')->put('events/test.pdf', 'dummy content');

        $response = $this->actingAs($user)->delete(route('events.destroy', $event));

        $response->assertRedirect(route('events.index'));
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        Storage::disk('public')->assertMissing('events/test.pdf');
    }

    public function test_user_can_create_event_with_multiple_attachment_types(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $pdf = UploadedFile::fake()->create('report.pdf', 500, 'application/pdf');
        $img = UploadedFile::fake()->image('banner.jpg', 600, 400);
        $doc = UploadedFile::fake()->create('summary.docx', 250, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $response = $this->actingAs($user)->post(route('events.store'), [
            'title' => 'Multi-Attachment SDG Workshop',
            'description' => 'Event with PDF, image, document, and link attachments.',
            'event_types' => ['workshops', 'research activities'],
            'attachment_files' => [$pdf, $img, $doc],
            'attachment_urls' => ['https://juniv.edu/reports/sdg-2026', 'https://sdg.un.org'],
        ]);

        $response->assertRedirect(route('events.index'));

        $event = Event::where('title', 'Multi-Attachment SDG Workshop')->first();
        $this->assertNotNull($event);
        $this->assertCount(5, $event->attachments);

        $this->assertDatabaseHas('event_attachments', [
            'event_id' => $event->id,
            'type' => 'pdf',
            'file_name' => 'report.pdf',
        ]);
        $this->assertDatabaseHas('event_attachments', [
            'event_id' => $event->id,
            'type' => 'image',
            'file_name' => 'banner.jpg',
        ]);
        $this->assertDatabaseHas('event_attachments', [
            'event_id' => $event->id,
            'type' => 'doc',
            'file_name' => 'summary.docx',
        ]);
        $this->assertDatabaseHas('event_attachments', [
            'event_id' => $event->id,
            'type' => 'link',
            'url' => 'https://juniv.edu/reports/sdg-2026',
        ]);
        $this->assertDatabaseHas('event_attachments', [
            'event_id' => $event->id,
            'type' => 'link',
            'url' => 'https://sdg.un.org',
        ]);

        foreach ($event->attachments as $attachment) {
            if ($attachment->file_path) {
                Storage::disk('public')->assertExists($attachment->file_path);
            }
        }
    }

    public function test_user_can_delete_specific_attachments_on_update(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $event = Event::factory()->create(['user_id' => $user->id]);
        $filePath = 'events/attachments/delete_me.pdf';
        Storage::disk('public')->put($filePath, 'file content');

        $attachment1 = $event->attachments()->create([
            'type' => 'pdf',
            'title' => 'Old Attachment',
            'file_path' => $filePath,
            'file_name' => 'delete_me.pdf',
        ]);
        $attachment2 = $event->attachments()->create([
            'type' => 'link',
            'title' => 'Keep Link',
            'url' => 'https://juniv.edu/keep',
        ]);

        $response = $this->actingAs($user)->put(route('events.update', $event), [
            'title' => $event->title,
            'description' => $event->description,
            'event_types' => $event->event_types,
            'delete_attachment_ids' => [$attachment1->id],
        ]);

        $response->assertRedirect(route('events.index'));

        $this->assertDatabaseMissing('event_attachments', ['id' => $attachment1->id]);
        $this->assertDatabaseHas('event_attachments', ['id' => $attachment2->id]);
        Storage::disk('public')->assertMissing($filePath);
    }

    public function test_user_can_search_activities(): void
    {
        $user = User::factory()->create();

        $matchEvent = Event::factory()->create([
            'title' => 'Special Bio-Diversity Symposium 2026',
            'description' => 'Comprehensive look at local flora and fauna.',
        ]);

        $nonMatchEvent = Event::factory()->create([
            'title' => 'Annual Robotics Championship',
            'description' => 'Autonomous robots competition.',
        ]);

        $response = $this->actingAs($user)->get(route('events.index', ['search' => 'Bio-Diversity']));

        $response->assertStatus(200);
        $response->assertSee('Special Bio-Diversity Symposium 2026');
        $response->assertDontSee('Annual Robotics Championship');
    }
}
