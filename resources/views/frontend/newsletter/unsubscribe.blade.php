@extends('frontend.layouts.app')

@section('title', 'Unsubscribe | JU SDG Newsletter')
@section('hide_cta', '1')

@section('content')
<section class="section">
  <div class="container" style="max-width: 640px;">
    <div class="panel p-4 p-md-5">
      @if ($subscriber->status === \App\Models\NewsletterSubscriber::STATUS_UNSUBSCRIBED)
        <div class="text-center">
          <i class="bi bi-envelope-dash d-block mb-3" style="font-size: 3rem; color: var(--ju-maroon);"></i>
          <h1 class="h3 fw-bold mb-2">You're already unsubscribed</h1>
          <p class="text-secondary mb-4">{{ $subscriber->email }} does not receive the newsletter.</p>
          <form action="{{ route('subscribe.resubscribe', $subscriber->token) }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-ju-outline">Subscribe again</button>
          </form>
        </div>
      @else
        <h1 class="h3 fw-bold mb-2">Unsubscribe from the JU SDG Newsletter?</h1>
        <p class="text-secondary mb-4">We'll stop sending the monthly newsletter to <strong>{{ $subscriber->email }}</strong>.</p>

        <form action="{{ route('subscribe.unsubscribe.store', $subscriber->token) }}" method="POST">
          @csrf
          <fieldset class="mb-4">
            <legend class="fs-6 fw-semibold mb-2">Mind telling us why? <span class="fw-normal text-secondary">(optional)</span></legend>
            @foreach ($reasons as $index => $reason)
              <div class="form-check mb-1">
                <input class="form-check-input" type="radio" name="reason" id="reason{{ $index }}" value="{{ $reason }}">
                <label class="form-check-label" for="reason{{ $index }}">{{ $reason }}</label>
              </div>
            @endforeach
          </fieldset>
          <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-ju">Unsubscribe</button>
            <a href="{{ route('home') }}" class="btn btn-ju-outline">Keep my subscription</a>
          </div>
        </form>
      @endif
    </div>
  </div>
</section>
@endsection
