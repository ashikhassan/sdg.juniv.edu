@extends('frontend.layouts.app')

@section('title', 'Newsletter Privacy Policy | JU SDG Portal')
@section('meta_description', 'How the Jahangirnagar University SDG Portal collects, uses and protects the email addresses of newsletter subscribers.')
@section('hide_cta', '1')

@section('content')
<section class="bg-white border-bottom py-5">
  <div class="container" style="max-width: 820px;">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item active" aria-current="page">Newsletter privacy policy</li>
      </ol>
    </nav>
    <h1 class="display-6 fw-bold mb-2">Newsletter privacy policy</h1>
    <p class="text-secondary mb-0">Last updated {{ \Illuminate\Support\Carbon::parse(config('newsletter.policy_updated_at'))->format('F j, Y') }}</p>
  </div>
</section>

<section class="section-sm">
  <div class="container" style="max-width: 820px;">
    <div class="article-content">
      <p>This policy explains what happens to your information when you subscribe to the monthly <strong>Jahangirnagar University SDG Newsletter</strong> through this portal.</p>

      <h2>What we collect</h2>
      <ul>
        <li><strong>Your email address</strong>, so we can send the newsletter.</li>
        <li><strong>Your name</strong>, only if you choose to give it.</li>
        <li><strong>A record of your consent:</strong> the date and time you subscribed, the IP address the request came from, and when you confirmed.</li>
        <li><strong>If you unsubscribe:</strong> the date, and a reason only if you choose one.</li>
      </ul>

      <h2>How we use it</h2>
      <p>Only to send the monthly SDG newsletter and the emails needed to manage your subscription (confirming it, or confirming that you left). We do not sell, rent or share your details with third parties, and we do not use them for any other marketing.</p>

      <h2>Confirming your subscription</h2>
      <p>After you sign up we email you a confirmation link. You are not added to the list until you click it. Links expire after {{ \App\Models\NewsletterSubscriber::CONFIRMATION_TTL_HOURS }} hours, and requests that are never confirmed are deleted automatically after {{ config('newsletter.prune_unconfirmed_after_days') }} days.</p>

      <h2>Who can see it</h2>
      <p>Only the portal's administrators and moderators, who manage the subscriber list. Every change they make is recorded in the portal's audit trail.</p>

      <h2>How long we keep it</h2>
      <p>For as long as you stay subscribed. When you unsubscribe we keep your address marked as unsubscribed so that you are not emailed again by mistake. You can ask for it to be deleted completely at any time.</p>

      <h2>Unsubscribing</h2>
      <p>Every newsletter includes an unsubscribe link that works with one click, no account needed. Many email apps also show their own "Unsubscribe" button for our emails.</p>

      <h2>Your rights and contact</h2>
      <p>You can ask to see, correct or delete the information we hold about you.
        @if (config('newsletter.contact_email'))
          Email <a href="mailto:{{ config('newsletter.contact_email') }}">{{ config('newsletter.contact_email') }}</a>.
        @else
          Contact the Jahangirnagar University SDG Portal administrators.
        @endif
      </p>
    </div>

    <div class="panel mt-5 d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div>
        <div class="fw-semibold">Ready to subscribe?</div>
        <div class="small text-secondary">One email a month. Unsubscribe any time.</div>
      </div>
      <a href="{{ route('home') }}#newsletter" class="btn btn-ju">Subscribe</a>
    </div>
  </div>
</section>
@endsection
