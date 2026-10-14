@extends('admin.master')

@section('title', 'Audit Trail')

@php
  $formatValue = fn ($value) => is_array($value) ? json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : (is_bool($value) ? ($value ? 'yes' : 'no') : (string) ($value ?? '—'));
@endphp

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center g-2">
        <div class="col-sm-7">
          <h1 class="mb-0 fs-3">System Audit Trail</h1>
          <p class="page-subtitle">Every sign-in, change and moderation decision, newest first.</p>
        </div>
        <div class="col-sm-5 text-sm-end">
          <a href="{{ route('audit-logs.export', array_filter($filters)) }}" class="btn btn-outline-secondary shadow-sm">
            <i class="bi bi-download me-1"></i> Export CSV
          </a>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      {{-- KPIs --}}
      <div class="row g-3 mb-4">
        @foreach ([
          ['Total events', $summary['total'], 'journal-text', 'primary'],
          ['Today', $summary['today'], 'calendar-day', 'success'],
          ['Last 7 days', $summary['week'], 'calendar-week', 'info'],
          ['Active people (7 days)', $summary['actors'], 'people', 'warning'],
        ] as [$label, $value, $icon, $tone])
          <div class="col-xl-3 col-sm-6">
            <div class="stat-card">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="stat-label">{{ $label }}</div>
                  <div class="stat-value">{{ number_format($value) }}</div>
                </div>
                <span class="stat-icon bg-{{ $tone }}-subtle text-{{ $tone }}-emphasis"><i class="bi bi-{{ $icon }}"></i></span>
              </div>
            </div>
          </div>
        @endforeach
      </div>

      {{-- Filters --}}
      <form method="GET" action="{{ route('audit-logs.index') }}" class="filter-bar mb-3">
        @if ($filters['category'])
          <input type="hidden" name="category" value="{{ $filters['category'] }}">
        @endif
        <div class="row g-2 align-items-end">
          <div class="col-lg-3">
            <label class="form-label small fw-semibold mb-1" for="search">Search</label>
            <input type="search" name="search" id="search" class="form-control" placeholder="Description, IP, name, email or record ID" value="{{ $filters['search'] }}">
          </div>
          <div class="col-sm-6 col-lg-2">
            <label class="form-label small fw-semibold mb-1" for="action">Action</label>
            <select name="action" id="action" class="form-select">
              <option value="">Any action</option>
              @foreach ($actions as $action)
                <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ (new \App\Models\AuditLog(['action' => $action]))->actionLabel() }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-sm-6 col-lg-2">
            <label class="form-label small fw-semibold mb-1" for="user_id">Person</label>
            <select name="user_id" id="user_id" class="form-select">
              <option value="">Anyone</option>
              @foreach ($users as $u)
                <option value="{{ $u->id }}" @selected((string) $filters['user_id'] === (string) $u->id)>{{ $u->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-sm-6 col-lg-2">
            <label class="form-label small fw-semibold mb-1" for="from">From</label>
            <input type="date" name="from" id="from" class="form-control" value="{{ $filters['from'] }}" max="{{ now()->toDateString() }}">
          </div>
          <div class="col-sm-6 col-lg-2">
            <label class="form-label small fw-semibold mb-1" for="to">To</label>
            <input type="date" name="to" id="to" class="form-control" value="{{ $filters['to'] }}" max="{{ now()->toDateString() }}">
          </div>
          <div class="col-lg-1 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1" title="Apply filters"><i class="bi bi-funnel"></i></button>
            @if ($hasFilters)
              <a href="{{ route('audit-logs.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
            @endif
          </div>
        </div>
      </form>

      {{-- Category chips --}}
      <div class="d-flex flex-wrap gap-2 mb-4">
        <a href="{{ route('audit-logs.index', array_filter([...$filters, 'category' => null])) }}" class="filter-chip {{ $filters['category'] === '' ? 'active' : '' }}">All</a>
        @foreach ($categories as $key => $category)
          <a href="{{ route('audit-logs.index', array_filter([...$filters, 'category' => $key])) }}" class="filter-chip {{ $filters['category'] === $key ? 'active' : '' }}">{{ $category['label'] }}</a>
        @endforeach
        <span class="ms-auto small text-secondary align-self-center">{{ number_format($logs->total()) }} {{ Str::plural('event', $logs->total()) }}</span>
      </div>

      {{-- Log list grouped by day --}}
      <div class="card card-soft">
        @forelse ($logs->getCollection()->groupBy(fn ($log) => $log->created_at->toDateString()) as $day => $dayLogs)
          <div class="px-4 py-2 bg-body-tertiary small fw-semibold text-secondary text-uppercase border-bottom" style="letter-spacing: 0.05em;">
            {{ \Illuminate\Support\Carbon::parse($day)->isToday() ? 'Today' : (\Illuminate\Support\Carbon::parse($day)->isYesterday() ? 'Yesterday' : \Illuminate\Support\Carbon::parse($day)->format('l, M d, Y')) }}
          </div>
          <ul class="media-list">
            @foreach ($dayLogs as $log)
              @php
                [$tone, $icon] = $log->actionTone();
                $subjectUrl = $log->subjectUrl($existingSubjects);
              @endphp
              <li class="align-items-start">
                <span class="stat-icon bg-{{ $tone }}-subtle text-{{ $tone }}-emphasis flex-shrink-0" style="width: 36px; height: 36px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;">
                  <i class="bi {{ $icon }}"></i>
                </span>
                <div class="flex-grow-1" style="min-width: 0;">
                  <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="fw-semibold text-body-emphasis">{{ $log->user?->name ?? 'System / guest' }}</span>
                    <span class="badge rounded-pill bg-{{ $tone }}-subtle text-{{ $tone }}-emphasis">{{ $log->actionLabel() }}</span>
                  </div>
                  <div class="small text-body mt-1">{{ $log->description }}</div>
                  <div class="media-meta mt-1 d-flex flex-wrap gap-3">
                    <span title="{{ $log->created_at->toDayDateTimeString() }}"><i class="bi bi-clock me-1"></i>{{ $log->created_at->format('h:i A') }}</span>
                    @if ($log->ip_address)
                      <span class="font-monospace"><i class="bi bi-hdd-network me-1"></i>{{ $log->ip_address }}</span>
                    @endif
                    @if ($log->subject_type)
                      @if ($subjectUrl)
                        <a href="{{ $subjectUrl }}" class="text-decoration-none"><i class="bi bi-link-45deg me-1"></i>{{ class_basename($log->subject_type) }} {{ $log->subject_id }}</a>
                      @else
                        <span><i class="bi bi-link-45deg me-1"></i>{{ class_basename($log->subject_type) }} {{ $log->subject_id }} <span class="opacity-75">(removed)</span></span>
                      @endif
                    @endif
                  </div>
                </div>
                @if ($log->properties)
                  <button type="button" class="btn btn-sm btn-light rounded-pill" data-bs-toggle="modal" data-bs-target="#logModal{{ $log->id }}" title="View details">
                    <i class="bi bi-code-square me-1"></i>Details
                  </button>
                @endif
              </li>
            @endforeach
          </ul>
        @empty
          <div class="empty-state">
            <i class="bi bi-journal-x d-block mb-2"></i>
            {{ $hasFilters ? 'No events match these filters.' : 'No events recorded yet.' }}
          </div>
        @endforelse

        @if ($logs->hasPages())
          <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-secondary">Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ number_format($logs->total()) }}</small>
            {{ $logs->links('pagination::bootstrap-5') }}
          </div>
        @endif
      </div>

      {{-- Detail modals --}}
      @foreach ($logs as $log)
        @continue(! $log->properties)
        <div class="modal fade" id="logModal{{ $log->id }}" tabindex="-1" aria-labelledby="logModalLabel{{ $log->id }}" aria-hidden="true">
          <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
              <div class="modal-header border-0">
                <h5 class="modal-title fs-6" id="logModalLabel{{ $log->id }}">
                  <i class="bi bi-journal-code me-2 text-primary"></i>{{ $log->actionLabel() }} · event #{{ $log->id }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body pt-0">
                <dl class="row small mb-3">
                  <dt class="col-sm-3 text-secondary fw-normal">When</dt>
                  <dd class="col-sm-9">{{ $log->created_at->toDayDateTimeString() }}</dd>
                  <dt class="col-sm-3 text-secondary fw-normal">Who</dt>
                  <dd class="col-sm-9">{{ $log->user?->name ?? 'System / guest' }} {{ $log->user ? '· '.$log->user->email : '' }}</dd>
                  <dt class="col-sm-3 text-secondary fw-normal">Client</dt>
                  <dd class="col-sm-9 text-break">{{ $log->ip_address ?? '—' }} · {{ Str::limit($log->user_agent, 140) ?: '—' }}</dd>
                </dl>
                <table class="table table-sm align-middle small mb-0">
                  <thead>
                    <tr><th style="width: 30%;">Field</th><th>Value</th></tr>
                  </thead>
                  <tbody>
                    @foreach ($log->properties as $key => $value)
                      <tr>
                        <td class="text-secondary">{{ Str::headline($key) }}</td>
                        <td class="font-monospace text-break">{{ $formatValue($value) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      @endforeach

    </div>
  </div>
</main>
@endsection
