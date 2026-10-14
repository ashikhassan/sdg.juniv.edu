<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_dashboard_with_real_metrics_and_sdgs(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $user->assignRole('user');

        // Create some activities with SDGs
        Activity::factory()->create([
            'user_id' => $user->id,
            'status' => Activity::STATUS_PUBLISH,
            'sdg_goals' => [1, 4, 13],
        ]);

        Activity::factory()->create([
            'user_id' => $user->id,
            'status' => Activity::STATUS_PENDING,
            'sdg_goals' => [4, 7],
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewIs('admin.dashboard');
        $response->assertViewHas('totalActivities', 2);
        $response->assertViewHas('publishedActivities', 1);
        $response->assertViewHas('pendingActivities', 1);
        $response->assertViewHas('sdgBreakdown');
        $response->assertViewHas('chartLabels');
        $response->assertViewHas('chartData');
        $response->assertSee('SDG Sustainability Dashboard');
        $response->assertSee('Quality Education');
        $response->assertSee('No Poverty');
    }

    public function test_regular_user_dashboard_hides_admin_widgets_and_others_drafts(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $user->assignRole('user');
        Activity::factory()->pending()->create(['title' => 'Someone Else Draft']);
        Activity::factory()->create(['title' => 'Public Story', 'status' => Activity::STATUS_PUBLISH]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('totalActivities', 1);
        $response->assertViewHas('userStats', null);
        $response->assertViewHas('recentActivities', fn ($logs) => $logs->isEmpty());
        $response->assertDontSee('Someone Else Draft');
        $response->assertDontSee('Recent Audit Events');
        $response->assertSee('My Submissions');
    }

    public function test_admin_dashboard_shows_user_stats_and_review_queue(): void
    {
        $admin = User::where('email', 'admin@juniv.edu')->firstOrFail();
        Activity::factory()->pending()->create(['title' => 'Waiting For Review']);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('userStats', fn ($stats) => $stats['total'] >= 1);
        $response->assertSee('Review Queue');
        $response->assertSee('Waiting For Review');
    }
}
