@extends('admin.auth.layout')

@section('title', 'Sign in')
@section('heading', 'Welcome back')
@section('subheading', 'Sign in to record and review sustainability activities.')

@section('content')
  <form action="{{ route('login') }}" method="POST" data-submit-once novalidate>
    @csrf

    <div class="mb-3">
      <label for="loginEmail" class="form-label fw-semibold small">Email</label>
      <div class="input-group has-validation">
        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
        <input
          id="loginEmail"
          name="email"
          type="email"
          class="form-control @error('email') is-invalid @enderror"
          placeholder="name@juniv.edu"
          value="{{ old('email') }}"
          required
          autofocus
          autocomplete="username"
          @error('email') aria-describedby="loginEmailError" @enderror
        />
        @error('email')
          <div class="invalid-feedback" id="loginEmailError">{{ $message }}</div>
        @enderror
      </div>
    </div>

    <div class="mb-3">
      <div class="d-flex justify-content-between align-items-center">
        <label for="loginPassword" class="form-label fw-semibold small">Password</label>
        <a href="{{ route('password.request') }}" class="small text-decoration-none mb-2">Forgot password?</a>
      </div>
      <div class="input-group has-validation">
        <span class="input-group-text"><i class="bi bi-lock"></i></span>
        <input
          id="loginPassword"
          name="password"
          type="password"
          class="form-control @error('password') is-invalid @enderror"
          required
          autocomplete="current-password"
          data-capslock-hint="loginCapsLock"
        />
        <button class="btn btn-outline-secondary" type="button" data-toggle-password="loginPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
        @error('password')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>
      <div id="loginCapsLock" class="small text-warning-emphasis mt-1" hidden><i class="bi bi-capslock-fill me-1"></i>Caps Lock is on</div>
    </div>

    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" @checked(old('remember'))>
      <label class="form-check-label small" for="remember">Keep me signed in on this device</label>
    </div>

    @include('admin.auth.partials.turnstile')

    <button type="submit" class="btn btn-primary w-100 fw-semibold">Sign in</button>
  </form>

  <p class="text-center small text-secondary mt-4 mb-0">
    New contributor? <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Request an account</a>
  </p>
@endsection
