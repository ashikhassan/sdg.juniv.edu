@php
  // Inline @section values arrive HTML-escaped; decode once so {{ }} below escapes exactly once.
  $section = fn (string $name): string => trim(html_entity_decode($__env->yieldContent($name), ENT_QUOTES | ENT_HTML5));
  $pageTitle = $section('title') ?: 'Jahangirnagar University SDG Portal';
  $pageDescription = $section('meta_description') ?: 'How Jahangirnagar University contributes to the UN Sustainable Development Goals: published activities, research and community work with evidence.';
  $pageImage = $section('meta_image');
  $sdgColors = collect(\App\Support\SdgGoals::all())->pluck('color');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $pageTitle }}</title>
  <meta name="description" content="{{ $pageDescription }}">
  <link rel="canonical" href="{{ url()->current() }}">

  <meta property="og:site_name" content="JU SDG Portal">
  <meta property="og:type" content="@yield('meta_type', 'website')">
  <meta property="og:title" content="{{ $pageTitle }}">
  <meta property="og:description" content="{{ $pageDescription }}">
  <meta property="og:url" content="{{ url()->current() }}">
  @if ($pageImage)
    <meta property="og:image" content="{{ $pageImage }}">
    <meta name="twitter:card" content="summary_large_image">
  @else
    <meta name="twitter:card" content="summary">
  @endif

  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
  <meta name="theme-color" content="#7a0019">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Newsreader:opsz,wght@6..72,400;6..72,600;6..72,700;6..72,800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="{{ asset('frontend/css/portal.css') }}">
  @stack('styles')
</head>
<body>
  <a href="#main" class="skip-link">Skip to content</a>

  <nav class="navbar navbar-expand-lg ju-navbar sticky-top py-2" aria-label="Main navigation">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('home') }}">
        <span class="sdg-ring" aria-hidden="true"></span>
        <span class="lh-sm">
          <span class="d-block fw-bold font-serif fs-5 text-dark">JU SDG Portal</span>
          <span class="d-block text-secondary" style="font-size: 0.72rem;">Jahangirnagar University</span>
        </span>
      </a>

      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#portalNav" aria-controls="portalNav" aria-expanded="false" aria-label="Toggle navigation">
        <i class="bi bi-list fs-2"></i>
      </button>

      <div class="collapse navbar-collapse" id="portalNav">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 mt-3 mt-lg-0">
          <li class="nav-item">
            <a class="nav-link ju-nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link ju-nav-link dropdown-toggle {{ request()->routeIs('goals.show', 'sdg.show') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">The 17 Goals</a>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="max-height: 420px; overflow-y: auto; min-width: 280px;">
              @foreach (\App\Support\SdgGoals::all() as $gId => $gItem)
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2 py-2 rounded small" href="{{ route('goals.show', $gId) }}">
                    <span class="goal-dot" style="background: {{ $gItem['color'] }};">{{ $gId }}</span>
                    <span class="fw-medium">{{ $gItem['title'] }}</span>
                  </a>
                </li>
              @endforeach
            </ul>
          </li>
          <li class="nav-item">
            <a class="nav-link ju-nav-link {{ request()->routeIs('frontend.activities') && request('type') !== 'research activities' ? 'active' : '' }}" href="{{ route('frontend.activities') }}">Initiatives</a>
          </li>
          <li class="nav-item">
            <a class="nav-link ju-nav-link {{ request('type') === 'research activities' ? 'active' : '' }}" href="{{ route('frontend.activities', ['type' => 'research activities']) }}">Research</a>
          </li>
          <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
            @auth
              <a href="{{ route('dashboard') }}" class="btn btn-ju btn-sm"><i class="bi bi-speedometer2 me-1"></i> Dashboard</a>
            @else
              <a href="{{ route('login') }}" class="btn btn-ju btn-sm"><i class="bi bi-box-arrow-in-right me-1"></i> Contributor sign in</a>
            @endauth
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <main id="main">
    @yield('content')
  </main>

  @unless (trim($__env->yieldContent('hide_cta')))
    @include('frontend.partials.newsletter-signup')

    <section class="cta-band">
      <div class="container">
        <div class="row align-items-center g-4">
          <div class="col-lg-8">
            <span class="badge bg-white text-dark text-uppercase fw-bold mb-2">For JU faculty, researchers and staff</span>
            <h2 class="fw-bold mb-2">Submit Your SDG-Aligned Research or Community Project</h2>
            <p class="mb-0 text-white-50" style="max-width: 620px;">Record your seminar, study or outreach with its evidence. A moderator reviews each submission before it appears here.</p>
          </div>
          <div class="col-lg-4 d-flex flex-column flex-sm-row justify-content-lg-end gap-2">
            @auth
              <a href="{{ route('activities.create') }}" class="btn btn-light fw-bold px-4">Submit an activity</a>
            @else
              <a href="{{ route('register') }}" class="btn btn-light fw-bold px-4">Request an account</a>
              <a href="{{ route('login') }}" class="btn btn-outline-light fw-semibold px-4">Sign in</a>
            @endauth
          </div>
        </div>
      </div>
    </section>
  @endunless

  <footer class="ju-footer">
    <div class="container">
      <div class="goal-strip mb-4" aria-hidden="true">
        @foreach ($sdgColors as $color)
          <span style="background: {{ $color }};"></span>
        @endforeach
      </div>
      <div class="row g-4">
        <div class="col-lg-5">
          <div class="d-flex align-items-center gap-2 mb-3">
            <span class="sdg-ring" aria-hidden="true"></span>
            <div>
              <div class="text-white fw-bold font-serif fs-5">Jahangirnagar University</div>
              <small>SDG Portal</small>
            </div>
          </div>
          <p class="mb-2" style="max-width: 420px;">A public record of the university's work toward the United Nations Sustainable Development Goals, submitted by faculty and staff and reviewed before publishing.</p>
          <p class="mb-0"><i class="bi bi-geo-alt me-2"></i>Savar, Dhaka-1342, Bangladesh</p>
        </div>
        <div class="col-6 col-lg-2">
          <h6>Explore</h6>
          <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
            <li><a href="{{ route('home') }}#goals">The 17 goals</a></li>
            <li><a href="{{ route('frontend.activities') }}">All activities</a></li>
            <li><a href="{{ route('frontend.activities', ['type' => 'research activities']) }}">Research</a></li>
            <li><a href="{{ route('frontend.activities', ['type' => 'community engagement']) }}">Community work</a></li>
          </ul>
        </div>
        <div class="col-6 col-lg-2">
          <h6>Contribute</h6>
          <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
            <li><a href="{{ route('register') }}">Request an account</a></li>
            <li><a href="{{ route('login') }}">Sign in</a></li>
          </ul>
        </div>
        <div class="col-lg-3">
          <h6>Learn more</h6>
          <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
            <li><a href="https://juniv.edu" target="_blank" rel="noopener">juniv.edu <i class="bi bi-box-arrow-up-right small"></i></a></li>
            <li><a href="https://sdgs.un.org/goals" target="_blank" rel="noopener">UN Sustainable Development Goals <i class="bi bi-box-arrow-up-right small"></i></a></li>
            <li><a href="{{ route('home') }}#newsletter">Newsletter</a></li>
            <li><a href="{{ route('subscribe.policy') }}">Newsletter privacy policy</a></li>
          </ul>
        </div>
      </div>
      <hr class="border-secondary border-opacity-25 my-4">
      <div class="small">&copy; {{ now()->year }} Jahangirnagar University. All rights reserved.</div>
    </div>
  </footer>

  <nav class="mobile-bottom-nav d-lg-none" aria-label="Quick navigation">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}"><i class="bi bi-house"></i>Home</a>
    <a href="{{ route('home') }}#goals" class="{{ request()->routeIs('goals.show', 'sdg.show') ? 'active' : '' }}"><i class="bi bi-bullseye"></i>Goals</a>
    <a href="{{ route('frontend.activities') }}" class="{{ request()->routeIs('frontend.activities', 'frontend.activities.show') ? 'active' : '' }}"><i class="bi bi-collection"></i>Activities</a>
    @auth
      <a href="{{ route('dashboard') }}"><i class="bi bi-speedometer2"></i>Dashboard</a>
    @else
      <a href="{{ route('login') }}"><i class="bi bi-person-circle"></i>Sign in</a>
    @endauth
  </nav>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  @stack('scripts')
</body>
</html>
