<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="color-scheme" content="light dark" />
    <meta name="description" content="Sign in to the Jahangirnagar University SDG Portal to record and review sustainability activities." />
    <meta name="robots" content="noindex" />
    <title>@yield('title') | {{ config('app.name') }}</title>

    <script>
      (() => {
        let stored = null;
        try { stored = localStorage.getItem('lte-theme'); } catch {}
        const theme = stored === 'dark' || stored === 'light'
          ? stored
          : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-bs-theme', theme);
      })();
    </script>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="{{ asset('admin/css/adminlte.css') }}" />
    <link rel="stylesheet" href="{{ asset('admin/css/sdg-admin.css') }}" />

    @if ($turnstileEnabled ?? false)
      <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
  </head>
  <body class="auth-body">
    <div class="auth-shell">
      <aside class="auth-brand" aria-hidden="true">
        <a href="{{ route('home') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none">
          <span class="brand-mark"></span>
          <span class="lh-sm">
            <span class="d-block fw-bold">SDG Portal</span>
            <small class="text-white-50">Jahangirnagar University</small>
          </span>
        </a>

        <div class="auth-brand-copy">
          <h2>Every activity counts toward the Global Goals.</h2>
          <p>Record seminars, research and community work with evidence, align them to the 17 SDGs and share the university's impact.</p>
          @if (($authStats['published'] ?? 0) > 0)
            <div class="d-flex gap-4 mt-4">
              <div><div class="fs-3 fw-bold">{{ number_format($authStats['published']) }}</div><small class="text-white-50">published activities</small></div>
              <div><div class="fs-3 fw-bold">{{ $authStats['goals'] }}<span class="fs-6 text-white-50"> / 17</span></div><small class="text-white-50">goals covered</small></div>
            </div>
          @endif
        </div>

        <div class="auth-goal-strip">
          @foreach (['#E5243B','#DDA63A','#4C9F38','#C5192D','#FF3A21','#26BDE2','#FCC30B','#A21942','#FD6925','#DD1367','#FD9D24','#BF8B2E','#3F7E44','#0A97D9','#56C02B','#00689D','#19486A'] as $color)
            <span style="background: {{ $color }};"></span>
          @endforeach
        </div>
      </aside>

      <main class="auth-panel">
        <div class="auth-card">
          <a href="{{ route('home') }}" class="auth-mobile-brand d-flex align-items-center gap-2 text-decoration-none text-body mb-4">
            <span class="brand-mark"></span>
            <span class="fw-bold">SDG Portal</span>
          </a>

          <h1 class="h3 fw-bold mb-1">@yield('heading')</h1>
          <p class="text-secondary mb-4">@yield('subheading')</p>

          @if (session('status'))
            <div class="alert alert-success border-0 d-flex gap-2 small" role="status">
              <i class="bi bi-check-circle-fill"></i><span>{{ session('status') }}</span>
            </div>
          @endif

          @yield('content')
        </div>

        <footer class="small text-secondary text-center mt-4">
          &copy; {{ now()->year }} Jahangirnagar University · <a href="{{ route('home') }}" class="text-decoration-none">Public portal</a>
        </footer>
      </main>
    </div>

    <script>
      document.querySelectorAll('[data-toggle-password]').forEach(button => {
        button.addEventListener('click', () => {
          const input = document.getElementById(button.dataset.togglePassword);
          const reveal = input.type === 'password';
          input.type = reveal ? 'text' : 'password';
          button.innerHTML = `<i class="bi ${reveal ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
          button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
        });
      });

      document.querySelectorAll('input[type="password"][data-capslock-hint]').forEach(input => {
        const hint = document.getElementById(input.dataset.capslockHint);
        const update = event => { hint.hidden = !(event.getModifierState && event.getModifierState('CapsLock')); };
        input.addEventListener('keyup', update);
        input.addEventListener('keydown', update);
        input.addEventListener('blur', () => { hint.hidden = true; });
      });

      document.querySelectorAll('form[data-submit-once]').forEach(form => {
        form.addEventListener('submit', () => {
          const button = form.querySelector('button[type="submit"]');
          if (button) {
            button.disabled = true;
            button.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-2"></span>');
          }
        });
      });
    </script>
    @stack('scripts')
  </body>
</html>
