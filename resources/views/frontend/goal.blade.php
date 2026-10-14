@extends('frontend.layouts.app')

@section('title', "SDG {$goal['id']}: {$goal['title']} | Jahangirnagar University SDG Portal")
@section('meta_description', "{$goal['statement']} {$goalActivities->count()} published Jahangirnagar University ".Str::plural('activity', $goalActivities->count())." aligned with SDG {$goal['id']}.")

@php
  $sections = [
    'programs' => ['Programmes & outreach', 'Community engagement, training and workshops.', $programs, 'bi-people'],
    'research' => ['Research', 'Studies, field work and research activities.', $papers, 'bi-journal-text'],
    'events' => ['Seminars & events', 'Symposiums, seminars, conferences and fairs.', $events, 'bi-calendar-event'],
  ];
@endphp

@section('content')
{{-- Hero --}}
<section class="goal-hero" style="--goal: {{ $goal['color'] }};">
  <i class="bi {{ $goal['icon'] }} bg-icon" aria-hidden="true"></i>
  <div class="container position-relative">
    <nav aria-label="breadcrumb" class="mb-4">
      <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-white text-opacity-75">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('home') }}#goals" class="text-white text-opacity-75">The 17 goals</a></li>
        <li class="breadcrumb-item active text-white" aria-current="page">SDG {{ $goal['id'] }}</li>
      </ol>
    </nav>

    <div class="d-flex flex-column flex-md-row align-items-md-center gap-4">
      <div class="goal-badge flex-shrink-0">
        <span class="num">{{ $goal['id'] }}</span>
        <i class="bi {{ $goal['icon'] }} fs-4"></i>
      </div>
      <div>
        <span class="text-uppercase fw-semibold small text-white text-opacity-75" style="letter-spacing: 0.1em;">SDG {{ $goal['id'] }}</span>
        <h1 class="display-5 fw-bold mb-2">{{ $goal['title'] }}</h1>
        <p class="fs-5 text-white text-opacity-75 mb-0" style="max-width: 720px;">{{ $goal['statement'] }}</p>
      </div>
    </div>

    <div class="row g-3 mt-4">
      @foreach ([
        ['Published activities', $goalActivities->count()],
        ['Research', $papers->count()],
        ['Programmes & outreach', $programs->count()],
        ['Evidence files & links', $evidenceCount],
      ] as [$label, $value])
        <div class="col-6 col-md-3">
          <div class="rounded-4 p-3" style="background: rgba(255,255,255,0.12);">
            <div class="fs-2 fw-bold font-serif lh-1">{{ $value }}</div>
            <div class="small text-white text-opacity-75 mt-1">{{ $label }}</div>
          </div>
        </div>
      @endforeach
    </div>

    <div class="d-flex flex-wrap gap-2 mt-4">
      <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="btn btn-light fw-semibold"><i class="bi bi-funnel me-1"></i> All SDG {{ $goal['id'] }} activities</a>
      <a href="{{ $goal['url'] }}" target="_blank" rel="noopener" class="btn btn-outline-light"><i class="bi bi-box-arrow-up-right me-1"></i> About this goal</a>
    </div>
  </div>
</section>

@if ($goalActivities->isNotEmpty())
  <nav class="goal-subnav" aria-label="Sections on this page">
    <div class="container">
      <ul class="nav flex-nowrap overflow-auto py-1">
        <li class="nav-item"><a class="nav-link" href="#latest">Latest</a></li>
        @foreach ($sections as $key => [$label, $help, $items])
          @if ($items->isNotEmpty())
            <li class="nav-item"><a class="nav-link" href="#{{ $key }}">{{ $label }} <span class="text-secondary">({{ $items->count() }})</span></a></li>
          @endif
        @endforeach
      </ul>
    </div>
  </nav>
@endif

<section id="latest" class="section" style="scroll-margin-top: 130px;">
  <div class="container">
    @if ($goalActivities->isEmpty())
      <div class="empty-panel">
        <i class="bi bi-hourglass d-block mb-2" style="color: {{ $goal['color'] }};"></i>
        <h2 class="h4 text-body">No activities for SDG {{ $goal['id'] }} yet</h2>
        <p class="mb-3">Activities aligned with {{ $goal['title'] }} will appear here once published.</p>
        <a href="{{ route('frontend.activities') }}" class="btn btn-ju-outline btn-sm">Browse all activities</a>
      </div>
    @else
      <div class="row g-5">
        <div class="col-lg-8">
          <span class="eyebrow" style="color: {{ $goal['color'] }};">Latest</span>
          <h2 class="section-title mb-4">Recent work on {{ $goal['title'] }}</h2>
          <div class="row g-4">
            @foreach ($goalActivities->take(4) as $activity)
              <div class="col-md-6">
                @include('frontend.partials.story-card', ['activity' => $activity])
              </div>
            @endforeach
          </div>
        </div>

        <aside class="col-lg-4">
          @if ($pairedGoals->isNotEmpty())
            <div class="panel mb-4">
              <div class="panel-title">Often paired with</div>
              <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                @foreach ($pairedGoals as $pairedId => $count)
                  @php($paired = $allSdgs[$pairedId] ?? null)
                  @continue(! $paired)
                  <li>
                    <a href="{{ route('goals.show', $pairedId) }}" class="d-flex align-items-center gap-2 text-decoration-none text-reset">
                      <span class="goal-dot" style="background: {{ $paired['color'] }};">{{ $pairedId }}</span>
                      <span class="flex-grow-1 small fw-semibold">{{ $paired['title'] }}</span>
                      <span class="small text-secondary">{{ $count }}</span>
                    </a>
                  </li>
                @endforeach
              </ul>
            </div>
          @endif

          <div class="panel">
            <div class="panel-title">About SDG {{ $goal['id'] }}</div>
            <p class="small mb-2">{{ $goal['statement'] }}</p>
            <a href="{{ $goal['url'] }}" target="_blank" rel="noopener" class="small fw-semibold text-decoration-none">Read more <i class="bi bi-box-arrow-up-right"></i></a>
          </div>
        </aside>
      </div>
    @endif
  </div>
</section>

@foreach ($sections as $key => [$label, $help, $items, $icon])
  @continue($items->isEmpty())
  <section id="{{ $key }}" class="section-sm {{ $loop->odd ? 'bg-white border-top border-bottom' : '' }}" style="scroll-margin-top: 130px;">
    <div class="container">
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <div>
          <h2 class="h3 fw-bold mb-1"><i class="bi {{ $icon }} me-2" style="color: {{ $goal['color'] }};"></i>{{ $label }}</h2>
          <p class="text-secondary mb-0 small">{{ $help }}</p>
        </div>
        @if ($items->count() > 6)
          <a href="{{ route('frontend.activities', ['sdg' => $goal['id']]) }}" class="small fw-semibold text-decoration-none">See all {{ $items->count() }} <i class="bi bi-arrow-right"></i></a>
        @endif
      </div>
      <div class="list-group list-group-flush rounded-4 border overflow-hidden bg-white">
        @foreach ($items->take(6) as $activity)
          <a href="{{ route('frontend.activities.show', $activity) }}" class="list-group-item list-group-item-action d-flex gap-3 align-items-start py-3">
            <span class="text-secondary small text-nowrap pt-1" style="width: 90px;">{{ $activity->publishedAt()->format('M Y') }}</span>
            <span class="flex-grow-1" style="min-width: 0;">
              <span class="d-block fw-semibold font-serif fs-6">{{ $activity->title }}</span>
              <span class="d-block small text-secondary text-truncate">{{ $activity->summary(160) }}</span>
            </span>
            @if ($activity->attachments->isNotEmpty())
              <span class="small text-secondary text-nowrap" title="Evidence attached"><i class="bi bi-paperclip"></i> {{ $activity->attachments->count() }}</span>
            @endif
          </a>
        @endforeach
      </div>
    </div>
  </section>
@endforeach

{{-- Previous / next goal --}}
<section class="section-sm border-top">
  <div class="container d-flex justify-content-between gap-3">
    @if ($previousGoal)
      <a href="{{ route('goals.show', $previousGoal['id']) }}" class="panel text-decoration-none text-reset d-flex align-items-center gap-3 flex-fill" style="max-width: 420px;">
        <i class="bi bi-arrow-left"></i>
        <span class="goal-dot" style="background: {{ $previousGoal['color'] }};">{{ $previousGoal['id'] }}</span>
        <span class="small fw-semibold">{{ $previousGoal['title'] }}</span>
      </a>
    @else
      <span></span>
    @endif
    @if ($nextGoal)
      <a href="{{ route('goals.show', $nextGoal['id']) }}" class="panel text-decoration-none text-reset d-flex align-items-center justify-content-end gap-3 flex-fill text-end" style="max-width: 420px;">
        <span class="small fw-semibold">{{ $nextGoal['title'] }}</span>
        <span class="goal-dot" style="background: {{ $nextGoal['color'] }};">{{ $nextGoal['id'] }}</span>
        <i class="bi bi-arrow-right"></i>
      </a>
    @endif
  </div>
</section>
@endsection
