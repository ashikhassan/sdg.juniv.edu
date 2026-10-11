<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_audit_logs_record_user_authentication(): void
    {
        $user = User::where('email', 'user@juniv.edu')->first();

        // Login
        $this->post(route('login'), [
            'email' => 'user@juniv.edu',
            'password' => 'password',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login',
            'user_id' => $user->id,
        ]);

        // Logout
        $this->actingAs($user)->post(route('logout'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'logout',
            'user_id' => $user->id,
        ]);
    }

    public function test_audit_logs_record_activity_lifecycle(): void
    {
        $user = User::where('email', 'user@juniv.edu')->first();
        $moderator = User::where('email', 'moderator@juniv.edu')->first();

        // 1. Create activity
        $this->actingAs($user)->post(route('activities.store'), [
            'title' => 'Affordable Clean Energy Seminar',
            'description' => 'Discussions on solar energy implementation.',
            'activity_types' => ['seminars'],
        ]);

        $activity = Activity::where('title', 'Affordable Clean Energy Seminar')->first();
        $this->assertNotNull($activity);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'activity_created',
            'user_id' => $user->id,
            'subject_id' => $activity->id,
        ]);

        // 2. Moderate activity
        $this->actingAs($moderator)->post(route('activities.moderate', $activity), [
            'status' => Activity::STATUS_PUBLISH,
            'moderation_comment' => 'Published after verification.',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'activity_moderated',
            'user_id' => $moderator->id,
            'subject_id' => $activity->id,
        ]);

        // 3. Update activity
        $this->actingAs($moderator)->put(route('activities.update', $activity), [
            'title' => 'Affordable Clean Energy Seminar 2026',
            'description' => 'Updated description content.',
            'activity_types' => ['seminars', 'workshops'],
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'activity_updated',
            'user_id' => $moderator->id,
            'subject_id' => $activity->id,
        ]);

        // 4. Delete activity
        $this->actingAs($moderator)->delete(route('activities.destroy', $activity));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'activity_deleted',
            'user_id' => $moderator->id,
            'subject_id' => $activity->id,
        ]);
    }

    public function test_audit_logs_record_user_lifecycle(): void
    {
        $admin = User::where('email', 'admin@juniv.edu')->first();

        // 1. Create user
        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Dr. Audit Target',
            'email' => 'audittarget@juniv.edu',
            'password' => 'password123',
            'role' => 'user',
            'status' => User::STATUS_ACTIVE,
        ]);

        $createdUser = User::where('email', 'audittarget@juniv.edu')->first();
        $this->assertNotNull($createdUser);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_created',
            'user_id' => $admin->id,
            'subject_id' => (string) $createdUser->id,
        ]);

        // 2. Update status
        $this->actingAs($admin)->put(route('users.update', $createdUser), [
            'name' => $createdUser->name,
            'email' => $createdUser->email,
            'role' => 'user',
            'status' => User::STATUS_SUSPENDED,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_status_changed',
            'user_id' => $admin->id,
            'subject_id' => (string) $createdUser->id,
        ]);

        // 3. Delete user
        $this->actingAs($admin)->delete(route('users.destroy', $createdUser));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_deleted',
            'user_id' => $admin->id,
            'subject_id' => (string) $createdUser->id,
        ]);
    }

    public function test_admin_and_moderator_can_view_audit_trail_listing(): void
    {
        $admin = User::where('email', 'admin@juniv.edu')->first();
        $moderator = User::where('email', 'moderator@juniv.edu')->first();

        AuditLog::record(
            action: 'activity_created',
            description: 'Test logged activity record',
            user: $admin,
        );

        // Admin access
        $adminResponse = $this->actingAs($admin)->get(route('audit-logs.index'));
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('System Audit Trail');
        $adminResponse->assertSee('Test logged activity record');

        // Moderator access
        $modResponse = $this->actingAs($moderator)->get(route('audit-logs.index'));
        $modResponse->assertStatus(200);
    }

    public function test_regular_user_cannot_access_audit_trail(): void
    {
        $user = User::where('email', 'user@juniv.edu')->first();

        $response = $this->actingAs($user)->get(route('audit-logs.index'));
        $response->assertStatus(403);
    }
}
