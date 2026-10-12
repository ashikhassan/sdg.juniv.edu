@extends('frontend.layouts.app')

@section('title', 'Jahangirnagar University SDG Portal | Commitment to a Sustainable Future')

@section('content')
<!-- Hero Section -->
<section class="py-5 bg-white border-bottom position-relative overflow-hidden">
  <div class="container px-lg-5">
    <div class="row align-items-center g-5">

      <!-- Hero Left Column -->
      <div class="col-lg-7">
        <div class="hero-badge-pill mb-3">
          <i class="bi bi-shield-check"></i>
          <span>UN 2030 Agenda Partner &bull; Savar, Dhaka</span>
        </div>

        <h1 class="display-4 fw-bold mb-3 text-dark font-serif" style="line-height: 1.15;">
          Commitment to a<br>
          <span style="color: var(--ju-maroon);">Sustainable Future</span>
        </h1>

        <p class="lead text-secondary mb-4 fs-6" style="max-width: 580px; line-height: 1.7;">
          Jahangirnagar University aligns cutting-edge research, campus biodiversity, and academic excellence with the United Nations Sustainable Development Goals 2030 — fostering regenerative scholarship across our <strong>697-acre lush eco-campus</strong>.
        </p>

        <div class="d-flex flex-wrap gap-3 mb-4">
          <a href="#sdg-matrix" class="btn btn-ju-primary shadow-sm d-inline-flex align-items-center gap-2">
            <span>Explore SDG Matrix</span>
            <i class="bi bi-arrow-down-short fs-5"></i>
          </a>
          <a href="{{ route('frontend.activities', ['type' => 'research activities']) }}" class="btn btn-ju-secondary shadow-sm d-inline-flex align-items-center gap-2">
            <i class="bi bi-journal-text text-secondary"></i>
            <span>Research Publications</span>
          </a>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-4 pt-2 border-top text-secondary small">
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-tree text-success fs-5"></i>
            <span>297 Protected Campus Wetland Habitat</span>
          </div>
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-patch-check text-primary fs-5"></i>
            <span>UGC Declared Center of Excellence</span>
          </div>
        </div>
      </div>

      <!-- Hero Right Column: Live Sustainability Matrix Card -->
      <div class="col-lg-5">
        <div class="matrix-card p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <span class="text-uppercase fw-bold text-secondary" style="font-size: 0.72rem; letter-spacing: 0.05em;">Institutional Metrics</span>
              <h5 class="fw-bold mb-0 text-dark font-serif">JU Sustainability Matrix</h5>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small fw-semibold">
              <i class="bi bi-broadcast me-1"></i>Live Audit {{ date('Y') }}
            </span>
          </div>

          <!-- 4 Key Numbers Grid -->
          <div class="row g-3 py-2">
            <div class="col-6">
              <div class="p-3 rounded bg-light border">
                <div class="d-flex justify-content-between align-items-center text-secondary small mb-1">
                  <span>TARGETS</span>
                  <i class="bi bi-flag-fill text-danger"></i>
                </div>
                <div class="fs-3 fw-bold text-dark font-serif">{{ $matrix['active_goals'] }} / 17</div>
                <small class="text-secondary">Goals Active</small>
              </div>
            </div>

            <div class="col-6">
              <div class="p-3 rounded bg-light border">
                <div class="d-flex justify-content-between align-items-center text-secondary small mb-1">
                  <span>INDEXED</span>
                  <i class="bi bi-journal-richtext text-warning"></i>
                </div>
                <div class="fs-3 fw-bold text-dark font-serif">{{ $matrix['research_projects'] }}</div>
                <small class="text-secondary">Research Projects</small>
              </div>
            </div>

            <div class="col-6">
              <div class="p-3 rounded bg-light border">
                <div class="d-flex justify-content-between align-items-center text-secondary small mb-1">
                  <span>COMMUNITY</span>
                  <i class="bi bi-people-fill text-success"></i>
                </div>
                <div class="fs-3 fw-bold text-dark font-serif">{{ $matrix['community_initiatives'] }}</div>
                <small class="text-secondary">Community Initiatives</small>
              </div>
            </div>

            <div class="col-6">
              <div class="p-3 rounded bg-light border">
                <div class="d-flex justify-content-between align-items-center text-secondary small mb-1">
                  <span>OUTREACH</span>
                  <i class="bi bi-heart-pulse-fill text-danger"></i>
                </div>
                <div class="fs-3 fw-bold text-dark font-serif">{{ $matrix['lives_impacted'] }}</div>
                <small class="text-secondary">Lives Impacted</small>
              </div>
            </div>
          </div>

          <!-- Wetland Sanctuary Highlight -->
          <div class="mt-3 p-3 rounded bg-success-subtle border border-success-subtle text-success-emphasis">
            <div class="d-flex align-items-start gap-2">
              <i class="bi bi-shield-shaded fs-5 text-success"></i>
              <div>
                <strong class="small d-block mb-1">Campus Wetland Sanctuary Status</strong>
                <p class="mb-0 small text-secondary" style="font-size: 0.78rem;">
                  Home to over 206 migratory bird species and vital freshwater microbial research micro-regions.
                </p>
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center pt-3 mt-3 border-top small text-secondary">
            <span>Verified by IQAC Academic Council</span>
            <a href="#audit-section" class="text-decoration-none fw-semibold" style="color: var(--ju-maroon);">
              Download Annual Audit <i class="bi bi-download ms-1"></i>
            </a>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- SDG Matrix Section -->
<section id="sdg-matrix" class="py-5 bg-light border-bottom">
  <div class="container px-lg-5">

    <!-- Section Header -->
    <div class="mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
        <div>
          <span class="text-uppercase fw-bold text-secondary small d-block mb-1" style="letter-spacing: 0.05em;">
            Global Framework Integration
          </span>
          <h2 class="display-6 fw-bold text-dark mb-1 font-serif">
            The 17 Sustainable Development Goals
          </h2>
          <p class="text-secondary mb-0 small">
            Select any SDG block to review Jahangirnagar University's faculty research output, student initiatives, and community impact.
          </p>
        </div>
        <div class="text-secondary small">
          Color system: Official UN SDG Guidelines
        </div>
      </div>

      <!-- Filter Pills Bar (People, Planet, Prosperity, Peace) -->
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 bg-white rounded border shadow-sm">
        <div class="d-flex flex-wrap gap-2 align-items-center" id="sdgPillFilters">
          <button type="button" class="pill-filter-btn active" data-pillar="all" onclick="filterSdgGrid('all', this)">
            All 17 Goals (100%)
          </button>
          <button type="button" class="pill-filter-btn" data-pillar="people" onclick="filterSdgGrid('people', this)">
            Social (People)
          </button>
          <button type="button" class="pill-filter-btn" data-pillar="planet" onclick="filterSdgGrid('planet', this)">
            Environment (Planet)
          </button>
          <button type="button" class="pill-filter-btn" data-pillar="prosperity" onclick="filterSdgGrid('prosperity', this)">
            Economic (Prosperity)
          </button>
          <button type="button" class="pill-filter-btn" data-pillar="peace" onclick="filterSdgGrid('peace', this)">
            Peace & Partnerships
          </button>
        </div>

        <div class="d-none d-md-block">
          <a href="{{ route('frontend.activities') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-funnel me-1"></i> Advanced Activity Filters
          </a>
        </div>
      </div>
    </div>

    <!-- 17 SDG Grid -->
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-6 g-3" id="sdgMatrixGrid">
      @foreach ($allSdgs as $id => $sdg)
        @php
          $formattedNumber = str_pad($id, 2, '0', STR_PAD_LEFT);
          $projectCount = $sdgCounts[$id] ?? 8;
        @endphp
        <div class="col sdg-grid-item" data-pillar="{{ $sdg['pillar'] ?? 'people' }}">
          <a href="{{ route('goals.show', $id) }}" class="sdg-grid-card" style="border-top: 4px solid {{ $sdg['color'] }};">
            <div>
              <div class="d-flex justify-content-between align-items-center">
                <span class="sdg-card-number" style="color: {{ $sdg['color'] }};">
                  {{ $formattedNumber }}
                </span>
                <i class="bi {{ $sdg['icon'] }} fs-5" style="color: {{ $sdg['color'] }};"></i>
              </div>
              <h3 class="sdg-card-title">{{ $sdg['title'] }}</h3>
              <div class="sdg-card-count">{{ $projectCount }} Active Projects</div>
            </div>

            <div class="sdg-card-footer">
              <span class="text-truncate me-1" title="{{ $sdg['lead_dept'] }}">{{ $sdg['lead_dept'] }}</span>
              <i class="bi bi-arrow-right" style="color: {{ $sdg['color'] }};"></i>
            </div>
          </a>
        </div>
      @endforeach
    </div>

  </div>
</section>

<!-- Strategic University Initiatives / Featured Programs -->
<section class="py-5 bg-white border-bottom">
  <div class="container px-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
      <div>
        <span class="text-uppercase fw-bold text-secondary small d-block mb-1" style="letter-spacing: 0.05em;">
          Campus Impact in Action
        </span>
        <h2 class="display-6 fw-bold text-dark mb-1 font-serif">Strategic University Initiatives</h2>
        <p class="text-secondary small mb-0">Transforming academic inquiry into tangible socio-ecological impact across Savar and the greater delta region.</p>
      </div>
      <div>
        <a href="{{ route('frontend.activities') }}" class="btn btn-outline-dark btn-sm rounded-pill px-3 fw-semibold">
          Browse All 85+ Initiatives <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>
    </div>

    <div class="row g-4">
      <!-- Card 1: Wetland Protection -->
      <div class="col-md-4">
        <div class="card h-100 border shadow-sm rounded-3 overflow-hidden">
          <div class="position-relative bg-dark" style="height: 200px; overflow: hidden;">
            <img src="https://images.unsplash.com/photo-1511497584788-87676104235f?auto=format&fit=crop&w=700&q=80" class="card-img-top w-100 h-100" style="object-fit: cover; opacity: 0.9;" alt="Campus Wetland">
            <div class="position-absolute top-0 start-0 m-3 d-flex gap-1">
              <span class="badge text-white fw-bold" style="background-color: #0A97D9;">SDG 14 & 15</span>
              <span class="badge bg-dark bg-opacity-75 text-white">Eco-Campus</span>
            </div>
          </div>
          <div class="card-body p-4 d-flex flex-column justify-content-between">
            <div>
              <span class="text-uppercase small fw-bold text-secondary d-block mb-1">Dept. of Zoology & Botany</span>
              <h5 class="fw-bold font-serif mb-2 text-dark">Campus Wetland & Migratory Birds Sanctuary Protection</h5>
              <p class="text-secondary small mb-3">
                Protecting 22 perennial water bodies and seasonal lakes across Jahangirnagar University's 697-acre lush eco-campus. Bi-annual census monitoring over 206 migratory bird species and micro-algae biological balances.
              </p>
            </div>
            <div class="d-flex justify-content-between align-items-center pt-3 border-top small">
              <span class="badge bg-light text-dark border">297 Acres Protected Habitat</span>
              <a href="{{ route('goals.show', 15) }}" class="fw-semibold text-decoration-none" style="color: var(--ju-maroon);">
                Read Dossier <i class="bi bi-arrow-right ms-1"></i>
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Card 2: Rural Health & Pathology -->
      <div class="col-md-4">
        <div class="card h-100 border shadow-sm rounded-3 overflow-hidden">
          <div class="position-relative bg-dark" style="height: 200px; overflow: hidden;">
            <img src="https://images.unsplash.com/photo-1576091160550-2173dba999ef?auto=format&fit=crop&w=700&q=80" class="card-img-top w-100 h-100" style="object-fit: cover; opacity: 0.9;" alt="Medical Camps">
            <div class="position-absolute top-0 start-0 m-3 d-flex gap-1">
              <span class="badge text-white fw-bold" style="background-color: #4C9F38;">SDG 03</span>
              <span class="badge bg-dark bg-opacity-75 text-white">Public Health</span>
            </div>
          </div>
          <div class="card-body p-4 d-flex flex-column justify-content-between">
            <div>
              <span class="text-uppercase small fw-bold text-secondary d-block mb-1">Public Health & Pharmacy Dept.</span>
              <h5 class="fw-bold font-serif mb-2 text-dark">Free Rural Health & Mobile Pathology Camps in Savar</h5>
              <p class="text-secondary small mb-3">
                Mobile clinics providing maternal diagnostics, non-communicable disease screenings, waterborne pathogen tracking, and free generic medical distribution to peri-urban communities adjacent to the Savar industrial zone.
              </p>
            </div>
            <div class="d-flex justify-content-between align-items-center pt-3 border-top small">
              <span class="badge bg-light text-dark border">14,500+ Patients Treated</span>
              <a href="{{ route('goals.show', 3) }}" class="fw-semibold text-decoration-none" style="color: var(--ju-maroon);">
                Read Dossier <i class="bi bi-arrow-right ms-1"></i>
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Card 3: Affirmative Scholarships -->
      <div class="col-md-4">
        <div class="card h-100 border shadow-sm rounded-3 overflow-hidden">
          <div class="position-relative bg-dark" style="height: 200px; overflow: hidden;">
            <img src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=700&q=80" class="card-img-top w-100 h-100" style="object-fit: cover; opacity: 0.9;" alt="Scholarships">
            <div class="position-absolute top-0 start-0 m-3 d-flex gap-1">
              <span class="badge text-white fw-bold" style="background-color: #C5192D;">SDG 04 & 10</span>
              <span class="badge bg-dark bg-opacity-75 text-white">Scholarships</span>
            </div>
          </div>
          <div class="card-body p-4 d-flex flex-column justify-content-between">
            <div>
              <span class="text-uppercase small fw-bold text-secondary d-block mb-1">Student Welfare Advisory Cell</span>
              <h5 class="fw-bold font-serif mb-2 text-dark">Inclusive Higher Education Affirmative Scholarships</h5>
              <p class="text-secondary small mb-3">
                Dedicated endowment guaranteeing tuition, campus residential stipends, and research grants for first-generation university entrants, indigenous and minority students, and candidates from water-vulnerable coastal belts.
              </p>
            </div>
            <div class="d-flex justify-content-between align-items-center pt-3 border-top small">
              <span class="badge bg-light text-dark border">450+ Annual Grants</span>
              <a href="{{ route('goals.show', 4) }}" class="fw-semibold text-decoration-none" style="color: var(--ju-maroon);">
                Read Dossier <i class="bi bi-arrow-right ms-1"></i>
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</section>

<!-- Peer-Reviewed SDG Research / Evidence Section -->
<section id="audit-section" class="py-5 bg-light border-bottom">
  <div class="container px-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
      <div>
        <span class="text-uppercase fw-bold text-secondary small d-block mb-1" style="letter-spacing: 0.05em;">
          Evidence-Based Scholarship
        </span>
        <h2 class="display-6 fw-bold text-dark mb-1 font-serif">Peer-Reviewed SDG Research</h2>
        <p class="text-secondary small mb-0">Groundbreaking studies conducted by Jahangirnagar University faculty published in high-impact international journals.</p>
      </div>
      <div>
        <a href="{{ route('frontend.activities', ['type' => 'research activities']) }}" class="btn btn-outline-dark btn-sm rounded-pill px-3">
          <i class="bi bi-search me-1"></i> Search Institutional Repository
        </a>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-md-4">
        <div class="card h-100 p-4 border bg-white shadow-sm rounded-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge text-white px-2 py-1" style="background-color: #3F7E44; font-size: 0.75rem;">
              SDG 13: Climate Action
            </span>
            <span class="text-muted small">Jan 2026</span>
          </div>
          <h5 class="fw-bold font-serif mb-2">Heavy Metal Bioaccumulation in Seasonal Urban Wetlands of Greater Dhaka</h5>
          <p class="text-secondary small mb-2">
            <strong>Authors:</strong> Prof. Dr. A.H.M. Mahbubuzzaman, Dr. Fahmida Sultana, M. N. Islam et al.
          </p>
          <div class="fst-italic text-secondary small mb-3">Published in Journal of Environmental Management (Elsevier)</div>
          <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center small text-secondary">
            <span><i class="bi bi-eye me-1"></i>3,820 &bull; 44 Citations</span>
            <a href="{{ route('frontend.activities', ['type' => 'research activities']) }}" class="fw-semibold text-primary text-decoration-none">
              DOI: 10.1016/j.jenvman <i class="bi bi-box-arrow-up-right ms-1"></i>
            </a>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card h-100 p-4 border bg-white shadow-sm rounded-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge text-white px-2 py-1" style="background-color: #4C9F38; font-size: 0.75rem;">
              SDG 03: Good Health
            </span>
            <span class="text-muted small">Nov 2025</span>
          </div>
          <h5 class="fw-bold font-serif mb-2">Antimicrobial Resistance Surveillance in Peri-Urban Dairy Farms: A One Health Analysis</h5>
          <p class="text-secondary small mb-2">
            <strong>Authors:</strong> Dr. Shamim Kabir, Dept. of Pharmacy, JU in collaboration with icddr,b.
          </p>
          <div class="fst-italic text-secondary small mb-3">Published in The Lancet Planetary Health</div>
          <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center small text-secondary">
            <span><i class="bi bi-eye me-1"></i>2,710 &bull; 32 Citations</span>
            <a href="{{ route('frontend.activities', ['type' => 'research activities']) }}" class="fw-semibold text-primary text-decoration-none">
              DOI: 10.1016/S2542 <i class="bi bi-box-arrow-up-right ms-1"></i>
            </a>
          </div>
        </div>
      </div>

      <div class="col-md-4">
        <div class="card h-100 p-4 border bg-white shadow-sm rounded-3">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge text-white px-2 py-1" style="background-color: #C5192D; font-size: 0.75rem;">
              SDG 04: Quality Education
            </span>
            <span class="text-muted small">Dec 2025</span>
          </div>
          <h5 class="fw-bold font-serif mb-2">Decentralized Climate Literacy & STEM Pedagogies in Secondary Rural Classrooms</h5>
          <p class="text-secondary small mb-2">
            <strong>Authors:</strong> Prof. Dr. Syed Nafisa Rahman, Institute of Information Technology & Env. Science.
          </p>
          <div class="fst-italic text-secondary small mb-3">Published in International Journal of Educational Development</div>
          <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center small text-secondary">
            <span><i class="bi bi-eye me-1"></i>1,910 &bull; 19 Citations</span>
            <a href="{{ route('frontend.activities', ['type' => 'research activities']) }}" class="fw-semibold text-primary text-decoration-none">
              DOI: 10.1016/j.ijedudev <i class="bi bi-box-arrow-up-right ms-1"></i>
            </a>
          </div>
        </div>
      </div>
    </div>

  </div>
</section>

@push('scripts')
<script>
  // Filter 17 SDG Matrix by Pillar
  function filterSdgGrid(pillar, btnElement) {
    // Toggle active pill button
    document.querySelectorAll('#sdgPillFilters .pill-filter-btn').forEach(btn => {
      btn.classList.remove('active');
    });
    btnElement.classList.add('active');

    // Filter cards
    const items = document.querySelectorAll('#sdgMatrixGrid .sdg-grid-item');
    items.forEach(item => {
      if (pillar === 'all' || item.getAttribute('data-pillar') === pillar) {
        item.style.display = '';
      } else {
        item.style.display = 'none';
      }
    });
  }
</script>
@endpush
@endsection
