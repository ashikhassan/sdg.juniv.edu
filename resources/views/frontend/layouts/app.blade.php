<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>@yield('title', 'Jahangirnagar University SDG Portal | Commitment to a Sustainable Future')</title>
  <meta name="description" content="@yield('meta_description', 'Official UN Sustainable Development Goals (SDG) Portal of Jahangirnagar University, Savar, Dhaka. Tracking research, eco-campus conservation, and community impact.')">

  <!-- Favicon -->
  <link rel="icon" type="image/png" href="{{ asset('admin/assets/img/AdminLTELogo.png') }}">

  <!-- Google Fonts: Inter & Newsreader / Source Serif 4 -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,600;0,6..72,700;1,6..72,400&display=swap" rel="stylesheet">

  <!-- Bootstrap 5 CSS & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <!-- Custom JU SDG Portal Design System (Vanilla CSS) -->
  <style>
    :root {
      --ju-maroon: #7A0019;
      --ju-maroon-dark: #580012;
      --ju-maroon-light: #940C25;
      --ju-green: #1F5F3E;
      --ju-green-dark: #143F2A;
      --ju-green-light: #2D8A5B;
      --ju-gold: #C59B27;
      --ju-cream: #FAF8F5;
      --ju-card-bg: #FFFFFF;
      --ju-text-main: #1C1917;
      --ju-text-muted: #64748B;
      --ju-border: #E2E8F0;
      --ju-font-serif: 'Newsreader', Georgia, 'Times New Roman', serif;
      --ju-font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }

    body {
      font-family: var(--ju-font-sans);
      color: var(--ju-text-main);
      background-color: #F8FAFC;
      line-height: 1.6;
      overflow-x: hidden;
      padding-bottom: 60px; /* Space for mobile nav */
    }

    @media (min-width: 992px) {
      body {
        padding-bottom: 0;
      }
    }

    h1, h2, h3, h4, .font-serif {
      font-family: var(--ju-font-serif);
      letter-spacing: -0.015em;
    }

    /* Top Strip Header */
    .top-strip {
      background-color: var(--ju-maroon-dark);
      color: #F8FAFC;
      font-size: 0.75rem;
      border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    .top-strip a {
      color: #E2E8F0;
      text-decoration: none;
      transition: color 0.2s;
    }
    .top-strip a:hover {
      color: #FFFFFF;
      text-decoration: underline;
    }

    /* Main Navigation */
    .ju-navbar {
      background-color: #FFFFFF;
      box-shadow: 0 1px 3px rgba(0,0,0,0.05);
      border-bottom: 1px solid var(--ju-border);
    }
    .ju-brand-logo {
      height: 48px;
      width: auto;
    }
    .nav-link.ju-nav-link {
      color: #334155;
      font-weight: 500;
      font-size: 0.92rem;
      padding: 0.5rem 0.85rem;
      transition: all 0.2s ease;
    }
    .nav-link.ju-nav-link:hover, .nav-link.ju-nav-link.active {
      color: var(--ju-maroon);
    }
    .btn-portal-login {
      background-color: var(--ju-maroon);
      color: #FFFFFF;
      font-weight: 600;
      font-size: 0.85rem;
      border-radius: 6px;
      padding: 0.45rem 1rem;
      border: 1px solid var(--ju-maroon);
      transition: all 0.2s;
    }
    .btn-portal-login:hover {
      background-color: var(--ju-maroon-dark);
      color: #FFFFFF;
    }

    /* Hero Banner Elements */
    .hero-badge-pill {
      background-color: #ECFDF5;
      color: #065F46;
      border: 1px solid #A7F3D0;
      font-size: 0.8rem;
      font-weight: 600;
      padding: 0.35rem 0.85rem;
      border-radius: 9999px;
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
    }
    .btn-ju-primary {
      background-color: var(--ju-maroon);
      color: #FFFFFF;
      font-weight: 600;
      padding: 0.75rem 1.6rem;
      border-radius: 6px;
      border: 1px solid var(--ju-maroon);
      transition: all 0.2s;
    }
    .btn-ju-primary:hover {
      background-color: var(--ju-maroon-dark);
      color: #FFFFFF;
      transform: translateY(-1px);
    }
    .btn-ju-secondary {
      background-color: #FFFFFF;
      color: #1E293B;
      font-weight: 600;
      padding: 0.75rem 1.4rem;
      border-radius: 6px;
      border: 1px solid var(--ju-border);
      transition: all 0.2s;
    }
    .btn-ju-secondary:hover {
      background-color: #F8FAFC;
      border-color: #CBD5E1;
    }

    /* Matrix Summary Box */
    .matrix-card {
      background: #FFFFFF;
      border: 1px solid #E2E8F0;
      border-radius: 12px;
      box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.06);
    }
    .metric-box {
      border-bottom: 1px solid #F1F5F9;
      padding: 0.85rem 0;
    }

    /* Filter Pills */
    .pill-filter-btn {
      border: 1px solid #E2E8F0;
      background: #FFFFFF;
      color: #475569;
      font-size: 0.85rem;
      font-weight: 500;
      padding: 0.45rem 1rem;
      border-radius: 9999px;
      transition: all 0.2s;
      white-space: nowrap;
    }
    .pill-filter-btn:hover {
      background: #F1F5F9;
      color: #0F172A;
    }
    .pill-filter-btn.active {
      background: var(--ju-maroon);
      color: #FFFFFF;
      border-color: var(--ju-maroon);
    }

    /* 17 SDG Grid Cards */
    .sdg-grid-card {
      background: #FFFFFF;
      border: 1px solid #E2E8F0;
      border-radius: 10px;
      padding: 1rem;
      position: relative;
      transition: all 0.2s ease-in-out;
      text-decoration: none;
      color: inherit;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      height: 100%;
    }
    .sdg-grid-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 20px -3px rgba(0, 0, 0, 0.08);
      border-color: #CBD5E1;
      color: inherit;
    }
    .sdg-card-number {
      font-size: 1.4rem;
      font-weight: 800;
      line-height: 1;
    }
    .sdg-card-title {
      font-size: 0.95rem;
      font-weight: 700;
      color: #0F172A;
      margin-top: 0.4rem;
      margin-bottom: 0.2rem;
      line-height: 1.25;
    }
    .sdg-card-count {
      font-size: 0.78rem;
      color: #64748B;
    }
    .sdg-card-footer {
      font-size: 0.72rem;
      color: #94A3B8;
      border-top: 1px solid #F1F5F9;
      padding-top: 0.5rem;
      margin-top: 0.75rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    /* Mobile Bottom Navigation */
    .mobile-bottom-nav {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      height: 60px;
      background: #FFFFFF;
      border-top: 1px solid #E2E8F0;
      display: flex;
      justify-content: space-around;
      align-items: center;
      z-index: 1050;
      box-shadow: 0 -2px 10px rgba(0,0,0,0.05);
    }
    .mobile-bottom-nav-item {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: #64748B;
      font-size: 0.7rem;
      font-weight: 500;
      text-decoration: none;
      flex: 1;
      height: 100%;
    }
    .mobile-bottom-nav-item.active, .mobile-bottom-nav-item:hover {
      color: var(--ju-maroon);
    }
    .mobile-bottom-nav-item i {
      font-size: 1.2rem;
      line-height: 1.2;
    }

    /* Callout CTA Section */
    .ju-cta-banner {
      background: linear-gradient(135deg, var(--ju-maroon-dark) 0%, var(--ju-maroon) 100%);
      color: #FFFFFF;
      padding: 3.5rem 1rem;
    }

    /* Footer */
    .ju-footer {
      background-color: #0F172A;
      color: #94A3B8;
      font-size: 0.85rem;
      padding: 4rem 0 2rem;
    }
    .ju-footer a {
      color: #CBD5E1;
      text-decoration: none;
      transition: color 0.2s;
    }
    .ju-footer a:hover {
      color: #FFFFFF;
    }
    .ju-footer-heading {
      color: #FFFFFF;
      font-weight: 700;
      font-size: 0.95rem;
      margin-bottom: 1.2rem;
      letter-spacing: 0.02em;
    }
  </style>

  @stack('styles')
</head>
<body>

  <!-- Top Strip Bar -->
  <div class="top-strip py-1 px-3">
    <div class="container-fluid px-lg-5 d-flex flex-wrap justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-3">
        <span><i class="bi bi-geo-alt-fill me-1 text-warning"></i>Jahangirnagar University &bull; Savar, Dhaka-1342, Bangladesh</span>
        <span class="d-none d-md-inline text-white-50">|</span>
        <span class="d-none d-md-inline"><i class="bi bi-award-fill me-1 text-warning"></i>CWUR 1970+ Public Research University</span>
      </div>
      <div class="d-flex align-items-center gap-3">
        <a href="#audit-section" class="d-none d-lg-inline">Directives Accord</a>
        <a href="{{ route('frontend.activities') }}" class="d-none d-lg-inline">Institutional Repository</a>
        <span class="d-inline-flex align-items-center gap-1 text-white-50">
          <i class="bi bi-globe me-1"></i><span class="text-white">EN</span> | <span>বাংলা</span>
        </span>
        <a href="{{ route('login') }}" class="badge bg-danger text-white text-decoration-none px-2 py-1">
          <i class="bi bi-lock-fill me-1"></i>Portal Login
        </a>
      </div>
    </div>
  </div>

  <!-- Main Brand Navigation Bar -->
  <nav class="navbar navbar-expand-lg ju-navbar py-2 sticky-top">
    <div class="container-fluid px-lg-5">
      <!-- University Brand Logo & Portal Identity -->
      <a class="navbar-brand d-flex align-items-center gap-3" href="{{ route('home') }}">
        <div class="rounded-circle bg-light p-1 border shadow-sm d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
          <img src="{{ asset('admin/assets/img/AdminLTELogo.png') }}" alt="JU Emblem" class="img-fluid" style="max-height: 38px;">
        </div>
        <div>
          <span class="d-block fw-bold fs-5 text-dark font-serif" style="line-height: 1.15;">
            Jahangirnagar University SDG Portal
          </span>
          <span class="d-block text-secondary text-uppercase fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.05em;">
            Office of Sustainability & Research Impact
          </span>
        </div>
      </a>

      <!-- Navbar Toggler for Mobile -->
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#juNavContent" aria-controls="juNavContent" aria-expanded="false" aria-label="Toggle navigation">
        <i class="bi bi-list fs-2 text-dark"></i>
      </button>

      <!-- Nav Links -->
      <div class="collapse navbar-collapse" id="juNavContent">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center gap-lg-1">
          <li class="nav-item">
            <a class="nav-link ju-nav-link {{ request()->routeIs('home') ? 'active fw-bold' : '' }}" href="{{ route('home') }}">
              SDG Matrix
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link ju-nav-link {{ request()->routeIs('frontend.activities') ? 'active fw-bold' : '' }}" href="{{ route('frontend.activities') }}">
              Initiatives / Programs
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link ju-nav-link" href="{{ route('frontend.activities', ['type' => 'research activities']) }}">
              Research & Papers
            </a>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link ju-nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              Goals (1-17)
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="max-height: 380px; overflow-y: auto; min-width: 260px;">
              @foreach (\App\Support\SdgGoals::all() as $gId => $gItem)
                <li>
                  <a class="dropdown-item d-flex align-items-center gap-2 py-2 small" href="{{ route('goals.show', $gId) }}">
                    <span class="badge rounded-circle text-white" style="background-color: {{ $gItem['color'] }}; width: 22px; height: 22px; font-size: 0.65rem; display: inline-flex; align-items: center; justify-content: center;">
                      {{ $gId }}
                    </span>
                    <span class="fw-medium">{{ $gItem['title'] }}</span>
                  </a>
                </li>
              @endforeach
            </ul>
          </li>
          <li class="nav-item ms-lg-2">
            <a href="{{ route('frontend.activities') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1" title="Search all activities">
              <i class="bi bi-search"></i>
            </a>
          </li>
          <li class="nav-item ms-lg-2">
            @auth
              <a href="{{ route('dashboard') }}" class="btn btn-portal-login shadow-sm">
                <i class="bi bi-speedometer2 me-1"></i> Dashboard
              </a>
            @else
              <a href="{{ route('login') }}" class="btn btn-portal-login shadow-sm">
                <i class="bi bi-lock-fill me-1"></i> Portal Login
              </a>
            @endauth
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Page Main Content Slot -->
  <main>
    @yield('content')
  </main>

  <!-- Call to Action Banner (Submit SDG Project) -->
  <section class="ju-cta-banner">
    <div class="container px-lg-5 text-center text-md-start">
      <div class="row align-items-center g-4">
        <div class="col-md-8">
          <span class="badge bg-white text-dark small text-uppercase fw-bold mb-2">Faculty & Researcher Participation</span>
          <h2 class="display-6 fw-bold mb-2">Submit Your SDG-Aligned Research or Community Project</h2>
          <p class="mb-0 text-white-50" style="max-width: 640px;">
            Are you a Jahangirnagar University faculty member, doctoral candidate, or department director? Register your ongoing research, publications, and community initiatives to be included in our UN Accord Annual Audit.
          </p>
        </div>
        <div class="col-md-4 text-md-end">
          <div class="d-flex flex-column flex-sm-row justify-content-md-end gap-2">
            <a href="{{ route('activities.create') }}" class="btn btn-light fw-bold px-4 py-2">
              Submit SDG Proposal
            </a>
            <a href="{{ route('frontend.activities') }}" class="btn btn-outline-light fw-semibold px-4 py-2">
              Methodology Guide
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Main Footer -->
  <footer class="ju-footer">
    <div class="container px-lg-5">
      <div class="row g-4 mb-4">
        <div class="col-lg-4">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="rounded-circle bg-white p-1" style="width: 44px; height: 44px;">
              <img src="{{ asset('admin/assets/img/AdminLTELogo.png') }}" alt="JU" class="img-fluid" style="max-height: 36px;">
            </div>
            <div>
              <h5 class="text-white mb-0 font-serif fw-bold">Jahangirnagar University</h5>
              <small class="text-secondary">Office of Sustainability & Research Impact</small>
            </div>
          </div>
          <p class="small text-secondary mb-3">
            Established in 1970 as Bangladesh's premier residential university. Committed to pedagogical excellence, environmental stewardship across our 697-acre lush eco-campus, and national UN 2030 Agenda leadership.
          </p>
          <div class="small text-secondary">
            <p class="mb-1"><i class="bi bi-geo-alt-fill me-2 text-warning"></i>Savar, Dhaka-1342, Bangladesh</p>
            <p class="mb-1"><i class="bi bi-globe me-2 text-warning"></i>sdg.juniv.edu</p>
            <p class="mb-0"><i class="bi bi-telephone-fill me-2 text-warning"></i>PABX: +880-2-7791045-51</p>
          </div>
        </div>

        <div class="col-sm-6 col-lg-4">
          <h6 class="ju-footer-heading">Governance & Policy</h6>
          <ul class="list-unstyled small d-flex flex-column gap-2 mb-0">
            <li><a href="#">Campus Sustainability Policy</a></li>
            <li><a href="#">UN SDG Accord Commitment</a></li>
            <li><a href="#">Research Ethics & Bio-Disclosures</a></li>
            <li><a href="#">Annual Institutional Impact Reports</a></li>
            <li><a href="#">Internal Quality Assurance Cell (IQAC)</a></li>
          </ul>
        </div>

        <div class="col-sm-6 col-lg-4">
          <h6 class="ju-footer-heading">University Repositories</h6>
          <ul class="list-unstyled small d-flex flex-column gap-2 mb-3">
            <li><a href="{{ route('frontend.activities') }}">Savar Green Campus Initiative</a></li>
            <li><a href="{{ route('frontend.activities') }}">Institutional Research Repository</a></li>
            <li><a href="{{ route('frontend.activities') }}">Faculty Publications Database</a></li>
            <li><a href="{{ route('frontend.activities') }}">JU Wetland & Bird Sanctuary Observation Cell</a></li>
          </ul>

          <div class="p-3 rounded bg-slate-900 border border-secondary border-opacity-25 bg-dark">
            <div class="d-flex align-items-center gap-2 text-white small">
              <i class="bi bi-patch-check-fill text-success fs-5"></i>
              <div>
                <strong>Signatory to the SDG Accord</strong>
                <div class="text-secondary" style="font-size: 0.72rem;">Global University and College Leadership for SDGs</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <hr class="border-secondary border-opacity-25 my-4">

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small text-secondary gap-2">
        <div>
          &copy; {{ date('Y') }} Jahangirnagar University, Savar, Dhaka-1342, Bangladesh &bull; All rights reserved.
        </div>
        <div class="d-flex gap-3">
          <a href="#">Privacy Statement</a>
          <a href="#">Terms of Portal Use</a>
          <a href="#">ICT Cell, JU</a>
        </div>
      </div>
    </div>
  </footer>

  <!-- Mobile Bottom Navigation Bar (Matches Reference Image 2!) -->
  <div class="mobile-bottom-nav d-lg-none">
    <a href="{{ route('home') }}" class="mobile-bottom-nav-item {{ request()->routeIs('home') ? 'active' : '' }}">
      <i class="bi bi-grid-fill"></i>
      <span>SDG Matrix</span>
    </a>
    <a href="{{ route('frontend.activities') }}" class="mobile-bottom-nav-item {{ request()->routeIs('frontend.activities') && !request('type') ? 'active' : '' }}">
      <i class="bi bi-calendar2-event"></i>
      <span>Initiatives</span>
    </a>
    <a href="{{ route('frontend.activities', ['type' => 'research activities']) }}" class="mobile-bottom-nav-item {{ request('type') === 'research activities' ? 'active' : '' }}">
      <i class="bi bi-journal-text"></i>
      <span>Research</span>
    </a>
    <a href="{{ route('login') }}" class="mobile-bottom-nav-item">
      <i class="bi bi-person-circle"></i>
      <span>Portal</span>
    </a>
  </div>

  <!-- Bootstrap 5 JS Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  @stack('scripts')
</body>
</html>
