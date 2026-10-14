@extends('frontend.layouts.app')

@php
  $goals = $activity->sdgGoalsDetails();
  $accent = $goals[0]['color'] ?? '#7a0019';
  $evidence = $activity->attachments->reject(fn ($att) => $cover && $att->is($cover));
@endphp

@section('title', "{$activity->title} | Jahangirnagar University SDG Portal")
@section('meta_description', $activity->summary(200))
@section('meta_type', 'article')
@if ($cover)
  @section('meta_image', url($cover->targetUrl()))
@endif

@section('content')
<header class="article-hero" style="background: linear-gradient(135deg, {{ $accent }} 0%, color-mix(in srgb, {{ $accent }} 55%, #0b1324) 100%);">
  <div class="container py-5">
    <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-white text-opacity-75">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('frontend.activities') }}" class="text-white text-opacity-75">Activities</a></li>
        <li class="breadcrumb-item active text-white text-truncate" aria-current="page" style="max-width: 380px;">{{ $activity->title }}</li>
      </ol>
    </nav>
    @if ($goals)
      <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach ($goals as $sdg)
          <a href="{{ route('goals.show', $sdg['id']) }}" class="badge rounded-pill text-white text-decoration-none px-3 py-2" style="background: {{ $sdg['color'] }};">SDG {{ $sdg['id'] }} · {{ $sdg['title'] }}</a>
        @endforeach
      </div>
    @endif
    <h1 class="mb-3" style="max-width: 900px;">{{ $activity->title }}</h1>
    <div class="d-flex flex-wrap gap-3 small text-white text-opacity-75">
      <span><i class="bi bi-calendar3 me-1"></i><time datetime="{{ $activity->publishedAt()->toDateString() }}">{{ $activity->publishedAt()->format('F d, Y') }}</time></span>
      @if ($activity->user)
        <span><i class="bi bi-person me-1"></i>{{ $activity->user->name }}</span>
      @endif
      @if (is_array($activity->activity_types) && $activity->activity_types)
        <span><i class="bi bi-grid me-1"></i>{{ collect($activity->activity_types)->map(fn ($type) => $activityTypes[$type] ?? ucfirst($type))->join(', ') }}</span>
      @endif
    </div>
  </div>
</header>

<section class="section-sm">
  <div class="container">
    <div class="row g-5">
      <article class="col-lg-8">
        @if ($activity->intro)
          <p class="lead-intro mb-4">{{ $activity->intro }}</p>
        @endif

        @if ($cover)
          <figure class="mb-4">
            <img src="{{ $cover->targetUrl() }}" alt="{{ $cover->title ?? $activity->title }}" class="img-fluid rounded-4 w-100" style="max-height: 460px; object-fit: cover;">
          </figure>
        @endif

        <div class="article-content">
          {!! \App\Support\HtmlSanitizer::clean($activity->description) !!}
        </div>

        <div class="panel mt-5" id="evidence">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0"><i class="bi bi-patch-check me-2 text-success"></i>Evidence</h2>
            <span class="small text-secondary">{{ $evidence->count() }} {{ Str::plural('item', $evidence->count()) }}</span>
          </div>
          @if ($evidence->isEmpty())
            <p class="small text-secondary mb-0">No additional documents or links were attached to this activity.</p>
          @else
            <div class="row g-3">
              @foreach ($evidence as $att)
                <div class="col-md-6">
                  <a href="{{ $att->targetUrl() }}" target="_blank" rel="noopener noreferrer" class="d-flex align-items-center gap-3 p-3 rounded-3 border text-decoration-none text-reset h-100">
                    <span class="rounded-3 bg-body-tertiary d-inline-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden" style="width: 48px; height: 48px;">
                      @if ($att->isImage() && $att->file_path)
                        <img src="{{ $att->targetUrl() }}" alt="" loading="lazy" class="w-100 h-100" style="object-fit: cover;">
                      @else
                        <i class="bi {{ $att->iconClass() }} fs-4"></i>
                      @endif
                    </span>
                    <span style="min-width: 0;">
                      <span class="d-block fw-semibold small text-truncate">{{ $att->title ?? $att->file_name ?? 'Document' }}</span>
                      <span class="d-block small text-secondary">
                        @if ($att->isLink())
                          {{ parse_url($att->url, PHP_URL_HOST) }} <i class="bi bi-box-arrow-up-right"></i>
                        @else
                          {{ strtoupper($att->type) }}{{ $att->formattedSize() ? ' · '.$att->formattedSize() : '' }} <i class="bi bi-download"></i>
                        @endif
                      </span>
                    </span>
                  </a>
                </div>
              @endforeach
            </div>
          @endif
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
          <a href="{{ route('frontend.activities') }}" class="btn btn-ju-outline btn-sm"><i class="bi bi-arrow-left me-1"></i> All activities</a>
          <button type="button" class="btn btn-ju-outline btn-sm" id="shareButton" data-title="{{ $activity->title }}">
            <i class="bi bi-share me-1"></i> <span>Share</span>
          </button>
        </div>
      </article>

      <aside class="col-lg-4">
        <div class="position-sticky" style="top: 90px;">
          @if ($goals)
            <div class="panel mb-4">
              <div class="panel-title">Contributes to</div>
              <div class="d-flex flex-column gap-2">
                @foreach ($goals as $sdg)
                  <a href="{{ route('goals.show', $sdg['id']) }}" class="d-flex align-items-center gap-2 p-2 rounded-3 text-decoration-none text-white" style="background: {{ $sdg['color'] }};">
                    <span class="fw-bold font-serif fs-5 lh-1" style="width: 28px;">{{ $sdg['id'] }}</span>
                    <span class="small fw-semibold">{{ $sdg['title'] }}</span>
                    <i class="bi {{ $sdg['icon'] }} ms-auto opacity-75"></i>
                  </a>
                @endforeach
              </div>
            </div>
          @endif

          @if ($activity->tags->isNotEmpty())
            <div class="panel mb-4">
              <div class="panel-title">Themes</div>
              <div class="d-flex flex-wrap gap-2">
                @foreach ($activity->tags as $tag)
                  <a href="{{ route('frontend.activities', ['tag' => $tag->name]) }}" class="tag-chip">#{{ $tag->name }}</a>
                @endforeach
              </div>
            </div>
          @endif

          @if ($relatedActivities->isNotEmpty())
            <div class="panel">
              <div class="panel-title">Related activities</div>
              <div class="d-flex flex-column gap-3">
                @foreach ($relatedActivities as $related)
                  @php($relatedCover = $related->coverImage())
                  <a href="{{ route('frontend.activities.show', $related) }}" class="d-flex gap-3 text-decoration-none text-reset">
                    @if ($relatedCover)
                      <img src="{{ $relatedCover->targetUrl() }}" alt="" loading="lazy" class="rounded-3 flex-shrink-0" style="width: 72px; height: 52px; object-fit: cover;">
                    @endif
                    <span style="min-width: 0;">
                      <span class="d-block fw-semibold small font-serif lh-sm">{{ $related->title }}</span>
                      <span class="d-block small text-secondary mt-1">{{ $related->publishedAt()->format('M d, Y') }}</span>
                    </span>
                  </a>
                @endforeach
              </div>
            </div>
          @endif
        </div>
      </aside>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script>
  document.getElementById('shareButton')?.addEventListener('click', async function () {
    const label = this.querySelector('span');
    const data = { title: this.dataset.title, url: window.location.href };
    try {
      if (navigator.share) {
        await navigator.share(data);
        return;
      }
      await navigator.clipboard.writeText(data.url);
      label.textContent = 'Link copied';
      setTimeout(() => { label.textContent = 'Share'; }, 2000);
    } catch (e) {
      // User cancelled the share sheet; nothing to do.
    }
  });
</script>
@endpush
