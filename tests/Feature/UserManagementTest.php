<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_user_can_register_with_pending_status(): void
    {
        $response = $this->post(route('register'), [
            'name' => 'Alice Green',
            'email' => 'alice@juniv.edu',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $user = User::where('email', 'alice@juniv.edu')->first();
        $this->assertNotNull($user);
        $this->assertEquals(User::STATUS_PENDING, $user->status);
        $this->assertTrue($user->hasRole('user'));
    }

    public function test_pending_user_cannot_login(): void
    {
        $user = User::factory()->pending()->create([
            'email' => 'pendinguser@juniv.edu',
            'password' => 'password123',
        ]);

        $response = $this->post(route('login'), [
            'email' => 'pendinguser@juniv.edu',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_active_user_can_login(): void
    {
        $user = User::factory()->create([
            'email' => 'activeuser@juniv.edu',
            'password' => 'password123',
            'status' => User::STATUS_ACTIVE,
        ]);

        $response = $this->post(route('login'), [
            'email' => 'activeuser@juniv.edu',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));
    }

    public function test_admin_can_view_users_list(): void
    {
        $admin = User::role('admin')->first();

        $response = $this->actingAs($admin)->get(route('users.index'));

        $response->assertStatus(200);
        $response->assertSee('User Management');
    }

    public function test_regular_user_cannot_access_users_management(): void
    {
        $user = User::role('user')->first();

        $response = $this->actingAs($user)->get(route('users.index'));

        $response->assertStatus(403);
    }

    public function test_admin_can_create_user_with_role_and_status(): void
    {
        $admin = User::role('admin')->first();

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Dr. Rahman',
            'email' => 'rahman@juniv.edu',
            'password' => 'password123',
            'role' => 'moderator',
            'status' => User::STATUS_ACTIVE,
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success');

        $created = User::where('email', 'rahman@juniv.edu')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->hasRole('moderator'));
        $this->assertEquals(User::STATUS_ACTIVE, $created->status);
    }

    public function test_admin_can_update_user(): void
    {
        $admin = User::role('admin')->first();
        $user = User::factory()->pending()->create();

        $response = $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => 'Updated Name',
            'email' => $user->email,
            'role' => 'moderator',
            'status' => User::STATUS_ACTIVE,
        ]);

        $response->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertEquals('Updated Name', $user->name);
        $this->assertEquals(User::STATUS_ACTIVE, $user->status);
        $this->assertTrue($user->hasRole('moderator'));
    }

    public function test_admin_can_delete_user(): void
    {
        $admin = User::role('admin')->first();
        $targetUser = User::factory()->create();

        $response = $this->actingAs($admin)->delete(route('users.destroy', $targetUser));

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $admin = User::role('admin')->first();

        $response = $this->actingAs($admin)->delete(route('users.destroy', $admin));

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
