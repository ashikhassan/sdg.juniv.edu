@extends('frontend.layouts.app')

@section('title', "{$activity->title} | Jahangirnagar University SDG Portal")

@section('content')
<!-- Breadcrumbs -->
<div class="bg-light py-2 border-bottom">
  <div class="container px-lg-5">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-0 text-secondary">
        <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-secondary">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('frontend.activities') }}" class="text-decoration-none text-secondary">Initiatives & Programs</a></li>
        <li class="breadcrumb-item active text-dark fw-semibold text-truncate" aria-current="page" style="max-width: 420px;">{{ $activity->title }}</li>
      </ol>
    </nav>
  </div>
</div>

<!-- Main Content Area -->
<section class="py-5 bg-white">
  <div class="container px-lg-5">
    <div class="row g-5">

      <!-- Left Column: Activity Core Details -->
      <div class="col-lg-8">

        <!-- Title & Meta -->
        <h1 class="display-6 fw-bold text-dark font-serif mb-3" style="line-height: 1.25;">
          {{ $activity->title }}
        </h1>

        <div class="d-flex flex-wrap align-items-center gap-3 text-secondary small mb-4 pb-3 border-bottom">
          <span><i class="bi bi-calendar3 me-1"></i>Published {{ $activity->created_at->format('F d, Y') }}</span>
          <span>&bull;</span>
          <span><i class="bi bi-building me-1"></i>Jahangirnagar University</span>
          @if ($activity->user)
            <span>&bull;</span>
            <span><i class="bi bi-person me-1"></i>Submitted by {{ $activity->user->name }}</span>
          @endif
        </div>

        <!-- Intro Highlight Lead -->
        @if ($activity->intro)
          <div class="p-3 mb-4 rounded bg-light border-start border-4 border-danger lead fs-6 text-dark" style="background-color: #FAF5F5 !important; line-height: 1.7;">
            {{ $activity->intro }}
          </div>
        @endif

        <!-- Description (Render Rich Text HTML) -->
        <div class="article-content text-dark mb-5" style="line-height: 1.8; font-size: 1.02rem;">
          {!! \App\Support\HtmlSanitizer::clean($activity->description) !!}
        </div>

        <!-- Evidence & Attachments Verification Box -->
        <div class="card border shadow-sm rounded-3 p-4 bg-light mb-5">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <h5 class="fw-bold font-serif mb-0 text-dark">
                <i class="bi bi-shield-check text-success me-2"></i>Verified Evidence & Documentation
              </h5>
              <small class="text-secondary">Official institutional attachments associated with this initiative.</small>
            </div>
            <span class="badge bg-secondary-subtle text-secondary">
              {{ $activity->attachments->count() }} {{ Str::plural('Document', $activity->attachments->count()) }}
            </span>
          </div>

          @if ($activity->attachments->isNotEmpty())
            <div class="row g-3">
              @foreach ($activity->attachments as $att)
                <div class="col-md-6">
                  <div class="card h-100 p-3 bg-white border shadow-none rounded-3">
                    <div class="d-flex align-items-start gap-3">
                      <div class="p-2 rounded bg-light text-primary">
                        <i class="bi {{ $att->iconClass() }} fs-3"></i>
                      </div>
                      <div class="flex-grow-1 overflow-hidden">
                        <span class="badge text-bg-light border text-uppercase mb-1" style="font-size: 0.68rem;">
                          {{ $att->type }}
                        </span>
                        <h6 class="fw-bold mb-1 text-truncate" title="{{ $att->title ?? $att->file_name ?? $att->url }}">
                          {{ $att->title ?? $att->file_name ?? 'Document File' }}
                        </h6>
                        @if ($att->isLink())
                          <a href="{{ $att->url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success py-1 px-2 mt-1">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Open Web Link
                          </a>
                        @else
                          <a href="{{ $att->targetUrl() }}" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2 mt-1">
                            <i class="bi bi-download me-1"></i> Download File ({{ $att->formattedSize() }})
                          </a>
                        @endif
                      </div>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          @else
            <div class="text-muted small">
              No standalone files attached. Verification confirmed via institutional audit registry.
            </div>
          @endif
        </div>

        <div class="d-flex justify-content-between align-items-center pt-3 border-top">
          <a href="{{ route('frontend.activities') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Explorer
          </a>
          <button type="button" class="btn btn-outline-dark btn-sm" onclick="navigator.clipboard.writeText(window.location.href); alert('Link copied to clipboard!');">
            <i class="bi bi-share me-1"></i> Share Initiative
          </button>
        </div>

      </div>

      <!-- Right Column: Alignments, Tags & Related -->
      <div class="col-lg-4">

        <!-- SDG Alignment Card -->
        <div class="card border shadow-sm rounded-3 p-4 mb-4 bg-white">
          <h6 class="fw-bold text-uppercase text-secondary small mb-3">
            <i class="bi bi-bullseye text-danger me-1"></i> UN SDG Alignment
          </h6>

          @if (!empty($activity->sdg_goals))
            <div class="d-flex flex-column gap-2 mb-3">
              @foreach ($activity->sdgGoalsDetails() as $sdg)
                <a href="{{ route('goals.show', $sdg['id']) }}" class="card p-2 border text-decoration-none shadow-none" style="border-left: 4px solid {{ $sdg['color'] }} !important;">
                  <div class="d-flex align-items-center gap-2">
                    <span class="badge text-white" style="background-color: {{ $sdg['color'] }}; font-size: 0.75rem;">
                      SDG {{ $sdg['id'] }}
                    </span>
                    <strong class="text-dark small">{{ $sdg['name'] }}</strong>
                  </div>
                </a>
              @endforeach
            </div>
          @else
            <p class="small text-muted mb-0">Cross-cutting multi-goal alignment.</p>
          @endif
        </div>

        <!-- Thematic Tags Card -->
        @if ($activity->tags->isNotEmpty())
          <div class="card border shadow-sm rounded-3 p-4 mb-4 bg-white">
            <h6 class="fw-bold text-uppercase text-secondary small mb-3">
              <i class="bi bi-tags text-primary me-1"></i> Thematic Tags
            </h6>
            <div class="d-flex flex-wrap gap-2">
              @foreach ($activity->tags as $tag)
                <a href="{{ route('frontend.activities', ['tag' => is_string($tag) ? $tag : $tag->name]) }}" class="badge bg-secondary-subtle text-secondary-emphasis border text-decoration-none px-3 py-2 rounded-pill small">
                  <i class="bi bi-tag-fill me-1"></i> {{ is_string($tag) ? $tag : $tag->name }}
                </a>
              @endforeach
            </div>
          </div>
        @endif

        <!-- Classifications -->
        <div class="card border shadow-sm rounded-3 p-4 mb-4 bg-white">
          <h6 class="fw-bold text-uppercase text-secondary small mb-2">
            <i class="bi bi-grid text-success me-1"></i> Classification
          </h6>
          <div class="d-flex flex-wrap gap-1">
            @if (is_array($activity->activity_types))
              @foreach ($activity->activity_types as $typeKey)
                <span class="badge text-bg-light border text-uppercase">
                  {{ $activityTypes[$typeKey] ?? ucfirst($typeKey) }}
                </span>
              @endforeach
            @endif
          </div>
        </div>

        <!-- Related Activities -->
        @if ($relatedActivities->isNotEmpty())
          <div class="card border shadow-sm rounded-3 p-4 bg-white">
            <h6 class="fw-bold text-uppercase text-secondary small mb-3">
              Related Initiatives
            </h6>
            <div class="d-flex flex-column gap-3">
              @foreach ($relatedActivities as $rel)
                <div class="pb-2 border-bottom">
                  <h6 class="fw-bold mb-1 font-serif small">
                    <a href="{{ route('frontend.activities.show', $rel) }}" class="text-dark text-decoration-none">
                      {{ $rel->title }}
                    </a>
                  </h6>
                  <span class="text-muted" style="font-size: 0.72rem;">{{ $rel->created_at->format('M d, Y') }}</span>
                </div>
              @endforeach
            </div>
          </div>
        @endif

      </div>

    </div>
  </div>
</section>
@endsection
