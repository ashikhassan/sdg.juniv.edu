@extends('frontend.layouts.app')

@section('title', 'Activities, Initiatives & Programs Explorer | Jahangirnagar University SDG Portal')

@section('content')
<!-- Page Header -->
<section class="py-5 bg-white border-bottom">
  <div class="container px-lg-5">
    <div class="row align-items-center g-4">
      <div class="col-lg-8">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb small mb-2 text-secondary">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-secondary">Home</a></li>
            <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">Initiatives & Programs Explorer</li>
          </ol>
        </nav>
        <h1 class="display-5 fw-bold text-dark mb-2 font-serif">
          Activities, Initiatives & Programs
        </h1>
        <p class="lead text-secondary fs-6 mb-0" style="max-width: 640px;">
          Filter Jahangirnagar University's published sustainable development actions dynamically across <strong>17 UN SDGs</strong>, <strong>thematic tags</strong>, and <strong>activity classifications</strong>.
        </p>
      </div>
      <div class="col-lg-4 text-lg-end">
        <div class="p-3 bg-light rounded-3 border d-inline-block text-start">
          <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle p-2 bg-success text-white">
              <i class="bi bi-collection-fill fs-4"></i>
            </div>
            <div>
              <div class="fs-4 fw-bold text-dark font-serif">{{ $totalCount }}</div>
              <small class="text-secondary">Published Activities in Registry</small>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Filter Controls Section -->
<section class="py-4 bg-light border-bottom">
  <div class="container px-lg-5">

    <!-- Search Bar & Reset Row -->
    <form method="GET" action="{{ route('frontend.activities') }}" id="filterForm" class="mb-4">
      <div class="row g-2 align-items-center mb-3">
        <div class="col-md-9">
          <div class="input-group input-group-lg shadow-sm">
            <span class="input-group-text bg-white border-end-0 text-secondary">
              <i class="bi bi-search"></i>
            </span>
            <input
              type="text"
              name="search"
              class="form-control border-start-0 ps-0"
              placeholder="Search initiatives, research keywords, authors, or topics..."
              value="{{ $search }}"
            />
            @if ($selectedSdg)
              <input type="hidden" name="sdg" value="{{ $selectedSdg }}">
            @endif
            @if ($selectedTag)
              <input type="hidden" name="tag" value="{{ $selectedTag }}">
            @endif
            @if ($selectedType)
              <input type="hidden" name="type" value="{{ $selectedType }}">
            @endif
            <button class="btn btn-ju-primary px-4 fw-semibold" type="submit">
              Search
            </button>
          </div>
        </div>
        <div class="col-md-3 text-md-end">
          @if ($selectedSdg || $selectedTag || $selectedType || $search)
            <a href="{{ route('frontend.activities') }}" class="btn btn-outline-danger w-100 py-2">
              <i class="bi bi-x-circle me-1"></i> Clear All Filters
            </a>
          @else
            <button type="submit" class="btn btn-outline-secondary w-100 py-2">
              <i class="bi bi-sliders me-1"></i> Apply Filters
            </button>
          @endif
        </div>
      </div>

      <!-- Active Filter Tags Row -->
      @if ($selectedSdg || $selectedTag || $selectedType || $search)
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3 p-2 bg-white rounded border">
          <span class="text-secondary small fw-semibold me-1"><i class="bi bi-funnel-fill text-primary"></i> Active Filters:</span>

          @if ($selectedSdg && isset($allSdgs[$selectedSdg]))
            <span class="badge text-white px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2" style="background-color: {{ $allSdgs[$selectedSdg]['color'] }}; font-size: 0.82rem;">
              <span>SDG {{ $selectedSdg }}: {{ $allSdgs[$selectedSdg]['title'] }}</span>
              <a href="{{ request()->fullUrlWithQuery(['sdg' => null]) }}" class="text-white text-decoration-none">&times;</a>
            </span>
          @endif

          @if ($selectedTag)
            <span class="badge bg-secondary text-white px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2" style="font-size: 0.82rem;">
              <span><i class="bi bi-tag-fill me-1"></i> Tag: {{ $selectedTag }}</span>
              <a href="{{ request()->fullUrlWithQuery(['tag' => null]) }}" class="text-white text-decoration-none">&times;</a>
            </span>
          @endif

          @if ($selectedType && isset($activityTypes[$selectedType]))
            <span class="badge bg-primary text-white px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2" style="font-size: 0.82rem;">
              <span><i class="bi bi-grid-fill me-1"></i> Type: {{ $activityTypes[$selectedType] }}</span>
              <a href="{{ request()->fullUrlWithQuery(['type' => null]) }}" class="text-white text-decoration-none">&times;</a>
            </span>
          @endif

          @if ($search)
            <span class="badge bg-dark text-white px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2" style="font-size: 0.82rem;">
              <span><i class="bi bi-search me-1"></i> "{{ $search }}"</span>
              <a href="{{ request()->fullUrlWithQuery(['search' => null]) }}" class="text-white text-decoration-none">&times;</a>
            </span>
          @endif
        </div>
      @endif

      <!-- Filter Tier 1: SDGs-Wise Selector -->
      <div class="card p-3 border shadow-sm rounded-3 mb-3 bg-white">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <label class="form-label fw-bold text-dark small text-uppercase mb-0 d-flex align-items-center gap-2">
            <i class="bi bi-bullseye text-danger"></i>
            <span>1. Filter by Sustainable Development Goal (SDG)</span>
          </label>
          <span class="text-muted small">Select any goal</span>
        </div>
        <div class="d-flex flex-wrap gap-2 overflow-auto py-1" style="max-height: 120px;">
          <a
            href="{{ request()->fullUrlWithQuery(['sdg' => null]) }}"
            class="badge text-decoration-none px-3 py-2 rounded-pill border {{ empty($selectedSdg) ? 'bg-dark text-white' : 'bg-light text-dark' }}"
            style="font-size: 0.78rem;"
          >
            All SDGs
          </a>
          @foreach ($allSdgs as $id => $sdg)
            @php
              $isChosen = (int)$selectedSdg === (int)$id;
              $count = $sdgCounts[$id] ?? 0;
            @endphp
            <a
              href="{{ request()->fullUrlWithQuery(['sdg' => $id]) }}"
              class="badge text-decoration-none px-3 py-2 rounded-pill d-inline-flex align-items-center gap-1 border"
              style="background-color: {{ $isChosen ? $sdg['color'] : '#ffffff' }}; color: {{ $isChosen ? '#ffffff' : '#334155' }}; border-color: {{ $isChosen ? $sdg['color'] : '#CBD5E1' }} !important; font-size: 0.78rem;"
            >
              <span class="fw-bold">SDG {{ $id }}</span>
              <span>&bull; {{ $sdg['title'] }}</span>
              @if ($count > 0)
                <span class="opacity-75">({{ $count }})</span>
              @endif
            </a>
          @endforeach
        </div>
      </div>

      <!-- Filter Tier 2: Thematic Tags-Wise Selector -->
      <div class="card p-3 border shadow-sm rounded-3 mb-3 bg-white">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <label class="form-label fw-bold text-dark small text-uppercase mb-0 d-flex align-items-center gap-2">
            <i class="bi bi-tags-fill text-primary"></i>
            <span>2. Filter by Thematic Tags</span>
          </label>
          <span class="text-muted small">Pre-filled & Custom tags</span>
        </div>
        <div class="d-flex flex-wrap gap-2 overflow-auto py-1">
          <a
            href="{{ request()->fullUrlWithQuery(['tag' => null]) }}"
            class="badge text-decoration-none px-3 py-2 rounded-pill border {{ empty($selectedTag) ? 'bg-dark text-white' : 'bg-light text-dark' }}"
            style="font-size: 0.78rem;"
          >
            All Tags
          </a>
          @foreach ($allTags as $tagObj)
            @php
              $isChosen = $selectedTag === $tagObj->name || $selectedTag === $tagObj->slug;
            @endphp
            <a
              href="{{ request()->fullUrlWithQuery(['tag' => $tagObj->name]) }}"
              class="badge text-decoration-none px-3 py-2 rounded-pill d-inline-flex align-items-center gap-1 border {{ $isChosen ? 'bg-primary text-white border-primary' : 'bg-white text-secondary' }}"
              style="font-size: 0.78rem;"
            >
              <i class="bi bi-tag-fill me-1 opacity-75"></i>
              <span>{{ $tagObj->name }}</span>
              @if ($tagObj->activities_count > 0)
                <span class="opacity-75">({{ $tagObj->activities_count }})</span>
              @endif
            </a>
          @endforeach
        </div>
      </div>

      <!-- Filter Tier 3: Event / Activity Types Selector -->
      <div class="card p-3 border shadow-sm rounded-3 bg-white">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <label class="form-label fw-bold text-dark small text-uppercase mb-0 d-flex align-items-center gap-2">
            <i class="bi bi-grid-3x3-gap-fill text-success"></i>
            <span>3. Filter by Activity / Event Type</span>
          </label>
          <span class="text-muted small">Program classifications</span>
        </div>
        <div class="d-flex flex-wrap gap-2 overflow-auto py-1">
          <a
            href="{{ request()->fullUrlWithQuery(['type' => null]) }}"
            class="badge text-decoration-none px-3 py-2 rounded-pill border {{ empty($selectedType) ? 'bg-dark text-white' : 'bg-light text-dark' }}"
            style="font-size: 0.78rem;"
          >
            All Types
          </a>
          @foreach ($activityTypes as $typeKey => $typeLabel)
            @php
              $isChosen = $selectedType === $typeKey;
              $count = $typeCounts[$typeKey] ?? 0;
            @endphp
            <a
              href="{{ request()->fullUrlWithQuery(['type' => $typeKey]) }}"
              class="badge text-decoration-none px-3 py-2 rounded-pill d-inline-flex align-items-center gap-1 border {{ $isChosen ? 'bg-success text-white border-success' : 'bg-white text-secondary' }}"
              style="font-size: 0.78rem;"
            >
              <span>{{ $typeLabel }}</span>
              @if ($count > 0)
                <span class="opacity-75">({{ $count }})</span>
              @endif
            </a>
          @endforeach
        </div>
      </div>
    </form>

  </div>
</section>

<!-- Results List Section -->
<section class="py-5 bg-white">
  <div class="container px-lg-5">

    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
      <h4 class="fw-bold mb-0 text-dark font-serif">
        Showing {{ $activities->total() }} {{ Str::plural('Result', $activities->total()) }}
      </h4>
      <div class="small text-secondary">
        Page {{ $activities->currentPage() }} of {{ $activities->lastPage() }}
      </div>
    </div>

    @if ($activities->isEmpty())
      <div class="text-center py-5 bg-light rounded-3 border p-5">
        <div class="rounded-circle bg-white shadow-sm p-4 d-inline-flex mb-3">
          <i class="bi bi-folder-x fs-1 text-secondary"></i>
        </div>
        <h4 class="fw-bold font-serif mb-2">No Activities Found</h4>
        <p class="text-secondary mb-4" style="max-width: 480px; margin: 0 auto;">
          We couldn't find any published activities matching your selected filters. Try broadening your criteria or reset the filters below.
        </p>
        <a href="{{ route('frontend.activities') }}" class="btn btn-ju-primary px-4">
          <i class="bi bi-arrow-counterclockwise me-1"></i> Reset All Filters
        </a>
      </div>
    @else
      <div class="row g-4">
        @foreach ($activities as $act)
          <div class="col-md-6 col-lg-4">
            <div class="card h-100 border shadow-sm rounded-3 overflow-hidden d-flex flex-column justify-content-between">

              <div>
                <!-- Card Header Accent -->
                <div class="p-3 border-bottom bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                  <div class="d-flex flex-wrap gap-1">
                    @if (is_array($act->sdg_goals))
                      @foreach (array_slice($act->sdg_goals, 0, 3) as $goalId)
                        @php $gInfo = $allSdgs[$goalId] ?? null; @endphp
                        @if ($gInfo)
                          <a href="{{ route('goals.show', $goalId) }}" class="badge text-white text-decoration-none" style="background-color: {{ $gInfo['color'] }}; font-size: 0.7rem;">
                            SDG {{ $goalId }}
                          </a>
                        @endif
                      @endforeach
                      @if (count($act->sdg_goals) > 3)
                        <span class="badge bg-secondary small">+{{ count($act->sdg_goals) - 3 }}</span>
                      @endif
                    @endif
                  </div>

                  @if (is_array($act->activity_types) && count($act->activity_types) > 0)
                    <span class="badge text-bg-light border text-uppercase" style="font-size: 0.68rem;">
                      {{ $activityTypes[$act->activity_types[0]] ?? $act->activity_types[0] }}
                    </span>
                  @endif
                </div>

                <!-- Body -->
                <div class="p-4">
                  <h5 class="fw-bold font-serif mb-2 text-dark" style="line-height: 1.35;">
                    <a href="{{ route('frontend.activities.show', $act) }}" class="text-dark text-decoration-none">
                      {{ $act->title }}
                    </a>
                  </h5>

                  <p class="text-secondary small mb-3">
                    {{ $act->intro ?? Str::limit(strip_tags($act->description), 130) }}
                  </p>

                  <!-- Tags -->
                  @if ($act->tags->isNotEmpty())
                    <div class="d-flex flex-wrap gap-1 mb-3">
                      @foreach ($act->tags->take(4) as $tag)
                        <span class="badge bg-secondary-subtle text-secondary-emphasis border rounded-pill" style="font-size: 0.72rem;">
                          <i class="bi bi-tag-fill me-1 opacity-75"></i>{{ is_string($tag) ? $tag : $tag->name }}
                        </span>
                      @endforeach
                    </div>
                  @endif
                </div>
              </div>

              <!-- Card Footer with Attachments & Link -->
              <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center small">
                <div>
                  @if ($act->attachments->isNotEmpty())
                    <span class="badge text-bg-white border text-secondary" title="{{ $act->attachments->count() }} Attachments Available">
                      <i class="bi bi-paperclip me-1"></i>{{ $act->attachments->count() }} {{ Str::plural('Evidence', $act->attachments->count()) }}
                    </span>
                  @else
                    <span class="text-muted" style="font-size: 0.72rem;">{{ $act->created_at->format('M Y') }}</span>
                  @endif
                </div>

                <a href="{{ route('frontend.activities.show', $act) }}" class="fw-bold text-decoration-none" style="color: var(--ju-maroon);">
                  View Dossier <i class="bi bi-arrow-right ms-1"></i>
                </a>
              </div>

            </div>
          </div>
        @endforeach
      </div>

      <!-- Pagination -->
      <div class="d-flex justify-content-center mt-5">
        {{ $activities->links() }}
      </div>
    @endif

  </div>
</section>
@endsection
