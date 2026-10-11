<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Event;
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

    public function test_audit_logs_record_event_lifecycle(): void
    {
        $user = User::where('email', 'user@juniv.edu')->first();
        $moderator = User::where('email', 'moderator@juniv.edu')->first();

        // 1. Create event
        $this->actingAs($user)->post(route('events.store'), [
            'title' => 'Affordable Clean Energy Seminar',
            'description' => 'Discussions on solar energy implementation.',
            'event_types' => ['seminars'],
        ]);

        $event = Event::where('title', 'Affordable Clean Energy Seminar')->first();
        $this->assertNotNull($event);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'event_created',
            'user_id' => $user->id,
            'subject_id' => $event->id,
        ]);

        // 2. Moderate event
        $this->actingAs($moderator)->post(route('events.moderate', $event), [
            'status' => Event::STATUS_PUBLISH,
            'moderation_comment' => 'Published after verification.',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'event_moderated',
            'user_id' => $moderator->id,
            'subject_id' => $event->id,
        ]);

        // 3. Update event
        $this->actingAs($moderator)->put(route('events.update', $event), [
            'title' => 'Affordable Clean Energy Seminar 2026',
            'description' => 'Updated description content.',
            'event_types' => ['seminars', 'workshops'],
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'event_updated',
            'user_id' => $moderator->id,
            'subject_id' => $event->id,
        ]);

        // 4. Delete event
        $this->actingAs($moderator)->delete(route('events.destroy', $event));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'event_deleted',
            'user_id' => $moderator->id,
            'subject_id' => $event->id,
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
            action: 'event_created',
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
