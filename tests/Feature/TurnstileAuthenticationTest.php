<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TurnstileAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_login_and_register_pages_render_without_turnstile_when_disabled(): void
    {
        Setting::set('turnstile_enabled', '0');

        $loginResponse = $this->get('/login');
        $loginResponse->assertOk();
        $loginResponse->assertDontSee('challenges.cloudflare.com/turnstile');

        $registerResponse = $this->get('/register');
        $registerResponse->assertOk();
        $registerResponse->assertDontSee('challenges.cloudflare.com/turnstile');
    }

    public function test_login_and_register_pages_render_turnstile_widget_when_enabled(): void
    {
        Setting::set('turnstile_enabled', '1');
        Setting::set('turnstile_site_key', '0x4AAAAAAtestSiteKey123');
        Setting::set('turnstile_secret_key', '0x4AAAAAAtestSecretKey123');

        $loginResponse = $this->get('/login');
        $loginResponse->assertOk();
        $loginResponse->assertSee('challenges.cloudflare.com/turnstile');
        $loginResponse->assertSee('0x4AAAAAAtestSiteKey123');

        $registerResponse = $this->get('/register');
        $registerResponse->assertOk();
        $registerResponse->assertSee('challenges.cloudflare.com/turnstile');
        $registerResponse->assertSee('0x4AAAAAAtestSiteKey123');
    }

    public function test_login_succeeds_with_valid_turnstile_token_when_enabled(): void
    {
        Setting::set('turnstile_enabled', '1');
        Setting::set('turnstile_site_key', '0x4AAAAAAtestSiteKey123');
        Setting::set('turnstile_secret_key', '0x4AAAAAAtestSecretKey123');

        $user = User::factory()->create([
            'status' => User::STATUS_ACTIVE,
            'password' => bcrypt('password'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'cf-turnstile-response' => 'mock-turnstile-pass',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_login_fails_when_turnstile_token_is_invalid(): void
    {
        Setting::set('turnstile_enabled', '1');
        Setting::set('turnstile_site_key', '0x4AAAAAAtestSiteKey123');
        Setting::set('turnstile_secret_key', '0x4AAAAAAtestSecretKey123');

        $user = User::factory()->create([
            'status' => User::STATUS_ACTIVE,
            'password' => bcrypt('password'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'cf-turnstile-response' => 'mock-turnstile-fail',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('cf-turnstile-response');
    }

    public function test_registration_succeeds_with_valid_turnstile_token(): void
    {
        Setting::set('turnstile_enabled', '1');
        Setting::set('turnstile_site_key', '0x4AAAAAAtestSiteKey123');
        Setting::set('turnstile_secret_key', '0x4AAAAAAtestSecretKey123');

        $response = $this->post('/register', [
            'name' => 'Dr. Rahman',
            'email' => 'rahman@juniv.edu',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'cf-turnstile-response' => 'mock-turnstile-pass',
        ]);

        $response->assertRedirect('/login');
        $this->assertDatabaseHas('users', [
            'email' => 'rahman@juniv.edu',
            'status' => User::STATUS_PENDING,
        ]);
    }

    public function test_registration_fails_when_turnstile_token_is_missing_or_invalid(): void
    {
        Setting::set('turnstile_enabled', '1');
        Setting::set('turnstile_site_key', '0x4AAAAAAtestSiteKey123');
        Setting::set('turnstile_secret_key', '0x4AAAAAAtestSecretKey123');

        $response = $this->from('/register')->post('/register', [
            'name' => 'Dr. Rahman',
            'email' => 'rahman@juniv.edu',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'cf-turnstile-response' => 'mock-turnstile-fail',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('cf-turnstile-response');
    }

    public function test_admin_can_update_turnstile_settings(): void
    {
        $admin = User::where('email', 'admin@juniv.edu')->first();

        $response = $this->actingAs($admin)->post(route('settings.update'), [
            'ai_provider' => 'gemini',
            'turnstile_enabled' => '1',
            'turnstile_site_key' => '0x4AAAAAANewSiteKey',
            'turnstile_secret_key' => '0x4AAAAAANewSecretKey',
        ]);

        $response->assertRedirect(route('settings.index'));

        $this->assertEquals('1', Setting::get('turnstile_enabled'));
        $this->assertEquals('0x4AAAAAANewSiteKey', Setting::get('turnstile_site_key'));
        $this->assertEquals('0x4AAAAAANewSecretKey', Setting::get('turnstile_secret_key'));
    }
}
