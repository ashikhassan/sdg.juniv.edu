@extends('frontend.layouts.app')

@section('title', $heading.' | JU SDG Newsletter')
@section('hide_cta', '1')

@section('content')
<section class="section">
  <div class="container" style="max-width: 640px;">
    <div class="panel text-center p-5">
      <i class="bi {{ $icon }} d-block mb-3" style="font-size: 3rem; color: var(--ju-maroon);"></i>
      <h1 class="h2 fw-bold mb-2">{{ $heading }}</h1>
      <p class="text-secondary mb-4">{{ $message }}</p>

      @if (! empty($canResubscribe) && isset($subscriber))
        <form action="{{ route('subscribe.resubscribe', $subscriber->token) }}" method="POST" class="mb-3">
          @csrf
          <button type="submit" class="btn btn-ju-outline">Changed your mind? Subscribe again</button>
        </form>
      @elseif (isset($subscriber) && $subscriber->status === \App\Models\NewsletterSubscriber::STATUS_SUBSCRIBED)
        <p class="small text-secondary mb-3">Want to stop later? <a href="{{ $subscriber->unsubscribeUrl() }}">Unsubscribe here</a>.</p>
      @endif

      <div class="d-flex flex-wrap justify-content-center gap-2">
        <a href="{{ route('home') }}" class="btn btn-ju">Back to the portal</a>
        <a href="{{ route('subscribe.policy') }}" class="btn btn-ju-outline">Privacy policy</a>
      </div>
    </div>
  </div>
</section>
@endsection
