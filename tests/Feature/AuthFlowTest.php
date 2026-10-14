<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_auth_pages_render_with_portal_branding(): void
    {
        foreach (['login', 'register', 'password.request'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('SDG Portal')
                ->assertDontSee('AdminLTE');
        }
    }

    public function test_registration_normalises_mixed_case_email(): void
    {
        $this->post(route('register'), [
            'name' => '  Alice Green ',
            'email' => ' Alice@JUNIV.edu ',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', ['email' => 'alice@juniv.edu', 'name' => 'Alice Green', 'status' => User::STATUS_PENDING]);
    }

    public function test_login_accepts_email_with_different_case(): void
    {
        User::factory()->create(['email' => 'faculty@juniv.edu', 'password' => 'password123']);

        $this->post(route('login'), ['email' => 'Faculty@JUNIV.edu', 'password' => 'password123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_registration_is_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('register'), ['name' => 'Bot', 'email' => "bot{$attempt}@example.com", 'password' => 'x', 'password_confirmation' => 'y']);
        }

        $this->post(route('register'), ['name' => 'Bot', 'email' => 'bot6@example.com'])->assertStatus(429);
    }

    public function test_forgot_password_sends_link_without_revealing_unknown_emails(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@juniv.edu']);

        $known = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'reset@juniv.edu']);
        $unknown = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'nobody@juniv.edu']);

        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
        $unknown->assertSessionHasNoErrors();
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@juniv.edu']);

        $this->post(route('password.email'), ['email' => 'reset@juniv.edu']);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))
                ->assertOk()
                ->assertSee('Choose a new password');

            $this->post(route('password.store'), [
                'token' => $notification->token,
                'email' => 'RESET@juniv.edu',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])->assertRedirect(route('login'))->assertSessionHas('status');

            return true;
        });

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'password_reset', 'user_id' => $user->id]);
    }

    public function test_password_reset_rejects_invalid_token(): void
    {
        $user = User::factory()->create(['email' => 'reset@juniv.edu']);

        $this->post(route('password.store'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertSessionHasErrors('email');
    }
}
