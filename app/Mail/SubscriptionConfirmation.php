<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class SubscriptionConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public NewsletterSubscriber $subscriber) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirm your subscription to the JU SDG Newsletter',
        );
    }

    /**
     * Let mail clients offer their own one-click unsubscribe.
     */
    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->subscriber->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.newsletter.confirm-subscription',
            with: [
                'confirmUrl' => $this->subscriber->confirmUrl(),
                'unsubscribeUrl' => $this->subscriber->unsubscribeUrl(),
                'policyUrl' => route('subscribe.policy'),
                'ttlHours' => NewsletterSubscriber::CONFIRMATION_TTL_HOURS,
            ],
        );
    }
}
