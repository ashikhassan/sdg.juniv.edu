<!doctype html>
<html lang="en">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>AdminLTE 4 | Register</title>

    <!--begin::Theme Init (prevents flash of incorrect theme on load, #6043)-->
    <script>
      (() => {
        'use strict';
        const root = document.documentElement;

        if (root.getAttribute('data-lte-color-mode') === 'off') {
          return;
        }

        const STORAGE_KEY = 'lte-theme';
        let stored = null;
        try {
          stored = localStorage.getItem(STORAGE_KEY);
        } catch {
        }
        const authored = root.getAttribute('data-bs-theme');
        let resolved = 'light';
        if (stored === 'dark' || stored === 'light') {
          resolved = stored;
        } else if (authored === 'dark' || authored === 'light') {
          resolved = authored;
        } else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
          resolved = 'dark';
        }
        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
        if (resolved !== authored) {
          root.setAttribute('data-lte-theme-resolved', '');
        }
      })();
    </script>
    <!--end::Theme Init-->

    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />
    <meta name="theme-color" content="#007bff" media="(prefers-color-scheme: light)" />
    <meta name="theme-color" content="#1a1a1a" media="(prefers-color-scheme: dark)" />

    <link rel="preload" href="{{ asset('admin/css/adminlte.css') }}" as="style" />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css"
      crossorigin="anonymous"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
      crossorigin="anonymous"
    />
    <link rel="stylesheet" href="{{ asset('admin/css/adminlte.css') }}" />
    @if (!empty($turnstileEnabled) && !empty($turnstileSiteKey))
      <!-- Cloudflare Turnstile -->
      <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
  </head>
  <!--end::Head-->
  <!--begin::Body-->
  <body class="register-page bg-body-secondary">
    <main class="register-box" style="width: 400px; margin: 5% auto;">
      <h1 class="register-logo text-center mb-3">
        <a href="{{ url('/') }}" class="text-decoration-none text-body"><b>Admin</b>LTE</a>
      </h1>

      <div class="card shadow-sm border-0">
        <div class="card-body register-card-body p-4">
          <p class="register-box-msg text-center mb-4 fw-semibold">Register a new membership</p>

          <form action="{{ route('register') }}" method="post">
            @csrf

            <!-- Full Name -->
            <label class="visually-hidden" for="registerName">Full Name</label>
            <div class="input-group mb-3">
              <input
                id="registerName"
                name="name"
                type="text"
                class="form-control @error('name') is-invalid @enderror"
                placeholder="Full Name"
                value="{{ old('name') }}"
                required
                autofocus
              />
              <div class="input-group-text">
                <span class="bi bi-person-fill"></span>
              </div>
              @error('name')
                <div class="invalid-feedback d-block">{{ $message }}</div>
              @enderror
            </div>

            <!-- Email -->
            <label class="visually-hidden" for="registerEmail">Email</label>
            <div class="input-group mb-3">
              <input
                id="registerEmail"
                name="email"
                type="email"
                class="form-control @error('email') is-invalid @enderror"
                placeholder="Email address"
                value="{{ old('email') }}"
                required
              />
              <div class="input-group-text">
                <span class="bi bi-envelope-fill"></span>
              </div>
              @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
              @enderror
            </div>

            <!-- Password -->
            <label class="visually-hidden" for="registerPassword">Password</label>
            <div class="input-group mb-3">
              <input
                id="registerPassword"
                name="password"
                type="password"
                class="form-control @error('password') is-invalid @enderror"
                placeholder="Password (minimum 8 characters)"
                required
                autocomplete="new-password"
              />
              <div class="input-group-text">
                <span class="bi bi-lock-fill"></span>
              </div>
              @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
              @enderror
            </div>

            <!-- Confirm Password -->
            <label class="visually-hidden" for="registerPasswordConfirmation">Retype Password</label>
            <div class="input-group mb-3">
              <input
                id="registerPasswordConfirmation"
                name="password_confirmation"
                type="password"
                class="form-control"
                placeholder="Retype password"
                required
                autocomplete="new-password"
              />
              <div class="input-group-text">
                <span class="bi bi-shield-lock-fill"></span>
              </div>
            </div>

            <div class="alert alert-info py-2 px-3 small mb-3">
              <i class="bi bi-info-circle me-1"></i> New accounts require administrator approval before login is enabled.
            </div>

            @if (!empty($turnstileEnabled) && !empty($turnstileSiteKey))
              <div class="mb-3 d-flex flex-column align-items-center">
                <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-theme="auto"></div>
                @error('cf-turnstile-response')
                  <div class="invalid-feedback d-block text-center mt-1">{{ $message }}</div>
                @enderror
              </div>
            @endif

            <!-- Submit Button -->
            <div class="d-grid gap-2 mb-3">
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-person-plus-fill me-1"></i> Register Account
              </button>
            </div>
          </form>

          <p class="mb-0 text-center">
            <a href="{{ route('login') }}" class="text-center text-decoration-none">
              I already have a membership
            </a>
          </p>
        </div>
      </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="{{ asset('admin/js/adminlte.js') }}"></script>
  </body>
</html>
