@extends('admin.auth.layout')

@section('title', 'Reset password')
@section('heading', 'Forgot your password?')
@section('subheading', 'Enter your account email and we will send you a link to choose a new one.')

@section('content')
  <form action="{{ route('password.email') }}" method="POST" data-submit-once novalidate>
    @csrf

    <div class="mb-3">
      <label for="resetEmail" class="form-label fw-semibold small">Email</label>
      <div class="input-group has-validation">
        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
        <input id="resetEmail" name="email" type="email" class="form-control @error('email') is-invalid @enderror" placeholder="name@juniv.edu" value="{{ old('email') }}" required autofocus autocomplete="username" />
        @error('email')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>
    </div>

    @include('admin.auth.partials.turnstile')

    <button type="submit" class="btn btn-primary w-100 fw-semibold">Email reset link</button>
  </form>

  <p class="text-center small text-secondary mt-4 mb-0">
    <a href="{{ route('login') }}" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Back to sign in</a>
  </p>
@endsection
