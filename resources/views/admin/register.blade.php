@extends('admin.auth.layout')

@section('title', 'Request an account')
@section('heading', 'Request an account')
@section('subheading', 'For JU faculty, researchers and staff who submit SDG activities.')

@section('content')
  <form action="{{ route('register') }}" method="POST" data-submit-once novalidate>
    @csrf

    <div class="mb-3">
      <label for="registerName" class="form-label fw-semibold small">Full name</label>
      <input id="registerName" name="name" type="text" maxlength="255" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required autofocus autocomplete="name" />
      @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
      @enderror
    </div>

    <div class="mb-3">
      <label for="registerEmail" class="form-label fw-semibold small">University email</label>
      <input id="registerEmail" name="email" type="email" maxlength="255" class="form-control @error('email') is-invalid @enderror" placeholder="name@juniv.edu" value="{{ old('email') }}" required autocomplete="email" />
      @error('email')
        <div class="invalid-feedback">{{ $message }}</div>
      @enderror
    </div>

    <div class="mb-3">
      <label for="registerPassword" class="form-label fw-semibold small">Password</label>
      <div class="input-group has-validation">
        <input id="registerPassword" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password" aria-describedby="passwordHelp" data-capslock-hint="registerCapsLock" />
        <button class="btn btn-outline-secondary" type="button" data-toggle-password="registerPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
        @error('password')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>
      <div class="password-meter" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
      <div id="passwordHelp" class="form-text"><span id="passwordStrengthLabel">At least 8 characters.</span> Mix letters, numbers and symbols for a stronger password.</div>
      <div id="registerCapsLock" class="small text-warning-emphasis" hidden><i class="bi bi-capslock-fill me-1"></i>Caps Lock is on</div>
    </div>

    <div class="mb-3">
      <label for="registerPasswordConfirmation" class="form-label fw-semibold small">Confirm password</label>
      <input id="registerPasswordConfirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password" />
      <div id="passwordMatch" class="small mt-1" hidden></div>
    </div>

    @include('admin.auth.partials.turnstile')

    <div class="alert alert-info border-0 small d-flex gap-2 mb-3">
      <i class="bi bi-hourglass-split"></i>
      <span>An administrator reviews each request. You can sign in once your account is approved.</span>
    </div>

    <button type="submit" class="btn btn-primary w-100 fw-semibold">Submit request</button>
  </form>

  <p class="text-center small text-secondary mt-4 mb-0">
    Already have an account? <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Sign in</a>
  </p>
@endsection

@push('scripts')
<script>
  (() => {
    const password = document.getElementById('registerPassword');
    const confirmation = document.getElementById('registerPasswordConfirmation');
    const bars = document.querySelectorAll('.password-meter span');
    const label = document.getElementById('passwordStrengthLabel');
    const match = document.getElementById('passwordMatch');
    const levels = [
      ['Too short', 'var(--bs-danger)'],
      ['Weak', 'var(--bs-danger)'],
      ['Fair', 'var(--bs-warning)'],
      ['Good', 'var(--bs-info)'],
      ['Strong', 'var(--bs-success)'],
    ];

    function score(value) {
      if (value.length < 8) return 0;
      let points = 1;
      if (value.length >= 12) points++;
      if (/[a-z]/.test(value) && /[A-Z]/.test(value)) points++;
      if (/\d/.test(value) && /[^A-Za-z0-9]/.test(value)) points++;
      return Math.min(points, 4);
    }

    function updateMatch() {
      if (!confirmation.value) {
        match.hidden = true;
        return;
      }
      const same = confirmation.value === password.value;
      match.hidden = false;
      match.className = `small mt-1 ${same ? 'text-success' : 'text-danger'}`;
      match.innerHTML = same ? '<i class="bi bi-check-circle me-1"></i>Passwords match' : '<i class="bi bi-x-circle me-1"></i>Passwords do not match';
    }

    password.addEventListener('input', () => {
      const value = password.value;
      const level = value ? score(value) : -1;
      bars.forEach((bar, index) => {
        bar.style.backgroundColor = level > 0 && index < level ? levels[level][1] : '';
      });
      label.textContent = level < 0 ? 'At least 8 characters.' : `${levels[Math.max(level, 0)][0]}.`;
      updateMatch();
    });
    confirmation.addEventListener('input', updateMatch);
  })();
</script>
@endpush
