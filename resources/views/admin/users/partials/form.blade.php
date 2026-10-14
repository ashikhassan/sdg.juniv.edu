@php
  $isEdit = $user->exists;
  $isSelf = $isEdit && auth()->user()->is($user);
  $roleHelp = [
    'admin' => 'Full control: users, settings, newsletters and all activities.',
    'moderator' => 'Reviews, publishes and edits any activity.',
    'user' => 'Submits and edits their own activities.',
  ];
@endphp

@if ($errors->any())
  <div class="alert alert-danger border-0 shadow-sm" role="alert">
    <i class="bi bi-exclamation-octagon-fill me-2"></i>
    <strong>Please fix the following:</strong>
    <ul class="mb-0 mt-1 small">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

<form action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}" method="POST" autocomplete="off">
  @csrf
  @if ($isEdit)
    @method('PUT')
  @endif

  <section class="form-section">
    <div class="form-section-header">
      <span class="step-badge"><i class="bi bi-person"></i></span>
      <div>
        <h2 class="section-title">Profile</h2>
        <p class="section-help">Name and sign-in email.</p>
      </div>
    </div>
    <div class="form-section-body">
      <div class="row g-3">
        <div class="col-md-6">
          <label for="name" class="form-label form-label-strong">Full name <span class="text-danger">*</span></label>
          <input type="text" id="name" name="name" maxlength="255" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
          @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
          <label for="email" class="form-label form-label-strong">Email <span class="text-danger">*</span></label>
          <input type="email" id="email" name="email" maxlength="255" class="form-control @error('email') is-invalid @enderror" placeholder="name@juniv.edu" value="{{ old('email', $user->email) }}" required>
          @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
          <label for="password" class="form-label form-label-strong">
            {{ $isEdit ? 'New password' : 'Password' }}
            @unless ($isEdit) <span class="text-danger">*</span> @endunless
          </label>
          <div class="input-group">
            <input type="password" id="password" name="password" autocomplete="new-password" class="form-control @error('password') is-invalid @enderror" placeholder="{{ $isEdit ? 'Leave blank to keep the current password' : 'At least 8 characters' }}" @required(! $isEdit)>
            <button class="btn btn-outline-secondary" type="button" onclick="const f=document.getElementById('password'); f.type = f.type === 'password' ? 'text' : 'password';" aria-label="Show or hide password"><i class="bi bi-eye"></i></button>
            <button class="btn btn-outline-secondary" type="button" onclick="generatePassword()" title="Generate a strong password"><i class="bi bi-magic"></i></button>
          </div>
          @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
          <div class="form-text">Share new passwords with the user over a secure channel.</div>
        </div>
      </div>
    </div>
  </section>

  <section class="form-section">
    <div class="form-section-header">
      <span class="step-badge"><i class="bi bi-shield-lock"></i></span>
      <div>
        <h2 class="section-title">Access</h2>
        <p class="section-help">{{ $isSelf ? 'You cannot change your own role or status — ask another admin.' : 'What this person can do in the portal.' }}</p>
      </div>
    </div>
    <div class="form-section-body">
      <label class="form-label form-label-strong d-block">Role <span class="text-danger">*</span></label>
      <div class="row g-2 mb-4">
        @foreach ($roles as $roleName)
          <div class="col-md-4">
            <input class="choice-chip-input" type="radio" name="role" id="role_{{ $roleName }}" value="{{ $roleName }}" @checked(old('role', $userRole) === $roleName) @disabled($isSelf && $userRole !== $roleName)>
            <label class="provider-option" for="role_{{ $roleName }}">
              <span class="fw-semibold text-body-emphasis text-capitalize">{{ $roleName }}</span>
              <small class="text-secondary">{{ $roleHelp[$roleName] ?? '' }}</small>
            </label>
          </div>
        @endforeach
      </div>
      @error('role') <div class="text-danger small mb-3">{{ $message }}</div> @enderror

      <label class="form-label form-label-strong d-block">Account status <span class="text-danger">*</span></label>
      <div class="d-flex flex-wrap gap-2">
        @foreach ($statuses as $statusCode => $statusLabel)
          <span>
            <input class="choice-chip-input" type="radio" name="status" id="status_{{ $statusCode }}" value="{{ $statusCode }}" @checked(old('status', $user->status) === $statusCode) @disabled($isSelf && $user->status !== $statusCode)>
            <label class="choice-chip" for="status_{{ $statusCode }}">
              <i class="bi bi-check-lg chip-check"></i>{{ $statusLabel }}
            </label>
          </span>
        @endforeach
      </div>
      @error('status') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
      <div class="form-text">Pending and suspended accounts cannot sign in.</div>
    </div>
  </section>

  <div class="form-action-bar d-flex justify-content-end gap-2">
    <a href="{{ route('users.index') }}" class="btn btn-light">Cancel</a>
    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-circle me-1"></i>{{ $isEdit ? 'Save changes' : 'Create user' }}</button>
  </div>
</form>

@push('scripts')
<script>
  function generatePassword() {
    const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%*?';
    const bytes = crypto.getRandomValues(new Uint32Array(16));
    const field = document.getElementById('password');
    field.value = Array.from(bytes, b => alphabet[b % alphabet.length]).join('');
    field.type = 'text';
    field.select();
  }
</script>
@endpush
