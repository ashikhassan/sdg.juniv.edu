@extends('admin.master')

@section('title', 'Dashboard')

@php
  $publicationRate = $totalActivities > 0 ? round(($publishedActivities / $totalActivities) * 100) : 0;
  $hour = now()->hour;
  $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
@endphp

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center g-2">
        <div class="col-sm-7">
          <h1 class="mb-0 fs-3">SDG Sustainability Dashboard</h1>
          <p class="page-subtitle">Activities, SDG alignment and moderation at a glance.</p>
        </div>
        <div class="col-sm-5">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      {{-- Welcome banner --}}
      <div class="welcome-banner mb-4">
        <div class="welcome-wheel" aria-hidden="true"></div>
        <div class="row align-items-center g-3 position-relative">
          <div class="col-lg-8">
            <h2>{{ $greeting }}, {{ Str::before(auth()->user()->name, ' ') }}</h2>
            <p>
              @if ($canModerate && $pendingActivities > 0)
                {{ $pendingActivities }} {{ Str::plural('submission', $pendingActivities) }} waiting for review.
                {{ $publishedThisMonth }} published this month.
              @else
                {{ $publishedThisMonth }} {{ Str::plural('activity', $publishedThisMonth) }} published this month across {{ $sdgCovered }} of 17 goals.
              @endif
            </p>
          </div>
          <div class="col-lg-4 d-flex flex-wrap gap-2 justify-content-lg-end">
            <a href="{{ route('activities.create') }}" class="btn btn-light btn-sm shadow-sm">
              <i class="bi bi-plus-lg me-1"></i> New Activity
            </a>
            @if ($canModerate && $pendingActivities > 0)
              <a href="{{ route('activities.index', ['status' => 'pending']) }}" class="btn btn-outline-light btn-sm">
                <i class="bi bi-inbox me-1"></i> Review queue
              </a>
            @endif
            @if ($isAdmin)
              <a href="{{ route('newsletters.create') }}" class="btn btn-outline-light btn-sm">
                <i class="bi bi-newspaper me-1"></i> Newsletter
              </a>
            @endif
          </div>
        </div>
      </div>

      {{-- KPI widgets --}}
      <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
          <a href="{{ route('activities.index') }}" class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="stat-label">{{ $canModerate ? 'Total Activities' : 'Visible Activities' }}</div>
                <div class="stat-value">{{ number_format($totalActivities) }}</div>
              </div>
              <span class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-collection"></i></span>
            </div>
            <div class="stat-meta"><i class="bi bi-paperclip me-1"></i>{{ number_format($totalAttachments) }} evidence files &amp; links</div>
          </a>
        </div>

        <div class="col-xl-3 col-sm-6">
          <a href="{{ route('activities.index', ['status' => 'publish']) }}" class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="stat-label">Published</div>
                <div class="stat-value">{{ number_format($publishedActivities) }}</div>
              </div>
              <span class="stat-icon bg-success-subtle text-success"><i class="bi bi-patch-check"></i></span>
            </div>
            <div>
              <div class="d-flex justify-content-between stat-meta mb-1">
                <span>Publication rate</span><span class="fw-semibold text-success">{{ $publicationRate }}%</span>
              </div>
              <div class="progress"><div class="progress-bar bg-success" style="width: {{ $publicationRate }}%"></div></div>
            </div>
          </a>
        </div>

        <div class="col-xl-3 col-sm-6">
          <a href="{{ route('activities.index', ['status' => 'pending']) }}" class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <div class="stat-label">Awaiting Review</div>
                <div class="stat-value">{{ number_format($pendingActivities) }}</div>
              </div>
              <span class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i></span>
            </div>
            <div class="stat-meta">
              @if ($actionNeededActivities > 0)
                <span class="text-danger-emphasis"><i class="bi bi-exclamation-circle me-1"></i>{{ $actionNeededActivities }} need revision or rejected</span>
              @else
                <i class="bi bi-check2-circle me-1"></i>No items need revision
              @endif
            </div>
          </a>
        </div>

        <div class="col-xl-3 col-sm-6">
          @if ($userStats)
            <a href="{{ route('users.index') }}" class="stat-card">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="stat-label">Contributors</div>
                  <div class="stat-value">{{ number_format($userStats['total']) }}</div>
                </div>
                <span class="stat-icon bg-info-subtle text-info-emphasis"><i class="bi bi-people"></i></span>
              </div>
              <div class="stat-meta">
                {{ $userStats['active'] }} active
                @if ($userStats['pending'] > 0)
                  · <span class="text-warning-emphasis fw-semibold">{{ $userStats['pending'] }} awaiting approval</span>
                @endif
              </div>
            </a>
          @else
            <div class="stat-card">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="stat-label">SDG Coverage</div>
                  <div class="stat-value">{{ $sdgCovered }}<span class="fs-6 text-secondary fw-semibold"> / 17</span></div>
                </div>
                <span class="stat-icon bg-info-subtle text-info-emphasis"><i class="bi bi-bullseye"></i></span>
              </div>
              <div class="progress"><div class="progress-bar bg-info" style="width: {{ round($sdgCovered / 17 * 100) }}%"></div></div>
            </div>
          @endif
        </div>
      </div>

      {{-- Trend + status --}}
      <div class="row g-4 mb-4">
        <div class="col-lg-8">
          <div class="card card-soft h-100">
            <div class="card-header d-flex justify-content-between align-items-start">
              <div>
                <h5 class="card-title">Activity Trend</h5>
                <div class="card-subtitle">Submitted vs published over the last 12 months</div>
              </div>
            </div>
            <div class="card-body">
              <div class="position-relative" style="height: 280px;">
                <canvas id="trendChart" aria-label="Monthly submitted and published activities" role="img"></canvas>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card card-soft h-100">
            <div class="card-header">
              <h5 class="card-title">Moderation Status</h5>
              <div class="card-subtitle">Where every submission stands</div>
            </div>
            <div class="card-body d-flex flex-column">
              <div class="position-relative mx-auto" style="height: 190px; width: 190px;">
                <canvas id="statusChart" aria-label="Activities by moderation status" role="img"></canvas>
                <div class="position-absolute top-50 start-50 translate-middle text-center">
                  <div class="fs-3 fw-bold lh-1">{{ $publicationRate }}%</div>
                  <div class="small text-secondary">published</div>
                </div>
              </div>
              <ul class="list-unstyled small mt-3 mb-0">
                @foreach ([
                  ['Published', $publishedActivities, 'success', 'publish'],
                  ['Pending / Under review', $pendingActivities, 'warning', 'pending'],
                  ['Needs revision / Rejected', $actionNeededActivities, 'danger', 'need connection'],
                ] as [$label, $count, $color, $filter])
                  <li class="d-flex justify-content-between align-items-center py-1">
                    <a href="{{ route('activities.index', ['status' => $filter]) }}" class="text-decoration-none text-body">
                      <i class="bi bi-circle-fill text-{{ $color }} me-2" style="font-size: 0.55rem;"></i>{{ $label }}
                    </a>
                    <span class="fw-semibold">{{ $count }}</span>
                  </li>
                @endforeach
              </ul>
            </div>
          </div>
        </div>
      </div>

      {{-- SDG goal tiles --}}
      <div class="card card-soft mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
          <div>
            <h5 class="card-title">Goals Coverage</h5>
            <div class="card-subtitle">Activities aligned to each UN Sustainable Development Goal. Click a goal to filter.</div>
          </div>
          <span class="badge rounded-pill bg-success-subtle text-success-emphasis px-3 py-2">
            {{ $sdgCovered }} of 17 goals active
          </span>
        </div>
        <div class="card-body">
          <div class="sdg-tile-grid">
            @foreach ($sdgBreakdown as $id => $sdg)
              <a
                href="{{ route('activities.index', ['sdg' => $id]) }}"
                class="sdg-tile {{ $sdg['total_activities'] === 0 ? 'is-empty' : '' }}"
                style="--tile-color: {{ $sdg['color'] }};"
                title="{{ $sdg['full_title'] }} — {{ $sdg['published_activities'] }} published"
              >
                <span class="sdg-count">{{ $sdg['total_activities'] }}</span>
                <span class="sdg-number">{{ $id }}</span>
                <span class="sdg-name">{{ $sdg['title'] }}</span>
                <i class="bi {{ $sdg['icon'] }}" aria-hidden="true"></i>
              </a>
            @endforeach
          </div>
        </div>
      </div>

      <div class="row g-4">
        {{-- Recent activities --}}
        <div class="col-lg-7">
          <div class="card card-soft h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
              <div>
                <h5 class="card-title">Recent Activities</h5>
                <div class="card-subtitle">Latest submissions and updates</div>
              </div>
              <a href="{{ route('activities.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">View all</a>
            </div>
            <div class="card-body p-0 pt-2">
              <ul class="media-list">
                @forelse ($recentUniversityActivities as $activityItem)
                  @php($cover = $activityItem->coverImage())
                  <li>
                    @if ($cover)
                      <img src="{{ $cover->targetUrl() }}" class="media-thumb" alt="" loading="lazy">
                    @else
                      <span class="media-thumb placeholder-thumb"><i class="bi bi-image"></i></span>
                    @endif
                    <div class="flex-grow-1 min-w-0" style="min-width: 0;">
                      <a href="{{ route('activities.show', $activityItem) }}" class="media-title">{{ $activityItem->title }}</a>
                      <div class="media-meta d-flex flex-wrap align-items-center gap-2 mt-1">
                        <span>{{ $activityItem->user?->name ?? 'Unknown' }} · {{ $activityItem->created_at->diffForHumans() }}</span>
                        <span class="d-inline-flex gap-1">
                          @foreach (array_slice($activityItem->sdgGoalsDetails(), 0, 4) as $sdg)
                            <span class="sdg-dot" style="background: {{ $sdg['color'] }}; width: 18px; height: 18px; font-size: 0.6rem;" title="{{ $sdg['full_title'] }}">{{ $sdg['id'] }}</span>
                          @endforeach
                        </span>
                      </div>
                    </div>
                    <span class="status-pill {{ $activityItem->statusPillClass() }}">{{ $statuses[$activityItem->status] ?? $activityItem->status }}</span>
                  </li>
                @empty
                  <li class="empty-state d-block">
                    <i class="bi bi-calendar-plus d-block mb-2"></i>
                    No activities yet. <a href="{{ route('activities.create') }}">Add the first one</a>.
                  </li>
                @endforelse
              </ul>
            </div>
          </div>
        </div>

        <div class="col-lg-5 d-flex flex-column gap-4">
          {{-- Moderation queue (moderators) / my submissions (contributors) --}}
          <div class="card card-soft">
            @if ($canModerate)
              <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                  <h5 class="card-title">Review Queue</h5>
                  <div class="card-subtitle">Oldest waiting submissions first</div>
                </div>
                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis px-3 py-2">{{ $pendingActivities }} waiting</span>
              </div>
              <div class="card-body p-0 pt-2">
                <ul class="media-list">
                  @forelse ($moderationQueue as $queued)
                    <li>
                      <span class="avatar-initials avatar-lg">{{ $queued->user?->initials() ?? '?' }}</span>
                      <div class="flex-grow-1" style="min-width: 0;">
                        <a href="{{ route('activities.show', $queued) }}" class="media-title">{{ $queued->title }}</a>
                        <div class="media-meta">{{ $queued->user?->name ?? 'Unknown' }} · waiting {{ $queued->created_at->diffForHumans(null, true) }}</div>
                      </div>
                      <a href="{{ route('activities.show', $queued) }}" class="btn btn-sm btn-outline-warning rounded-pill px-3">Review</a>
                    </li>
                  @empty
                    <li class="empty-state d-block py-4">
                      <i class="bi bi-check2-all d-block mb-2 text-success"></i>
                      All caught up — nothing to review.
                    </li>
                  @endforelse
                </ul>
              </div>
            @else
              <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                  <h5 class="card-title">My Submissions</h5>
                  <div class="card-subtitle">Track the status of your activities</div>
                </div>
                <a href="{{ route('activities.index', ['mine' => 1]) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">All mine</a>
              </div>
              <div class="card-body p-0 pt-2">
                <ul class="media-list">
                  @forelse ($myActivities as $mine)
                    <li>
                      <div class="flex-grow-1" style="min-width: 0;">
                        <a href="{{ route('activities.show', $mine) }}" class="media-title">{{ $mine->title }}</a>
                        <div class="media-meta">Updated {{ $mine->updated_at->diffForHumans() }}</div>
                      </div>
                      <span class="status-pill {{ $mine->statusPillClass() }}">{{ $statuses[$mine->status] ?? $mine->status }}</span>
                    </li>
                  @empty
                    <li class="empty-state d-block py-4">
                      <i class="bi bi-journal-plus d-block mb-2"></i>
                      You haven't submitted anything yet.
                    </li>
                  @endforelse
                </ul>
              </div>
            @endif
          </div>

          {{-- Top tags --}}
          @if ($topTags->isNotEmpty())
            <div class="card card-soft">
              <div class="card-header">
                <h5 class="card-title">Popular Themes</h5>
                <div class="card-subtitle">Most used tags on published activities</div>
              </div>
              <div class="card-body d-flex flex-wrap gap-2">
                @foreach ($topTags as $tag)
                  <a href="{{ route('activities.index', ['search' => $tag->name]) }}" class="filter-chip">
                    <i class="bi bi-hash"></i>{{ $tag->name }}<span class="count">{{ $tag->activities_count }}</span>
                  </a>
                @endforeach
              </div>
            </div>
          @endif

          {{-- Audit trail (moderators) --}}
          @if ($canModerate)
            <div class="card card-soft">
              <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                  <h5 class="card-title">Recent Audit Events</h5>
                  <div class="card-subtitle">Who did what, most recent first</div>
                </div>
                <a href="{{ route('audit-logs.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Full log</a>
              </div>
              <ul class="mini-timeline mt-2">
                @forelse ($recentActivities as $log)
                  <li style="--dot-color: var(--bs-{{ Str::contains($log->action, 'deleted') ? 'danger' : (Str::contains($log->action, ['moderated', 'status']) ? 'warning' : 'primary') }});">
                    <div class="small"><strong>{{ $log->user?->name ?? 'System' }}</strong> <span class="text-secondary">{{ Str::limit($log->description, 70) }}</span></div>
                    <div class="media-meta">{{ $log->created_at->diffForHumans() }}</div>
                  </li>
                @empty
                  <li class="text-secondary small">No audit events yet.</li>
                @endforelse
              </ul>
            </div>
          @endif

          @if ($latestNewsletter)
            <a href="{{ route('newsletters.pdf', $latestNewsletter) }}" target="_blank" class="stat-card flex-row align-items-center">
              <span class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-file-earmark-pdf"></i></span>
              <div>
                <div class="stat-label">Latest Newsletter</div>
                <div class="fw-semibold">{{ $latestNewsletter->month->format('F Y') }}</div>
              </div>
              <i class="bi bi-arrow-up-right ms-auto text-secondary"></i>
            </a>
          @endif
        </div>
      </div>

    </div>
  </div>
</main>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    if (!window.Chart) {
      return;
    }
    const theme = window.lteChartTheme;
    const trend = @json($trend);

    new Chart(document.getElementById('trendChart'), {
      type: 'line',
      data: {
        labels: trend.labels,
        datasets: [
          {
            label: 'Submitted',
            data: trend.submitted,
            borderColor: '#0d6efd',
            backgroundColor: theme ? theme.areaFill('#0d6efd', 0.25) : 'rgba(13,110,253,0.1)',
            fill: true,
            cubicInterpolationMode: 'monotone',
          },
          {
            label: 'Published',
            data: trend.published,
            borderColor: '#198754',
            backgroundColor: theme ? theme.areaFill('#198754', 0.2) : 'rgba(25,135,84,0.1)',
            fill: true,
            cubicInterpolationMode: 'monotone',
          },
        ],
      },
      options: {
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
      },
    });

    new Chart(document.getElementById('statusChart'), {
      type: 'doughnut',
      data: {
        labels: ['Published', 'Pending / Under review', 'Needs revision / Rejected'],
        datasets: [{
          data: [{{ $publishedActivities }}, {{ $pendingActivities }}, {{ $actionNeededActivities }}],
          backgroundColor: ['#20c997', '#ffc107', '#f06548'],
        }],
      },
      options: {
        cutout: '72%',
        plugins: { legend: { display: false } },
      },
    });
  });
</script>
@endpush
