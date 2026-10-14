@extends('admin.master')

@section('title', 'Activities / Programs')

@php
  $hasFilters = $search !== '' || $selectedType !== '' || $selectedSdg || $onlyMine;
  $statusChips = [
    '' => ['All', $totalCount],
    'publish' => [$statuses['publish'], $statusCounts->get('publish', 0)],
    'pending' => [$statuses['pending'], $statusCounts->get('pending', 0)],
    'under review' => [$statuses['under review'], $statusCounts->get('under review', 0)],
    'need connection' => [$statuses['need connection'], $statusCounts->get('need connection', 0)],
    'reject' => [$statuses['reject'], $statusCounts->get('reject', 0)],
  ];
@endphp

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center g-2">
        <div class="col-sm-7">
          <h1 class="mb-0 fs-3">{{ $onlyMine ? 'My Activities / Programs' : 'Activities / Programs' }}</h1>
          <p class="page-subtitle">{{ $activities->total() }} {{ Str::plural('result', $activities->total()) }}{{ $hasFilters || $selectedStatus ? ' matching your filters' : '' }}</p>
        </div>
        <div class="col-sm-5 text-sm-end">
          <a href="{{ route('activities.create') }}" class="btn btn-primary shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> Add Activity / Program
          </a>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
          <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          <strong>Please fix the errors below:</strong>
          <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      {{-- Filters --}}
      <form method="GET" action="{{ route('activities.index') }}" class="filter-bar mb-3">
        @if ($selectedStatus !== '')
          <input type="hidden" name="status" value="{{ $selectedStatus }}">
        @endif
        @if ($onlyMine)
          <input type="hidden" name="mine" value="1">
        @endif
        <div class="row g-2 align-items-center">
          <div class="col-lg-4">
            <div class="input-group">
              <span class="input-group-text bg-transparent"><i class="bi bi-search"></i></span>
              <input type="search" name="search" class="form-control" placeholder="Search title, summary, tag, author or ID…" value="{{ $search }}" aria-label="Search activities">
            </div>
          </div>
          <div class="col-sm-6 col-lg-3">
            <select name="type" class="form-select" onchange="this.form.submit()" aria-label="Filter by activity type">
              <option value="">All activity types</option>
              @foreach ($activityTypes as $key => $label)
                <option value="{{ $key }}" @selected($selectedType === $key)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-sm-6 col-lg-3">
            <select name="sdg" class="form-select" onchange="this.form.submit()" aria-label="Filter by SDG goal">
              <option value="">All SDG goals</option>
              @foreach ($allSdgs as $sdgItem)
                <option value="{{ $sdgItem['id'] }}" @selected((int) $selectedSdg === (int) $sdgItem['id'])>SDG {{ $sdgItem['id'] }} · {{ $sdgItem['title'] }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-lg-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Apply</button>
            @if ($hasFilters || $selectedStatus !== '')
              <a href="{{ route('activities.index') }}" class="btn btn-light" title="Clear all filters"><i class="bi bi-x-lg"></i></a>
            @endif
          </div>
        </div>
      </form>

      {{-- Status chips --}}
      <div class="d-flex flex-wrap gap-2 mb-4">
        @foreach ($statusChips as $code => [$label, $count])
          <a
            href="{{ route('activities.index', array_filter(['status' => $code ?: null, 'search' => $search ?: null, 'type' => $selectedType ?: null, 'sdg' => $selectedSdg, 'mine' => $onlyMine ? 1 : null])) }}"
            class="filter-chip {{ $selectedStatus === $code ? 'active' : '' }}"
          >
            {{ $label }} <span class="count">{{ $count }}</span>
          </a>
        @endforeach
        <a
          href="{{ route('activities.index', array_filter(['mine' => $onlyMine ? null : 1, 'status' => $selectedStatus ?: null])) }}"
          class="filter-chip ms-sm-auto {{ $onlyMine ? 'active' : '' }}"
        >
          <i class="bi bi-person"></i> Only mine
        </a>
      </div>

      {{-- Activity cards --}}
      @if ($activities->isEmpty())
        <div class="card card-soft">
          <div class="empty-state">
            <i class="bi bi-calendar-x d-block mb-3"></i>
            <h5 class="text-body">No activities found</h5>
            <p class="small mb-3">{{ $hasFilters || $selectedStatus ? 'Try removing some filters.' : 'Start by recording your first activity with evidence.' }}</p>
            <a href="{{ route('activities.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Activity</a>
          </div>
        </div>
      @else
        <div class="row g-4">
          @foreach ($activities as $activity)
            @php
              $cover = $activity->coverImage();
              $goals = $activity->sdgGoalsDetails();
              $accent = $goals[0]['color'] ?? '#6c757d';
              $evidenceCount = $activity->attachments->count();
            @endphp
            <div class="col-md-6 col-xxl-4">
              <article class="activity-card">
                <a href="{{ route('activities.show', $activity) }}" class="activity-cover d-block" tabindex="-1" aria-hidden="true">
                  @if ($cover)
                    <img src="{{ $cover->targetUrl() }}" alt="" loading="lazy">
                  @else
                    <div class="cover-placeholder" style="background: linear-gradient(135deg, {{ $accent }} 0%, color-mix(in srgb, {{ $accent }} 65%, #0b1324) 100%);">
                      <i class="bi {{ $goals[0]['icon'] ?? 'bi-globe2' }}"></i>
                    </div>
                  @endif
                  <span class="status-pill {{ $activity->statusPillClass() }}">{{ $statuses[$activity->status] ?? ucfirst($activity->status) }}</span>
                  <span class="activity-id">{{ $activity->id }}</span>
                </a>

                <div class="card-body">
                  @if ($goals)
                    <div class="d-flex flex-wrap gap-1">
                      @foreach ($goals as $sdg)
                        <a href="{{ route('activities.index', ['sdg' => $sdg['id']]) }}" class="sdg-dot" style="background: {{ $sdg['color'] }};" title="{{ $sdg['full_title'] }}">{{ $sdg['id'] }}</a>
                      @endforeach
                    </div>
                  @endif

                  <a href="{{ route('activities.show', $activity) }}" class="activity-title">{{ $activity->title }}</a>
                  <p class="activity-summary">{{ $activity->summary(200) }}</p>

                  @if (is_array($activity->activity_types) && $activity->activity_types)
                    <div class="d-flex flex-wrap gap-1">
                      @foreach ($activity->activity_types as $typeKey)
                        <span class="type-chip">{{ $activityTypes[$typeKey] ?? ucfirst($typeKey) }}</span>
                      @endforeach
                    </div>
                  @endif

                  @if ($activity->moderation_comment && ! $activity->isPublished())
                    <div class="moderation-note">
                      <i class="bi bi-chat-left-dots me-1"></i>{{ Str::limit($activity->moderation_comment, 90) }}
                    </div>
                  @endif

                  <div class="d-flex align-items-center gap-2 mt-auto pt-1">
                    <span class="avatar-initials">{{ $activity->user?->initials() ?? '?' }}</span>
                    <div class="media-meta lh-sm">
                      <div class="fw-semibold text-body">{{ $activity->user?->name ?? 'Unknown' }}</div>
                      {{ $activity->created_at->format('M d, Y') }}
                    </div>
                    <div class="ms-auto d-flex gap-2 media-meta">
                      <span title="Evidence attachments"><i class="bi bi-paperclip"></i> {{ $evidenceCount }}</span>
                      @if ($activity->moderationHistories->isNotEmpty())
                        <button type="button" class="btn btn-link p-0 media-meta text-decoration-none" data-bs-toggle="modal" data-bs-target="#noteHistoryModal{{ $activity->id }}" title="Review history">
                          <i class="bi bi-chat-square-text"></i> {{ $activity->moderationHistories->count() }}
                        </button>
                      @endif
                    </div>
                  </div>
                </div>

                <div class="card-footer d-flex align-items-center gap-2">
                  <a href="{{ route('activities.show', $activity) }}" class="btn btn-sm btn-light flex-grow-1">
                    <i class="bi bi-eye me-1"></i> View
                  </a>
                  @if (auth()->user()->canModerate())
                    <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#moderateModal{{ $activity->id }}" title="Review activity">
                      <i class="bi bi-shield-check"></i>
                    </button>
                  @endif
                  @if ($activity->isEditableBy(auth()->user()))
                    <a href="{{ route('activities.edit', $activity) }}" class="btn btn-sm btn-outline-primary" title="Edit activity">
                      <i class="bi bi-pencil"></i>
                    </a>
                  @endif
                  @if ($activity->isDeletableBy(auth()->user()))
                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal{{ $activity->id }}" title="Delete activity">
                      <i class="bi bi-trash"></i>
                    </button>
                  @endif
                </div>
              </article>

              @include('admin.activity.partials.card-modals', ['activity' => $activity])
            </div>
          @endforeach
        </div>

        @if ($activities->hasPages())
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">
            <small class="text-secondary">Showing {{ $activities->firstItem() }}–{{ $activities->lastItem() }} of {{ $activities->total() }}</small>
            {{ $activities->links('pagination::bootstrap-5') }}
          </div>
        @endif
      @endif

    </div>
  </div>
</main>
@endsection
