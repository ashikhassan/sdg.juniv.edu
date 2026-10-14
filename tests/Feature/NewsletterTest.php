<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Newsletter;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->admin = User::where('email', 'admin@juniv.edu')->firstOrFail();
    }

    /**
     * Create a published activity dated within the given month.
     */
    protected function publishedIn(string $date, array $attributes = []): Activity
    {
        return Activity::factory()->create(array_merge([
            'status' => Activity::STATUS_PUBLISH,
            'reviewed_at' => Carbon::parse($date),
        ], $attributes));
    }

    public function test_admin_can_create_newsletter_with_ordered_featured_activities(): void
    {
        $first = $this->publishedIn('2025-04-10');
        $second = $this->publishedIn('2025-04-20');

        $response = $this->actingAs($this->admin)->post(route('newsletters.store'), [
            'title' => 'April 2025 Issue',
            'month' => '2025-04',
            'intro' => 'Welcome to the April issue.',
            'featured' => [$second->id, $first->id],
        ]);

        $response->assertRedirect(route('newsletters.index'));

        $newsletter = Newsletter::firstOrFail();
        $this->assertSame('2025-04-01', $newsletter->month->toDateString());
        $this->assertSame([$second->id, $first->id], $newsletter->featuredActivities->pluck('id')->all());
        $this->assertSame($this->admin->id, $newsletter->created_by);
        $this->assertDatabaseHas(AuditLog::class, ['action' => 'newsletter_created']);
    }

    public function test_featured_activities_are_limited_to_five(): void
    {
        $ids = collect(range(1, 6))->map(fn () => $this->publishedIn('2025-04-10')->id)->all();

        $this->actingAs($this->admin)
            ->post(route('newsletters.store'), ['title' => 'Too many', 'month' => '2025-04', 'featured' => $ids])
            ->assertSessionHasErrors('featured');

        $this->assertDatabaseCount('newsletters', 0);
    }

    public function test_unpublished_activities_cannot_be_featured(): void
    {
        $pending = Activity::factory()->pending()->create();

        $this->actingAs($this->admin)
            ->post(route('newsletters.store'), ['title' => 'Issue', 'month' => '2025-04', 'featured' => [$pending->id]])
            ->assertSessionHasErrors('featured.0');
    }

    public function test_month_must_be_unique(): void
    {
        Newsletter::factory()->create(['month' => '2025-04-01']);
        $activity = $this->publishedIn('2025-04-10');

        $this->actingAs($this->admin)
            ->post(route('newsletters.store'), ['title' => 'Duplicate', 'month' => '2025-04', 'featured' => [$activity->id]])
            ->assertSessionHasErrors('month');
    }

    public function test_other_activities_are_published_in_month_and_exclude_featured(): void
    {
        $featured = $this->publishedIn('2025-04-05');
        $other = $this->publishedIn('2025-04-25');
        $this->publishedIn('2025-05-02');
        Activity::factory()->pending()->create(['created_at' => '2025-04-15']);

        $newsletter = Newsletter::factory()->create(['month' => '2025-04-01']);
        $newsletter->syncFeatured([$featured->id]);

        $this->assertSame([$other->id], $newsletter->otherActivities()->pluck('id')->all());
    }

    public function test_admin_can_update_featured_selection(): void
    {
        $old = $this->publishedIn('2025-04-05');
        $new = $this->publishedIn('2025-04-06');
        $newsletter = Newsletter::factory()->create(['month' => '2025-04-01']);
        $newsletter->syncFeatured([$old->id]);

        $this->actingAs($this->admin)
            ->put(route('newsletters.update', $newsletter), [
                'title' => 'Updated title',
                'month' => '2025-04',
                'featured' => [$new->id],
            ])
            ->assertRedirect(route('newsletters.index'));

        $newsletter->refresh();
        $this->assertSame('Updated title', $newsletter->title);
        $this->assertSame([$new->id], $newsletter->featuredActivities->pluck('id')->all());
    }

    public function test_admin_can_download_newsletter_pdf(): void
    {
        $featured = $this->publishedIn('2025-04-05', ['title' => 'Featured Story']);
        $this->publishedIn('2025-04-20', ['title' => 'Linked Story']);
        $newsletter = Newsletter::factory()->create(['month' => '2025-04-01']);
        $newsletter->syncFeatured([$featured->id]);

        $response = $this->actingAs($this->admin)->get(route('newsletters.pdf', ['newsletter' => $newsletter, 'download' => 1]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertDownload('ju-sdg-newsletter-2025-04.pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_admin_pages_render(): void
    {
        $activity = $this->publishedIn('2025-04-05', ['title' => 'Candidate Activity']);
        $newsletter = Newsletter::factory()->create(['month' => '2025-04-01']);
        $newsletter->syncFeatured([$activity->id]);

        $this->actingAs($this->admin)->get(route('newsletters.index'))->assertOk()->assertSee('April 2025');
        $this->actingAs($this->admin)->get(route('newsletters.create', ['month' => '2025-04']))->assertOk()->assertSee('Candidate Activity');
        $this->actingAs($this->admin)->get(route('newsletters.edit', $newsletter))->assertOk()->assertSee('Candidate Activity');
    }

    public function test_non_admins_cannot_manage_newsletters(): void
    {
        $moderator = User::where('email', 'moderator@juniv.edu')->firstOrFail();
        $newsletter = Newsletter::factory()->create();

        $this->actingAs($moderator)->get(route('newsletters.index'))->assertForbidden();
        $this->actingAs($moderator)->get(route('newsletters.pdf', $newsletter))->assertForbidden();
        $this->actingAs($moderator)->post(route('newsletters.store'), [])->assertForbidden();
        $this->actingAs($moderator)->delete(route('newsletters.destroy', $newsletter))->assertForbidden();
    }
}
