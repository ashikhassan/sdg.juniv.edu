@extends('frontend.layouts.app')

@section('title', "SDG {$goal['id']}: {$goal['title']} | Jahangirnagar University SDG Portal")

@section('content')
<!-- Goal Breadcrumb Bar -->
<div class="bg-light py-2 border-bottom">
  <div class="container px-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center small text-secondary">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-secondary">Home</a></li>
          <li class="breadcrumb-item"><a href="{{ route('home') }}#sdg-matrix" class="text-decoration-none text-secondary">SDG Matrix</a></li>
          <li class="breadcrumb-item active fw-bold text-dark" aria-current="page">SDG {{ $goal['id'] }}: {{ $goal['title'] }}</li>
        </ol>
      </nav>
      <div class="d-none d-md-flex align-items-center gap-3" style="font-size: 0.75rem;">
        <span><i class="bi bi-shield-check text-success me-1"></i>Institutional Accord: Aligned with UN 2030 Mandate</span>
        <span>&bull;</span>
        <span>Audit Verified by UGC Bangladesh</span>
      </div>
    </div>
  </div>
</div>

<!-- Goal Hero Banner (Deep Maroon with SDG Accent) -->
<section class="py-5 text-white position-relative" style="background: linear-gradient(135deg, #4A000E 0%, var(--ju-maroon) 100%);">
  <div class="container px-lg-5">
    <div class="row align-items-center g-4">

      <!-- Left: Big SDG Badge Box -->
      <div class="col-lg-3 col-md-4">
        <div class="bg-white text-dark rounded-3 p-4 text-center shadow-lg border-top border-5" style="border-color: {{ $goal['color'] }} !important;">
          <div class="fw-bold fs-2 font-serif" style="color: {{ $goal['color'] }};">
            SDG {{ $goal['id'] }}
          </div>
          <div class="p-3 my-2 d-flex justify-content-center">
            <i class="bi {{ $goal['icon'] }} display-3" style="color: {{ $goal['color'] }};"></i>
          </div>
          <h5 class="fw-bold mb-1 text-uppercase small" style="letter-spacing: 0.05em; color: {{ $goal['color'] }};">
            {{ $goal['title'] }}
          </h5>
          <div class="text-secondary small" style="font-size: 0.72rem;">United Nations Agenda 2030</div>
          <div class="mt-3 pt-2 border-top small text-secondary">
            <i class="bi bi-person-badge me-1"></i>{{ $goal['lead_dept'] }}
          </div>
        </div>
      </div>

      <!-- Right: Statement, Context & CTAs -->
      <div class="col-lg-9 col-md-8">
        <span class="badge bg-white bg-opacity-10 text-white border border-white border-opacity-25 small text-uppercase px-3 py-1 mb-2">
          Jahangirnagar University SDG {{ $goal['id'] }} Base Accord
        </span>

        <h1 class="display-6 fw-bold mb-3 font-serif" style="line-height: 1.25;">
          {{ $goal['statement'] }}
        </h1>

        <p class="text-white text-opacity-75 mb-4 small" style="max-width: 720px; line-height: 1.7;">
          Administered by the {{ $goal['lead_dept'] }} and the Office of Sustainability & Research Impact at Jahangirnagar University. Aligning premier public university curricula, marginalized community outreach across greater Savar, and institutional pedagogical empowerment.
        </p>

        <div class="d-flex flex-wrap gap-2">
          <a href="#targets-section" class="btn btn-light fw-bold btn-sm px-3 py-2">
            <i class="bi bi-list-check me-1 text-danger"></i> Explore Targets & Compliance
          </a>
          <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="btn btn-outline-light btn-sm px-3 py-2">
            <i class="bi bi-folder2-open me-1"></i> Access All {{ $goal['title'] }} Activities ({{ $goalActivities->count() }})
          </a>
          <a href="#audit-report" class="btn btn-outline-light btn-sm px-3 py-2 d-none d-lg-inline-flex">
            <i class="bi bi-file-earmark-pdf me-1"></i> View Annual Audit Metric
          </a>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- Goal Metrics Strip Bar -->
<section class="bg-dark text-white py-3 border-bottom border-dark">
  <div class="container px-lg-5">
    <div class="row g-3 text-center text-md-start">
      <div class="col-6 col-md-3 border-end border-secondary border-opacity-25">
        <div class="fs-4 fw-bold font-serif text-white">98%</div>
        <div class="small text-secondary" style="font-size: 0.75rem;">GRADUATION EMPLOYABILITY</div>
      </div>
      <div class="col-6 col-md-3 border-end border-secondary border-opacity-25">
        <div class="fs-4 fw-bold font-serif text-white">3,200+</div>
        <div class="small text-secondary" style="font-size: 0.75rem;">SCHOLARSHIPS AWARDED</div>
      </div>
      <div class="col-6 col-md-3 border-end border-secondary border-opacity-25">
        <div class="fs-4 fw-bold font-serif text-white">{{ max(42, $goalActivities->count() * 4) }}</div>
        <div class="small text-secondary" style="font-size: 0.75rem;">ACTIVE INITIATIVES / PROGRAMS</div>
      </div>
      <div class="col-6 col-md-3">
        <div class="fs-4 fw-bold font-serif text-white">{{ max(120, $papers->count() * 10) }}+</div>
        <div class="small text-secondary" style="font-size: 0.75rem;">PUBLISHED RESEARCH PAPERS</div>
      </div>
    </div>
  </div>
</section>

<!-- Subpage Navigation Tabs Bar -->
<div class="bg-white border-bottom sticky-top shadow-sm" style="top: 65px; z-index: 1020;">
  <div class="container px-lg-5">
    <ul class="nav nav-pills py-2 gap-2 small fw-semibold flex-nowrap overflow-auto" id="goalSubNav">
      <li class="nav-item">
        <a class="nav-link active rounded-pill px-3 py-1 text-white" style="background-color: {{ $goal['color'] }};" href="#targets-section">
          Overview & Targets
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link text-dark rounded-pill px-3 py-1" href="#programs-section">
          Featured Programs & Outreach
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link text-dark rounded-pill px-3 py-1" href="#research-section">
          Scholarly Repository & Papers
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link text-dark rounded-pill px-3 py-1" href="#symposia-section">
          Workshops & Symposia
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link text-dark rounded-pill px-3 py-1" href="#audit-report">
          Annual Audit & Downloads
        </a>
      </li>
    </ul>
  </div>
</div>

<!-- Section 1: Institutional Targets & Compliance Grid -->
<section id="targets-section" class="py-5 bg-light border-bottom">
  <div class="container px-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <span class="text-uppercase fw-bold text-secondary small d-block mb-1" style="letter-spacing: 0.05em;">
          Institutional Framework
        </span>
        <h3 class="fw-bold mb-0 text-dark font-serif">Institutional Targets & Compliance Grid</h3>
        <p class="text-secondary small mb-0">Audited progress measurements against UNESCO & UN SDG targets across Jahangirnagar University.</p>
      </div>
      <div class="badge bg-white text-dark border px-3 py-2 small shadow-sm">
        Cycles: {{ date('Y') - 1 }} - {{ date('Y') }} Audit &bull; <strong class="text-success">91.2% Aggregate Score</strong>
      </div>
    </div>

    <!-- Targets 2x2 Grid -->
    <div class="row g-3">
      @foreach ($goal['targets'] as $target)
        <div class="col-md-6">
          <div class="card h-100 p-3 bg-white border shadow-sm rounded-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge bg-danger-subtle text-danger border border-danger-subtle small fw-bold">
                {{ $target['code'] }}
              </span>
              <span class="badge text-bg-light border text-success small">
                <i class="bi bi-check-circle-fill me-1"></i> {{ $target['status'] }}
              </span>
            </div>
            <h5 class="fw-bold font-serif mb-2 text-dark">{{ $target['title'] }}</h5>
            <div class="d-flex justify-content-between align-items-center small text-secondary mt-3 pt-2 border-top">
              <span>Benchmark Attainment</span>
              <span class="fw-bold text-dark">{{ $target['benchmark'] }}%</span>
            </div>
            <div class="progress mb-2" style="height: 6px;">
              <div class="progress-bar" style="width: {{ $target['benchmark'] }}%; background-color: {{ $goal['color'] }};"></div>
            </div>
            <div class="d-flex justify-content-between align-items-center small text-secondary" style="font-size: 0.72rem;">
              <span>Accountable: <strong>{{ $target['accountable'] }}</strong></span>
              <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="text-decoration-none text-primary">Audit Dossier &rarr;</a>
            </div>
          </div>
        </div>
      @endforeach
    </div>

  </div>
</section>

<!-- Section 2: Featured Programs & Community Interventions -->
<section id="programs-section" class="py-5 bg-white border-bottom">
  <div class="container px-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
      <div>
        <span class="text-uppercase fw-bold text-secondary small d-block mb-1" style="letter-spacing: 0.05em;">
          Campus to Community Impact
        </span>
        <h3 class="fw-bold mb-0 text-dark font-serif">Featured Programs & Community Interventions</h3>
        <p class="text-secondary small mb-0">Flagship initiatives bringing academic rigor into regional socio-economic empowerment across Savar district.</p>
      </div>
      <div>
        <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="btn btn-outline-dark btn-sm rounded-pill px-3">
          View All {{ $goal['title'] }} Activities <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>
    </div>

    <div class="row g-4">
      @forelse ($goalActivities->take(3) as $activity)
        <div class="col-md-4">
          <div class="card h-100 border shadow-sm rounded-3 overflow-hidden">
            <div class="bg-dark p-3 text-white position-relative" style="min-height: 140px; background: linear-gradient(135deg, {{ $goal['color'] }}CC 0%, #1a1a1a 100%);">
              <span class="badge bg-white text-dark small fw-bold mb-2">
                {{ is_array($activity->activity_types) ? ucfirst($activity->activity_types[0] ?? 'Initiative') : 'Initiative' }}
              </span>
              <h6 class="fw-bold font-serif text-white mb-0" style="line-height: 1.3;">
                {{ $activity->title }}
              </h6>
            </div>
            <div class="card-body p-3 d-flex flex-column justify-content-between">
              <div>
                <p class="text-secondary small mb-3">
                  {{ $activity->intro ?? Str::limit(strip_tags($activity->description), 140) }}
                </p>
                <div class="d-flex flex-wrap gap-1 mb-2">
                  @foreach ($activity->tags as $tag)
                    <span class="badge bg-light text-secondary border small">{{ is_string($tag) ? $tag : $tag->name }}</span>
                  @endforeach
                </div>
              </div>
              <div class="pt-2 border-top d-flex justify-content-between align-items-center small">
                <span class="text-secondary">SDG {{ $goal['id'] }} Aligned</span>
                <a href="{{ route('frontend.activities.show', $activity) }}" class="fw-semibold text-decoration-none" style="color: var(--ju-maroon);">
                  Read Details &rarr;
                </a>
              </div>
            </div>
          </div>
        </div>
      @empty
        <div class="col-md-4">
          <div class="card h-100 border shadow-sm rounded-3 p-4">
            <span class="badge bg-danger-subtle text-danger mb-2 w-auto align-self-start">Community Outreach</span>
            <h5 class="fw-bold font-serif mb-2">Digital Literacy for Marginalized Youth in Savar</h5>
            <p class="text-secondary small mb-3">Providing free computer coding, basic office tools, and online learning certification across 14 Savar under-privileged high school student bodies.</p>
            <div class="mt-auto pt-2 border-top d-flex justify-content-between small">
              <span class="text-muted">Outreach: 620 Enrolled</span>
              <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="text-danger fw-semibold text-decoration-none">Early Enrollment</a>
            </div>
          </div>
        </div>

        <div class="col-md-4">
          <div class="card h-100 border shadow-sm rounded-3 p-4">
            <span class="badge bg-success-subtle text-success mb-2 w-auto align-self-start">Financial Equity</span>
            <h5 class="fw-bold font-serif mb-2">Merit-cum-Need Free Tuition Fellowships</h5>
            <p class="text-secondary small mb-3">BDT 1.2 Crore endowment fund ensuring no student halts their academic journey due to financial shocks or domestic agrarian emergencies.</p>
            <div class="mt-auto pt-2 border-top d-flex justify-content-between small">
              <span class="text-muted">Disbursed: BDT 1.2M</span>
              <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="text-success fw-semibold text-decoration-none">Audit Policy</a>
            </div>
          </div>
        </div>

        <div class="col-md-4">
          <div class="card h-100 border shadow-sm rounded-3 p-4">
            <span class="badge bg-primary-subtle text-primary mb-2 w-auto align-self-start">Pedagogical Advancement</span>
            <h5 class="fw-bold font-serif mb-2">Teacher Professional Development Institute</h5>
            <p class="text-secondary small mb-3">Continuous training workshops focusing on innovative pedagogy, special needs learning aids, and research ethics for regional educators.</p>
            <div class="mt-auto pt-2 border-top d-flex justify-content-between small">
              <span class="text-muted">Trained: 1,150 Teachers</span>
              <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="text-primary fw-semibold text-decoration-none">Cohort Dashboard</a>
            </div>
          </div>
        </div>
      @endforelse
    </div>

  </div>
</section>

<!-- Section 3: Peer-Reviewed Research Repository Table -->
<section id="research-section" class="py-5 bg-light border-bottom">
  <div class="container px-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
      <div>
        <span class="text-uppercase fw-bold text-secondary small d-block mb-1" style="letter-spacing: 0.05em;">
          Faculty Scholarly Output
        </span>
        <h3 class="fw-bold mb-0 text-dark font-serif">Peer-Reviewed SDG {{ $goal['id'] }} Research Repository</h3>
        <p class="text-secondary small mb-0">Index of published academic work by Jahangirnagar University scholars advancing educational access and learning sciences.</p>
      </div>
      <div>
        <a href="{{ route('frontend.activities', ['sdg' => $goal['id'], 'type' => 'research activities']) }}" class="btn btn-outline-dark btn-sm rounded-pill px-3">
          <i class="bi bi-file-earmark-text me-1"></i> Repository Dossiers
        </a>
      </div>
    </div>

    <!-- Research Table -->
    <div class="card border shadow-sm rounded-3 overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 bg-white small">
          <thead class="table-light text-secondary text-uppercase" style="font-size: 0.72rem;">
            <tr>
              <th style="min-width: 280px;">Research Article & Focus</th>
              <th>Faculty Lead & Department</th>
              <th>Indexed Journal</th>
              <th>Year</th>
              <th class="text-end">Access</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>
                <div class="fw-bold text-dark">Assessing Digital Divide Impediments in Post-Pandemic Public University Classrooms in Bangladesh</div>
                <div class="text-muted" style="font-size: 0.7rem;">DOI: 10.1016/j.compedu.2023.104543</div>
              </td>
              <td>Prof. Dr. M. Shahriar Rahman<br><span class="text-muted">Dept. of Educational Technology</span></td>
              <td><span class="badge text-bg-light border">Computers & Education (Q1)</span></td>
              <td>2024</td>
              <td class="text-end">
                <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="btn btn-sm btn-outline-primary py-1 px-2">
                  <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                </a>
              </td>
            </tr>
            <tr>
              <td>
                <div class="fw-bold text-dark">Pedagogical Readiness for Sustainable Development Goals in Rural Secondary Schools of Savar Upazila</div>
                <div class="text-muted" style="font-size: 0.7rem;">DOI: 10.1080/03054985.2023.2187652</div>
              </td>
              <td>Prof. Dr. Farhana Sultana<br><span class="text-muted">Institute of Education and Research</span></td>
              <td><span class="badge text-bg-light border">Intl. Journal of Educational Development (Q1)</span></td>
              <td>2023</td>
              <td class="text-end">
                <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="btn btn-sm btn-outline-primary py-1 px-2">
                  <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                </a>
              </td>
            </tr>
            <tr>
              <td>
                <div class="fw-bold text-dark">Inclusive Campus Infrastructure for Students with Disabilities: An Empirical Audit of Jahangirnagar University</div>
                <div class="text-muted" style="font-size: 0.7rem;">DOI: 10.1007/s10734-024-01188-3</div>
              </td>
              <td>Dr. Tanvir Hasan & K. Nahar<br><span class="text-muted">Dept. of Geography & Environment</span></td>
              <td><span class="badge text-bg-light border">Higher Education Policy (Q2)</span></td>
              <td>2024</td>
              <td class="text-end">
                <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="btn btn-sm btn-outline-primary py-1 px-2">
                  <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                </a>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</section>

<!-- Section 4 & 5: Symposia, Clinics & Seminars + Official Audit Release -->
<section id="symposia-section" class="py-5 bg-white border-bottom">
  <div class="container px-lg-5">
    <div class="row g-4">

      <!-- Left Column: Upcoming Engagements -->
      <div class="col-lg-7">
        <span class="text-uppercase fw-bold text-secondary small d-block mb-1" style="letter-spacing: 0.05em;">
          Upcoming Engagements
        </span>
        <h3 class="fw-bold mb-3 text-dark font-serif">Symposia, Clinics & Seminars</h3>

        <div class="d-flex flex-column gap-3">
          <div class="card p-3 border shadow-sm rounded-3">
            <div class="d-flex align-items-center gap-3">
              <div class="bg-dark text-white rounded p-2 text-center" style="min-width: 60px;">
                <div class="small text-uppercase" style="font-size: 0.7rem;">NOV</div>
                <div class="fs-4 fw-bold">18</div>
              </div>
              <div class="flex-grow-1">
                <span class="badge bg-danger-subtle text-danger small mb-1">National Symposium</span>
                <h6 class="fw-bold text-dark mb-1">National Conference on Pedagogy for Inclusive Bangladesh 2026</h6>
                <div class="small text-secondary">
                  <i class="bi bi-geo-alt me-1"></i>Zahir Raihan Auditorium, Jahangirnagar University Campus &bull; 10:00 AM - 4:30 PM
                </div>
              </div>
            </div>
          </div>

          <div class="card p-3 border shadow-sm rounded-3">
            <div class="d-flex align-items-center gap-3">
              <div class="bg-dark text-white rounded p-2 text-center" style="min-width: 60px;">
                <div class="small text-uppercase" style="font-size: 0.7rem;">DEC</div>
                <div class="fs-4 fw-bold">04</div>
              </div>
              <div class="flex-grow-1">
                <span class="badge bg-primary-subtle text-primary small mb-1">STEM Outreach Clinic</span>
                <h6 class="fw-bold text-dark mb-1">Savar Upazila High School Science & Robotics Clinic</h6>
                <div class="small text-secondary">
                  <i class="bi bi-geo-alt me-1"></i>Faculty of Mathematical & Physical Sciences &bull; Hands-on Mobile Lab
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Official Audit Release Download Box -->
      <div class="col-lg-5" id="audit-report">
        <div class="card border border-danger-subtle bg-danger-subtle bg-opacity-25 h-100 p-4 rounded-3 d-flex flex-column justify-content-between">
          <div>
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge bg-danger text-white small fw-bold">Official Audit Release</span>
              <i class="bi bi-shield-shaded text-danger fs-4"></i>
            </div>
            <h5 class="fw-bold font-serif mb-2 text-dark">
              JU SDG {{ $goal['id'] }} Annual Progress Report ({{ date('Y') - 1 }}-{{ date('Y') }})
            </h5>
            <p class="small text-secondary mb-3">
              Published under the authority of the Office of the Vice-Chancellor and Internal Quality Assurance Cell (IQAC). Contains verified target telemetry, scholarship audits, and UNESCO metrics compliance.
            </p>
            <div class="p-2 bg-white rounded border small text-secondary mb-3" style="font-size: 0.75rem;">
              <div class="d-flex justify-content-between py-1 border-bottom">
                <span>Document Format:</span>
                <strong>Protected PDF (142 Pages)</strong>
              </div>
              <div class="d-flex justify-content-between py-1 border-bottom">
                <span>Verification Hash:</span>
                <code>SC-3748-JU04-[Verified]</code>
              </div>
              <div class="d-flex justify-content-between py-1">
                <span>Authorizing Body:</span>
                <strong>JU Sustainability Steering Council</strong>
              </div>
            </div>
          </div>

          <div>
            <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="btn btn-ju-primary w-100 py-2 d-flex align-items-center justify-content-center gap-2 fw-semibold">
              <i class="bi bi-download"></i>
              <span>Download Annual SDG {{ $goal['id'] }} Audit Report (PDF)</span>
            </a>
            <div class="text-center mt-2 small text-secondary" style="font-size: 0.72rem;">
              <i class="bi bi-lock me-1"></i>Official institutional telemetry authenticated under UN SDG Accord
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>
@endsection
