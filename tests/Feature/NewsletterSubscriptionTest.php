<?php

namespace Tests\Feature;

use App\Mail\SubscriptionConfirmation;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
        Mail::fake();
    }

    public function test_signup_form_and_policy_are_public(): void
    {
        $this->get(route('home'))->assertOk()->assertSee("Get the month's SDG highlights by email", false);
        $this->get(route('subscribe.policy'))->assertOk()->assertSee('Newsletter privacy policy');
    }

    public function test_subscribing_creates_pending_subscriber_and_sends_confirmation(): void
    {
        $this->from(route('home'))->post(route('subscribe.store'), [
            'email' => ' Reader@Example.COM ',
            'name' => 'Reader',
            'consent' => '1',
        ])->assertRedirect(route('home').'#newsletter')->assertSessionHas('newsletter_status');

        $subscriber = NewsletterSubscriber::firstOrFail();
        $this->assertSame('reader@example.com', $subscriber->email);
        $this->assertSame(NewsletterSubscriber::STATUS_PENDING, $subscriber->status);
        $this->assertNotNull($subscriber->consented_at);
        Mail::assertSent(SubscriptionConfirmation::class, fn ($mail) => $mail->hasTo('reader@example.com'));
    }

    public function test_consent_is_required_and_honeypot_blocks_bots(): void
    {
        $this->post(route('subscribe.store'), ['email' => 'a@example.com'])->assertSessionHasErrorsIn('newsletter', 'consent');
        $this->post(route('subscribe.store'), ['email' => 'b@example.com', 'consent' => '1', 'website' => 'spam'])->assertSessionHasErrorsIn('newsletter', 'website');

        $this->assertDatabaseCount('newsletter_subscribers', 0);
        Mail::assertNothingSent();
    }

    public function test_response_does_not_reveal_existing_subscribers(): void
    {
        NewsletterSubscriber::factory()->create(['email' => 'known@example.com']);

        $knownMessage = $this->post(route('subscribe.store'), ['email' => 'known@example.com', 'consent' => '1'])->getSession()->get('newsletter_status');
        $unknownMessage = $this->post(route('subscribe.store'), ['email' => 'new@example.com', 'consent' => '1'])->getSession()->get('newsletter_status');

        $this->assertSame(
            str_replace('known@example.com', 'X', $knownMessage),
            str_replace('new@example.com', 'X', $unknownMessage),
        );
        Mail::assertNotSent(SubscriptionConfirmation::class, fn ($mail) => $mail->hasTo('known@example.com'));
    }

    public function test_confirmation_link_activates_subscription(): void
    {
        $subscriber = NewsletterSubscriber::factory()->pending()->create();

        $this->get($subscriber->confirmUrl())->assertOk()->assertSee('You&#039;re subscribed', false);

        $this->assertSame(NewsletterSubscriber::STATUS_SUBSCRIBED, $subscriber->fresh()->status);
    }

    public function test_expired_confirmation_link_sends_a_new_one(): void
    {
        $subscriber = NewsletterSubscriber::factory()->pending()->create(['confirmation_sent_at' => now()->subDays(5)]);
        $oldToken = $subscriber->token;

        $this->get(route('subscribe.confirm', $oldToken))->assertOk()->assertSee('That link has expired');

        $this->assertSame(NewsletterSubscriber::STATUS_PENDING, $subscriber->fresh()->status);
        $this->assertNotSame($oldToken, $subscriber->fresh()->token);
        Mail::assertSent(SubscriptionConfirmation::class);
    }

    public function test_unsubscribe_page_and_reason_are_recorded(): void
    {
        $subscriber = NewsletterSubscriber::factory()->create();

        $this->get($subscriber->unsubscribeUrl())->assertOk()->assertSee($subscriber->email);
        $this->post(route('subscribe.unsubscribe.store', $subscriber->token), ['reason' => 'Too many emails'])
            ->assertOk()
            ->assertSee('You&#039;ve been unsubscribed', false);

        $subscriber->refresh();
        $this->assertSame(NewsletterSubscriber::STATUS_UNSUBSCRIBED, $subscriber->status);
        $this->assertSame('Too many emails', $subscriber->unsubscribe_reason);
    }

    public function test_one_click_unsubscribe_works_without_csrf_token(): void
    {
        $subscriber = NewsletterSubscriber::factory()->create();

        $this->withMiddleware()
            ->post(route('subscribe.unsubscribe.store', $subscriber->token), ['List-Unsubscribe' => 'One-Click'])
            ->assertOk();

        $this->assertSame(NewsletterSubscriber::STATUS_UNSUBSCRIBED, $subscriber->fresh()->status);
    }

    public function test_unsubscribed_person_can_resubscribe_from_their_link(): void
    {
        $subscriber = NewsletterSubscriber::factory()->unsubscribed()->create();

        $this->post(route('subscribe.resubscribe', $subscriber->token))->assertRedirect($subscriber->confirmUrl());

        $this->assertSame(NewsletterSubscriber::STATUS_SUBSCRIBED, $subscriber->fresh()->status);
    }

    public function test_unknown_token_returns_404(): void
    {
        $this->get(route('subscribe.unsubscribe', 'not-a-real-token'))->assertNotFound();
    }

    public function test_unconfirmed_signups_are_pruned_after_window(): void
    {
        $stale = NewsletterSubscriber::factory()->pending()->create(['created_at' => now()->subDays(40)]);
        $fresh = NewsletterSubscriber::factory()->pending()->create();
        $confirmed = NewsletterSubscriber::factory()->create(['created_at' => now()->subDays(40)]);

        $this->artisan('model:prune', ['--model' => [NewsletterSubscriber::class]])->assertSuccessful();

        $this->assertModelMissing($stale);
        $this->assertModelExists($fresh);
        $this->assertModelExists($confirmed);
    }

    public function test_admin_and_moderator_can_manage_subscribers(): void
    {
        $subscriber = NewsletterSubscriber::factory()->create(['email' => 'listed@example.com']);

        foreach (['admin@juniv.edu', 'moderator@juniv.edu'] as $email) {
            $this->actingAs(User::where('email', $email)->firstOrFail())
                ->get(route('subscribers.index'))
                ->assertOk()
                ->assertSee('listed@example.com');
        }

        $moderator = User::where('email', 'moderator@juniv.edu')->firstOrFail();
        $this->actingAs($moderator)->patch(route('subscribers.status', $subscriber), ['status' => 'unsubscribed'])->assertSessionHas('success');
        $this->assertSame(NewsletterSubscriber::STATUS_UNSUBSCRIBED, $subscriber->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'subscriber_unsubscribed', 'user_id' => $moderator->id]);
    }

    public function test_admin_added_subscriber_must_still_confirm(): void
    {
        $admin = User::where('email', 'admin@juniv.edu')->firstOrFail();

        $this->actingAs($admin)->post(route('subscribers.store'), ['email' => 'Added@Example.com'])->assertSessionHas('success');

        $this->assertDatabaseHas('newsletter_subscribers', ['email' => 'added@example.com', 'status' => 'pending', 'source' => 'admin']);
        Mail::assertSent(SubscriptionConfirmation::class);
    }

    public function test_never_confirmed_subscriber_cannot_be_force_subscribed(): void
    {
        $admin = User::where('email', 'admin@juniv.edu')->firstOrFail();
        $subscriber = NewsletterSubscriber::factory()->pending()->create();

        $this->actingAs($admin)->patch(route('subscribers.status', $subscriber), ['status' => 'subscribed'])->assertSessionHas('error');

        $this->assertSame(NewsletterSubscriber::STATUS_PENDING, $subscriber->fresh()->status);
    }

    public function test_export_and_delete(): void
    {
        $admin = User::where('email', 'admin@juniv.edu')->firstOrFail();
        $subscriber = NewsletterSubscriber::factory()->create(['email' => 'export@example.com', 'name' => '=cmd()']);

        $csv = $this->actingAs($admin)->get(route('subscribers.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('export@example.com', $csv);
        $this->assertStringContainsString("'=cmd()", $csv);

        $this->actingAs($admin)->delete(route('subscribers.destroy', $subscriber))->assertSessionHas('success');
        $this->assertModelMissing($subscriber);
    }

    public function test_regular_user_cannot_manage_subscribers(): void
    {
        $user = User::where('email', 'user@juniv.edu')->firstOrFail();

        $this->actingAs($user)->get(route('subscribers.index'))->assertForbidden();
        $this->actingAs($user)->get(route('subscribers.export'))->assertForbidden();
    }
}
