@extends('admin.auth.layout')

@section('title', 'Choose a new password')
@section('heading', 'Choose a new password')
@section('subheading', 'Use at least 8 characters. You will sign in with it straight after.')

@section('content')
  <form action="{{ route('password.store') }}" method="POST" data-submit-once novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="mb-3">
      <label for="email" class="form-label fw-semibold small">Email</label>
      <input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $email) }}" required autocomplete="username" />
      @error('email')
        <div class="invalid-feedback">{{ $message }}</div>
      @enderror
    </div>

    <div class="mb-3">
      <label for="newPassword" class="form-label fw-semibold small">New password</label>
      <div class="input-group has-validation">
        <input id="newPassword" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required autofocus autocomplete="new-password" data-capslock-hint="resetCapsLock" />
        <button class="btn btn-outline-secondary" type="button" data-toggle-password="newPassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
        @error('password')
          <div class="invalid-feedback">{{ $message }}</div>
        @enderror
      </div>
      <div id="resetCapsLock" class="small text-warning-emphasis mt-1" hidden><i class="bi bi-capslock-fill me-1"></i>Caps Lock is on</div>
    </div>

    <div class="mb-4">
      <label for="newPasswordConfirmation" class="form-label fw-semibold small">Confirm new password</label>
      <input id="newPasswordConfirmation" name="password_confirmation" type="password" class="form-control" required autocomplete="new-password" />
    </div>

    <button type="submit" class="btn btn-primary w-100 fw-semibold">Reset password</button>
  </form>
@endsection
