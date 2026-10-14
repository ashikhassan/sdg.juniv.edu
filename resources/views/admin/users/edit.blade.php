@extends('admin.master')

@section('title', 'Edit User')

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="form-shell d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div class="d-flex align-items-center gap-3">
          <span class="avatar-initials" style="width: 48px; height: 48px; font-size: 1rem;">{{ $user->initials() }}</span>
          <div>
            <h1 class="mb-0 fs-3">{{ $user->name }}</h1>
            <p class="page-subtitle">{{ $user->email }} · joined {{ $user->created_at->format('M d, Y') }}</p>
          </div>
        </div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit</li>
          </ol>
        </nav>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <div class="form-shell">
        <div class="row g-4">
          <div class="col-lg-8">
            @include('admin.users.partials.form')
          </div>

          <div class="col-lg-4">
            <div class="card card-soft mb-4">
              <div class="card-header">
                <h5 class="card-title">Account overview</h5>
              </div>
              <div class="card-body">
                <dl class="row small mb-0">
                  <dt class="col-6 text-secondary fw-normal">Status</dt>
                  <dd class="col-6 text-end"><span class="status-pill {{ $user->statusPillClass() }}">{{ $statuses[$user->status] ?? $user->status }}</span></dd>
                  <dt class="col-6 text-secondary fw-normal">Last sign-in</dt>
                  <dd class="col-6 text-end">{{ $lastLogin?->created_at->diffForHumans() ?? 'Never' }}</dd>
                  <dt class="col-6 text-secondary fw-normal">Activities</dt>
                  <dd class="col-6 text-end fw-semibold">
                    @if ($user->activities_count > 0)
                      <a href="{{ route('activities.index', ['search' => $user->name]) }}" class="text-decoration-none">{{ $user->activities_count }}</a>
                    @else
                      0
                    @endif
                  </dd>
                </dl>
                @if ($activityStatusCounts->isNotEmpty())
                  <div class="d-flex flex-wrap gap-1 mt-2">
                    @foreach ($activityStatusCounts as $status => $count)
                      <span class="status-pill status-{{ Str::slug($status) }}">{{ \App\Models\Activity::STATUSES[$status] ?? $status }} · {{ $count }}</span>
                    @endforeach
                  </div>
                @endif
              </div>
            </div>

            <div class="card card-soft">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">Recent actions</h5>
                <a href="{{ route('audit-logs.index', ['user_id' => $user->id]) }}" class="small text-decoration-none">All</a>
              </div>
              <ul class="mini-timeline mt-2">
                @forelse ($recentLogs as $log)
                  <li>
                    <div class="small">{{ Str::limit($log->description, 80) }}</div>
                    <div class="media-meta">{{ $log->created_at->diffForHumans() }}</div>
                  </li>
                @empty
                  <li class="small text-secondary">No recorded actions yet.</li>
                @endforelse
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
@endsection
