<section id="newsletter" class="newsletter-band" style="scroll-margin-top: 90px;">
  <div class="container">
    <div class="row align-items-center g-4">
      <div class="col-lg-5">
        <span class="eyebrow">Monthly newsletter</span>
        <h2 class="h3 fw-bold mb-2">Get the month's SDG highlights by email</h2>
        <p class="text-secondary mb-0">Up to five featured activities plus everything else published that month. One email a month, unsubscribe any time.</p>
      </div>
      <div class="col-lg-7">
        @if (session('newsletter_status'))
          <div class="alert alert-success border-0 d-flex gap-2 mb-0" role="status">
            <i class="bi bi-envelope-check fs-5"></i>
            <div>{{ session('newsletter_status') }} <span class="d-block small text-secondary mt-1">Can't find it? Check your spam folder.</span></div>
          </div>
        @else
          <form action="{{ route('subscribe.store') }}" method="POST" class="newsletter-form" novalidate>
            @csrf
            <div class="row g-2">
              <div class="col-sm-5">
                <label for="newsletterName" class="visually-hidden">Name (optional)</label>
                <input type="text" id="newsletterName" name="name" class="form-control form-control-lg" placeholder="Name (optional)" value="{{ old('name') }}" maxlength="120" autocomplete="name">
              </div>
              <div class="col-sm-7">
                <label for="newsletterEmail" class="visually-hidden">Email address</label>
                <div class="input-group input-group-lg has-validation">
                  <input type="email" id="newsletterEmail" name="email" class="form-control @error('email', 'newsletter') is-invalid @enderror" placeholder="you@example.com" value="{{ old('email') }}" required autocomplete="email" @error('email', 'newsletter') aria-describedby="newsletterEmailError" @enderror>
                  <button class="btn btn-ju px-4" type="submit">Subscribe</button>
                  @error('email', 'newsletter')
                    <div class="invalid-feedback" id="newsletterEmailError">{{ $message }}</div>
                  @enderror
                </div>
              </div>
            </div>
            {{-- Honeypot: hidden from people, filled by bots. --}}
            <div class="visually-hidden" aria-hidden="true">
              <label for="newsletterWebsite">Website</label>
              <input type="text" id="newsletterWebsite" name="website" tabindex="-1" autocomplete="off">
            </div>
            <div class="form-check mt-2">
              <input class="form-check-input @error('consent', 'newsletter') is-invalid @enderror" type="checkbox" name="consent" value="1" id="newsletterConsent" @checked(old('consent')) required>
              <label class="form-check-label small text-secondary" for="newsletterConsent">
                I agree to receive the newsletter and have read the <a href="{{ route('subscribe.policy') }}">newsletter privacy policy</a>.
              </label>
              @error('consent', 'newsletter')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>
          </form>
        @endif
      </div>
    </div>
  </div>
</section>
