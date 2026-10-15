<?php

namespace App\Http\Controllers;

use App\Mail\SubscriptionConfirmation;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NewsletterSubscriptionController extends Controller
{
    /**
     * Minimum minutes between two confirmation emails to the same address.
     */
    protected const RESEND_COOLDOWN_MINUTES = 5;

    /**
     * Start a double opt-in subscription.
     *
     * The response is identical for new, pending and existing subscribers so the
     * form cannot be used to discover who is on the list.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $validated = $request->validateWithBag('newsletter', [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:120'],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ], [
            'consent.accepted' => 'Please agree to the newsletter privacy policy.',
            'website.prohibited' => 'Something went wrong. Please try again.',
        ]);

        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $validated['email']]);

        if (! $subscriber->exists || $subscriber->status === NewsletterSubscriber::STATUS_UNSUBSCRIBED) {
            $subscriber->fill([
                'name' => $validated['name'] ?? $subscriber->name,
                'status' => NewsletterSubscriber::STATUS_PENDING,
                'source' => $subscriber->source ?? 'website',
                'consented_at' => now(),
                'consent_ip' => $request->ip(),
            ]);
            $subscriber->token = NewsletterSubscriber::newToken();
            $subscriber->save();
            $this->sendConfirmation($subscriber);
        } elseif ($subscriber->status === NewsletterSubscriber::STATUS_PENDING
            && (! $subscriber->confirmation_sent_at || $subscriber->confirmation_sent_at->lt(now()->subMinutes(self::RESEND_COOLDOWN_MINUTES)))) {
            $this->sendConfirmation($subscriber);
        }

        return redirect()->to(url()->previous().'#newsletter')
            ->with('newsletter_status', 'Almost done! If this address is not already subscribed, we have sent a confirmation link to '.$validated['email'].'.');
    }

    /**
     * Confirm a subscription from the emailed link.
     */
    public function confirm(string $token): View
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();

        if ($subscriber->confirmationExpired()) {
            $subscriber->token = NewsletterSubscriber::newToken();
            $subscriber->save();
            $this->sendConfirmation($subscriber);

            return view('frontend.newsletter.status', [
                'icon' => 'bi-hourglass-split',
                'heading' => 'That link has expired',
                'message' => "We have sent a fresh confirmation link to {$subscriber->email}.",
            ]);
        }

        if ($subscriber->status !== NewsletterSubscriber::STATUS_SUBSCRIBED) {
            $subscriber->confirm();
        }

        return view('frontend.newsletter.status', [
            'icon' => 'bi-envelope-check',
            'heading' => "You're subscribed",
            'message' => "The monthly JU SDG Newsletter will arrive at {$subscriber->email}. Every issue has a link to unsubscribe.",
            'subscriber' => $subscriber,
        ]);
    }

    /**
     * Ask the subscriber to confirm the unsubscribe (and optionally say why).
     */
    public function showUnsubscribe(string $token): View
    {
        return view('frontend.newsletter.unsubscribe', [
            'subscriber' => NewsletterSubscriber::where('token', $token)->firstOrFail(),
            'reasons' => NewsletterSubscriber::UNSUBSCRIBE_REASONS,
        ]);
    }

    /**
     * Cancel the subscription. Also handles RFC 8058 one-click POSTs from mail clients.
     */
    public function unsubscribe(Request $request, string $token): View
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();

        $validated = $request->validate([
            'reason' => ['nullable', 'string', Rule::in(NewsletterSubscriber::UNSUBSCRIBE_REASONS)],
        ]);

        if ($subscriber->status !== NewsletterSubscriber::STATUS_UNSUBSCRIBED) {
            $subscriber->unsubscribe($validated['reason'] ?? null);
        }

        return view('frontend.newsletter.status', [
            'icon' => 'bi-envelope-dash',
            'heading' => "You've been unsubscribed",
            'message' => "{$subscriber->email} will not receive the JU SDG Newsletter any more.",
            'subscriber' => $subscriber,
            'canResubscribe' => true,
        ]);
    }

    /**
     * Undo an unsubscribe. The token already proves ownership of the address.
     */
    public function resubscribe(string $token): RedirectResponse
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();
        $subscriber->confirm();

        return redirect()->route('subscribe.confirm', $subscriber->token);
    }

    /**
     * Newsletter privacy policy.
     */
    public function policy(): View
    {
        return view('frontend.newsletter.policy');
    }

    /**
     * Send (or resend) the confirmation email.
     */
    protected function sendConfirmation(NewsletterSubscriber $subscriber): void
    {
        Mail::to($subscriber->email)->send(new SubscriptionConfirmation($subscriber));

        $subscriber->forceFill(['confirmation_sent_at' => now()])->save();
    }
}
