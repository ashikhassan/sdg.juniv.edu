<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminSettingsAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        $this->admin = User::where('email', 'admin@juniv.edu')->firstOrFail();
    }

    public function test_api_keys_are_encrypted_at_rest_and_never_rendered(): void
    {
        $this->actingAs($this->admin)->post(route('settings.update'), [
            'ai_provider' => 'openai',
            'openai_api_key' => 'sk-proj-supersecret-9f3a',
        ])->assertRedirect(route('settings.index'));

        $stored = DB::table('settings')->where('key', 'openai_api_key')->value('value');
        $this->assertNotSame('sk-proj-supersecret-9f3a', $stored);
        $this->assertSame('sk-proj-supersecret-9f3a', Setting::get('openai_api_key'));

        $this->actingAs($this->admin)->get(route('settings.index'))
            ->assertOk()
            ->assertDontSee('sk-proj-supersecret-9f3a')
            ->assertSee('•••• 9f3a');
    }

    public function test_blank_secret_keeps_saved_key_and_remove_clears_it(): void
    {
        Setting::set('gemini_api_key', 'AIza-original-key');

        $this->actingAs($this->admin)->post(route('settings.update'), [
            'ai_provider' => 'gemini',
            'gemini_api_key' => '',
        ]);
        $this->assertSame('AIza-original-key', Setting::get('gemini_api_key'));

        $this->actingAs($this->admin)->post(route('settings.update'), [
            'ai_provider' => 'gemini',
            'clear_secrets' => ['gemini_api_key'],
        ]);
        $this->assertNull(Setting::get('gemini_api_key'));
    }

    public function test_turnstile_cannot_be_enabled_without_keys(): void
    {
        config(['services.turnstile.key' => null, 'services.turnstile.secret' => null]);

        $this->actingAs($this->admin)->post(route('settings.update'), [
            'ai_provider' => 'gemini',
            'turnstile_enabled' => '1',
        ])->assertSessionHasErrors('turnstile_enabled');

        $this->assertNotSame('1', Setting::get('turnstile_enabled'));
    }

    public function test_settings_audit_records_changed_keys_without_values(): void
    {
        $this->actingAs($this->admin)->post(route('settings.update'), [
            'ai_provider' => 'claude',
            'claude_api_key' => 'sk-ant-hidden',
        ]);

        $log = AuditLog::where('action', 'settings_updated')->latest('id')->firstOrFail();
        $this->assertContains('claude_api_key', $log->properties['changed_keys']);
        $this->assertStringNotContainsString('sk-ant-hidden', json_encode($log->properties));
    }

    public function test_admin_cannot_change_own_role_or_status(): void
    {
        $this->actingAs($this->admin)->put(route('users.update', $this->admin), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'user',
            'status' => User::STATUS_SUSPENDED,
        ])->assertSessionHasErrors(['role', 'status']);

        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    public function test_last_active_admin_cannot_be_demoted_or_deleted(): void
    {
        $secondAdmin = User::factory()->create(['status' => User::STATUS_ACTIVE]);
        $secondAdmin->assignRole('admin');
        $this->admin->update(['status' => User::STATUS_SUSPENDED]);

        $this->actingAs($this->admin)->put(route('users.update', $secondAdmin), [
            'name' => $secondAdmin->name,
            'email' => $secondAdmin->email,
            'role' => 'moderator',
            'status' => User::STATUS_ACTIVE,
        ])->assertSessionHasErrors('role');

        $this->actingAs($this->admin)->delete(route('users.destroy', $secondAdmin))
            ->assertSessionHas('error');
        $this->assertModelExists($secondAdmin);
    }

    public function test_admin_can_approve_pending_user(): void
    {
        $pending = User::factory()->pending()->create();

        $this->actingAs($this->admin)
            ->from(route('users.index'))
            ->patch(route('users.approve', $pending))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertSame(User::STATUS_ACTIVE, $pending->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user_status_changed', 'subject_id' => (string) $pending->id]);
    }

    public function test_user_edit_page_shows_account_overview(): void
    {
        $member = User::where('email', 'user@juniv.edu')->firstOrFail();

        $this->actingAs($this->admin)->get(route('users.edit', $member))
            ->assertOk()
            ->assertSee('Account overview')
            ->assertSee($member->email);
    }

    public function test_audit_trail_filters_by_category_and_date(): void
    {
        AuditLog::record(action: 'settings_updated', description: 'System change today', user: $this->admin);
        $old = AuditLog::record(action: 'activity_created', description: 'Old activity event', user: $this->admin);
        $old->forceFill(['created_at' => now()->subDays(10)])->save();

        $this->actingAs($this->admin)->get(route('audit-logs.index', ['category' => 'system']))
            ->assertOk()
            ->assertSee('System change today')
            ->assertDontSee('Old activity event');

        $this->actingAs($this->admin)->get(route('audit-logs.index', ['from' => now()->subDays(2)->toDateString()]))
            ->assertSee('System change today')
            ->assertDontSee('Old activity event');
    }

    public function test_audit_export_streams_csv_and_escapes_formulas(): void
    {
        AuditLog::record(action: 'activity_created', description: '=HYPERLINK("http://evil")', user: $this->admin);

        $response = $this->actingAs($this->admin)->get(route('audit-logs.export'));

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Description', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertDatabaseHas('audit_logs', ['action' => 'audit_exported']);
    }

    public function test_regular_user_cannot_export_audit_trail(): void
    {
        $member = User::where('email', 'user@juniv.edu')->firstOrFail();

        $this->actingAs($member)->get(route('audit-logs.export'))->assertForbidden();
    }
}
