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
}
