@extends('frontend.layouts.app')

@php
  $heading = $selectedType === 'research activities' ? 'Research' : ($selectedSdg ? 'SDG '.$selectedSdg.': '.$allSdgs[$selectedSdg]['title'] : 'Activities & Programmes');
  $filterUrl = fn (array $changes) => route('frontend.activities', array_filter(array_merge([
    'sdg' => $selectedSdg, 'type' => $selectedType, 'tag' => $selectedTag, 'search' => $search, 'sort' => $sort !== 'newest' ? $sort : null,
  ], $changes), fn ($value) => $value !== null && $value !== ''));
@endphp

@section('title', "{$heading} | Jahangirnagar University SDG Portal")
@section('meta_description', "Browse {$totalCount} published Jahangirnagar University ".Str::plural('activity', $totalCount).' by SDG goal, theme and type.')

@section('content')
<section class="bg-white border-bottom py-5">
  <div class="container">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item active" aria-current="page">Activities</li>
      </ol>
    </nav>
    <h1 class="display-6 fw-bold mb-2">{{ $heading }}</h1>
    <p class="text-secondary mb-4" style="max-width: 640px;">
      {{ number_format($totalCount) }} published {{ Str::plural('activity', $totalCount) }} from across Jahangirnagar University. Filter by goal, theme or type.
    </p>

    <form method="GET" action="{{ route('frontend.activities') }}" role="search" class="d-flex gap-2" style="max-width: 720px;">
      @foreach (['sdg' => $selectedSdg, 'type' => $selectedType, 'tag' => $selectedTag, 'sort' => $sort !== 'newest' ? $sort : null] as $name => $value)
        @if ($value)
          <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endif
      @endforeach
      <label for="activitySearch" class="visually-hidden">Search activities</label>
      <div class="input-group input-group-lg">
        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
        <input type="search" id="activitySearch" name="search" class="form-control" placeholder="Search titles, summaries and themes…" value="{{ $search }}" maxlength="100">
      </div>
      <button class="btn btn-ju px-4" type="submit">Search</button>
    </form>
  </div>
</section>

<section class="section-sm">
  <div class="container">
    <div class="row g-4">
      {{-- Filters --}}
      <aside class="col-lg-3" aria-label="Filters">
        <button class="btn btn-ju-outline w-100 d-lg-none mb-3" type="button" data-bs-toggle="collapse" data-bs-target="#filterPanel" aria-expanded="false" aria-controls="filterPanel">
          <i class="bi bi-sliders me-1"></i> Filters
        </button>
        <div class="collapse d-lg-block" id="filterPanel">
          <div class="panel mb-3">
            <div class="panel-title">Goal</div>
            <div class="d-flex flex-column gap-1" style="max-height: 360px; overflow-y: auto;">
              <a href="{{ $filterUrl(['sdg' => null]) }}" class="d-flex justify-content-between align-items-center px-2 py-1 rounded text-decoration-none {{ $selectedSdg ? 'text-reset' : 'bg-body-tertiary fw-semibold text-reset' }}">
                <span>All goals</span><span class="small text-secondary">{{ $totalCount }}</span>
              </a>
              @foreach ($allSdgs as $id => $sdg)
                @php($count = $sdgCounts[$id] ?? 0)
                <a href="{{ $filterUrl(['sdg' => $id]) }}" class="d-flex align-items-center gap-2 px-2 py-1 rounded text-decoration-none text-reset {{ (int) $selectedSdg === $id ? 'bg-body-tertiary fw-semibold' : '' }} {{ $count === 0 ? 'opacity-50' : '' }}">
                  <span class="goal-dot" style="background: {{ $sdg['color'] }}; min-width: 22px; height: 22px; font-size: 0.65rem;">{{ $id }}</span>
                  <span class="flex-grow-1 small">{{ $sdg['title'] }}</span>
                  <span class="small text-secondary">{{ $count }}</span>
                </a>
              @endforeach
            </div>
          </div>

          <div class="panel mb-3">
            <div class="panel-title">Type</div>
            <div class="d-flex flex-column gap-1">
              <a href="{{ $filterUrl(['type' => null]) }}" class="d-flex justify-content-between px-2 py-1 rounded text-decoration-none text-reset {{ $selectedType ? '' : 'bg-body-tertiary fw-semibold' }}">
                <span class="small">All types</span>
              </a>
              @foreach ($activityTypes as $key => $label)
                @php($count = $typeCounts[$key] ?? 0)
                <a href="{{ $filterUrl(['type' => $key]) }}" class="d-flex justify-content-between px-2 py-1 rounded text-decoration-none text-reset {{ $selectedType === $key ? 'bg-body-tertiary fw-semibold' : '' }} {{ $count === 0 ? 'opacity-50' : '' }}">
                  <span class="small">{{ $label }}</span><span class="small text-secondary">{{ $count }}</span>
                </a>
              @endforeach
            </div>
          </div>

          @if ($allTags->isNotEmpty())
            <div class="panel">
              <div class="panel-title">Theme</div>
              <div class="d-flex flex-wrap gap-2">
                @foreach ($allTags as $tag)
                  @php($isChosen = $selectedTag === $tag->name || $selectedTag === $tag->slug)
                  <a href="{{ $filterUrl(['tag' => $isChosen ? null : $tag->name]) }}" class="pill-filter {{ $isChosen ? 'active' : '' }}" @if ($isChosen) aria-current="true" @endif>
                    #{{ $tag->name }} <span class="count">{{ $tag->activities_count }}</span>
                  </a>
                @endforeach
              </div>
            </div>
          @endif
        </div>
      </aside>

      {{-- Results --}}
      <div class="col-lg-9">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="fw-semibold">{{ number_format($activities->total()) }} {{ Str::plural('result', $activities->total()) }}</span>
            @if ($selectedSdg)
              <a href="{{ $filterUrl(['sdg' => null]) }}" class="pill-filter" style="background: {{ $allSdgs[$selectedSdg]['color'] }}; border-color: {{ $allSdgs[$selectedSdg]['color'] }}; color: #fff;" aria-label="Remove goal filter">SDG {{ $selectedSdg }} <i class="bi bi-x"></i></a>
            @endif
            @if ($selectedType)
              <a href="{{ $filterUrl(['type' => null]) }}" class="pill-filter active" aria-label="Remove type filter">{{ $activityTypes[$selectedType] }} <i class="bi bi-x"></i></a>
            @endif
            @if ($selectedTag)
              <a href="{{ $filterUrl(['tag' => null]) }}" class="pill-filter active" aria-label="Remove theme filter">#{{ $selectedTag }} <i class="bi bi-x"></i></a>
            @endif
            @if ($search)
              <a href="{{ $filterUrl(['search' => null]) }}" class="pill-filter active" aria-label="Remove search">“{{ $search }}” <i class="bi bi-x"></i></a>
            @endif
            @if ($hasFilters)
              <a href="{{ route('frontend.activities') }}" class="small text-decoration-none">Clear all</a>
            @endif
          </div>
          <form method="GET" action="{{ route('frontend.activities') }}" class="d-flex align-items-center gap-2">
            @foreach (['sdg' => $selectedSdg, 'type' => $selectedType, 'tag' => $selectedTag, 'search' => $search] as $name => $value)
              @if ($value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
              @endif
            @endforeach
            <label for="sort" class="small text-secondary text-nowrap">Sort by</label>
            <select id="sort" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
              @foreach ($sorts as $key => $label)
                <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
              @endforeach
            </select>
            <noscript><button class="btn btn-sm btn-ju-outline">Apply</button></noscript>
          </form>
        </div>

        @if ($activities->isEmpty())
          <div class="empty-panel">
            <i class="bi bi-search d-block mb-2"></i>
            <h2 class="h5 text-body">No activities match these filters</h2>
            <p class="mb-3">Try removing a filter or searching for something broader.</p>
            <a href="{{ route('frontend.activities') }}" class="btn btn-ju btn-sm">Clear all filters</a>
          </div>
        @else
          <div class="row g-4">
            @foreach ($activities as $activity)
              <div class="col-md-6 col-xl-4">
                @include('frontend.partials.story-card', ['activity' => $activity])
              </div>
            @endforeach
          </div>

          @if ($activities->hasPages())
            <div class="d-flex justify-content-center mt-5">
              {{ $activities->links('pagination::bootstrap-5') }}
            </div>
          @endif
        @endif
      </div>
    </div>
  </div>
</section>
@endsection
