@extends('admin.master')

@section('title', 'SDG Analytics Dashboard')

@section('main')
<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3 fw-bold">
            <i class="bi bi-speedometer2 text-primary me-2"></i>SDG Sustainability Dashboard
          </h1>
          <p class="text-secondary small mb-0">Overview of university activities, SDG alignments, moderation queue, and user metrics.</p>
        </div>
        <div class="col-sm-6">
          <div class="d-flex justify-content-sm-end align-items-center gap-2 mt-2 mt-sm-0">
            <a href="{{ route('activities.create') }}" class="btn btn-primary btn-sm shadow-sm">
              <i class="bi bi-plus-lg me-1"></i> Add Activity
            </a>
            @if (auth()->check() && auth()->user()->isAdmin())
              <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary btn-sm shadow-sm" title="AI Settings">
                <i class="bi bi-gear-fill me-1"></i> AI Settings
              </a>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
  <!--end::App Content Header-->

  <!--begin::App Content-->
  <div class="app-content">
    <div class="container-fluid">

      <!-- 1. Key Metric Summary Cards -->
      <div class="row g-3 mb-4">
        <!-- Total Activities -->
        <div class="col-lg-3 col-sm-6">
          <div class="small-box text-bg-primary shadow-sm rounded-3">
            <div class="inner">
              <h3 class="fw-bold">{{ $totalActivities }}</h3>
              <p class="mb-0 fw-medium">Total Activities Recorded</p>
              <small class="opacity-75">{{ $publishedActivities }} Published &bull; {{ $totalActivities - $publishedActivities }} In Queue</small>
            </div>
            <div class="small-box-icon">
              <i class="bi bi-calendar-event"></i>
            </div>
            <a href="{{ route('activities.index') }}" class="small-box-footer link-light link-underline-opacity-0">
              View All Activities <i class="bi bi-arrow-right-circle ms-1"></i>
            </a>
          </div>
        </div>

        <!-- Pending Moderation -->
        <div class="col-lg-3 col-sm-6">
          <div class="small-box text-bg-warning shadow-sm rounded-3">
            <div class="inner">
              <h3 class="fw-bold text-dark">{{ $pendingActivities }}</h3>
              <p class="mb-0 fw-medium text-dark">Pending & Under Review</p>
              <small class="text-dark opacity-75">
                {{ $actionNeededActivities }} Needs Revision or Rejected
              </small>
            </div>
            <div class="small-box-icon">
              <i class="bi bi-hourglass-split"></i>
            </div>
            <a href="{{ route('activities.index', ['status' => 'pending']) }}" class="small-box-footer link-dark link-underline-opacity-0">
              Review Queue <i class="bi bi-arrow-right-circle ms-1"></i>
            </a>
          </div>
        </div>

        <!-- Users Metric -->
        <div class="col-lg-3 col-sm-6">
          <div class="small-box text-bg-success shadow-sm rounded-3">
            <div class="inner">
              <h3 class="fw-bold">{{ $totalUsers }}</h3>
              <p class="mb-0 fw-medium">Registered Users</p>
              <small class="opacity-75">{{ $activeUsers }} Active &bull; {{ $pendingUsers }} Pending Approval</small>
            </div>
            <div class="small-box-icon">
              <i class="bi bi-people-fill"></i>
            </div>
            <a href="{{ route('users.index') }}" class="small-box-footer link-light link-underline-opacity-0">
              Manage Users <i class="bi bi-arrow-right-circle ms-1"></i>
            </a>
          </div>
        </div>

        <!-- Evidence & Attachments -->
        <div class="col-lg-3 col-sm-6">
          <div class="small-box text-bg-info shadow-sm rounded-3">
            <div class="inner text-white">
              <h3 class="fw-bold">{{ $totalAttachments }}</h3>
              <p class="mb-0 fw-medium">Evidence & Attachments</p>
              <small class="opacity-75">Verified Documents, Images & Links</small>
            </div>
            <div class="small-box-icon text-white">
              <i class="bi bi-file-earmark-check"></i>
            </div>
            <a href="{{ route('activities.index') }}" class="small-box-footer link-light link-underline-opacity-0">
              Explore Evidence <i class="bi bi-arrow-right-circle ms-1"></i>
            </a>
          </div>
        </div>
      </div>

      <!-- 2. Charts Row: SDG Distribution & Moderation Status -->
      <div class="row g-4 mb-4">
        <!-- SDG 1-17 Distribution Chart -->
        <div class="col-lg-8">
          <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
              <div>
                <h5 class="card-title mb-0 fw-bold">
                  <i class="bi bi-bar-chart-fill text-primary me-2"></i>SDG Goals Alignment Frequency
                </h5>
                <small class="text-secondary">Number of activities aligned across each of the 17 UN Sustainable Development Goals.</small>
              </div>
              <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                17 Goals Tracked
              </span>
            </div>
            <div class="card-body">
              <div class="position-relative" style="height: 320px;">
                <canvas id="sdgDistributionChart"></canvas>
              </div>
            </div>
            <div class="card-footer bg-light small text-secondary py-2 d-flex justify-content-between">
              <span><i class="bi bi-info-circle me-1"></i>Click any bar or item below to filter activities by that goal.</span>
              <span>Updated in real time</span>
            </div>
          </div>
        </div>

        <!-- Moderation Health & AI Status -->
        <div class="col-lg-4">
          <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
              <h5 class="card-title mb-0 fw-bold">
                <i class="bi bi-pie-chart-fill text-success me-2"></i>Activity Moderation Status
              </h5>
              <small class="text-secondary">Workflow progress of all submitted activities.</small>
            </div>
            <div class="card-body d-flex flex-column justify-content-between">
              <div class="position-relative mb-3" style="height: 220px;">
                <canvas id="moderationPieChart"></canvas>
              </div>

              <!-- Quick Workflow Progress Summary -->
              <div class="border rounded p-3 bg-light">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="small fw-semibold">Publication Rate</span>
                  <span class="small fw-bold text-success">
                    {{ $totalActivities > 0 ? round(($publishedActivities / $totalActivities) * 100, 1) : 0 }}%
                  </span>
                </div>
                <div class="progress" style="height: 8px;">
                  <div
                    class="progress-bar bg-success"
                    role="progressbar"
                    style="width: {{ $totalActivities > 0 ? ($publishedActivities / $totalActivities) * 100 : 0 }}%"
                  ></div>
                </div>

                <hr class="my-2">

                <div class="d-flex justify-content-between align-items-center small text-secondary">
                  <span>AI Model Integration:</span>
                  <span class="badge bg-secondary-subtle text-secondary border">
                    <i class="bi bi-stars text-warning me-1"></i>Active
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- 3. SDG Goal-Wise Breakdown Matrix & Visual List -->
      <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h5 class="card-title mb-0 fw-bold">
              <i class="bi bi-grid-3x3-gap-fill text-primary me-2"></i>UN Sustainable Development Goals (SDG 1 – 17) Breakdown
            </h5>
            <small class="text-secondary">Detailed alignment metrics with official resource links and quick activity filtering.</small>
          </div>
          <span class="badge text-bg-light border text-secondary">
            Total Activity Tags: {{ array_sum(array_column($sdgBreakdown, 'total_activities')) }}
          </span>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 90px;" class="text-center">Goal</th>
                  <th>Title & Description</th>
                  <th style="width: 140px;" class="text-center">Total Activities</th>
                  <th style="width: 140px;" class="text-center">Published</th>
                  <th style="width: 200px;">Progress Share</th>
                  <th style="width: 120px;" class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($sdgBreakdown as $id => $sdg)
                  @php
                    $percentage = $totalActivities > 0 ? round(($sdg['total_activities'] / $totalActivities) * 100, 1) : 0;
                  @endphp
                  <tr>
                    <td class="text-center">
                      <span
                        class="badge text-white fw-bold px-2 py-1 shadow-sm"
                        style="background-color: {{ $sdg['color'] }}; font-size: 0.8rem;"
                      >
                        SDG {{ $id }}
                      </span>
                    </td>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <div>
                          <a
                            href="{{ $sdg['url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="fw-semibold text-decoration-none text-dark d-inline-flex align-items-center gap-1"
                          >
                            <span>{{ $sdg['title'] }}: {{ $sdg['name'] }}</span>
                            <i class="bi bi-box-arrow-up-right text-muted small" style="font-size: 0.72rem;"></i>
                          </a>
                        </div>
                      </div>
                    </td>
                    <td class="text-center">
                      <span class="badge {{ ($sdg['total_activities'] ?? $sdg['total_events'] ?? 0) > 0 ? 'bg-primary' : 'bg-light text-muted border' }} fs-6">
                        {{ $sdg['total_activities'] ?? $sdg['total_events'] ?? 0 }}
                      </span>
                    </td>
                    <td class="text-center">
                      <span class="badge {{ ($sdg['published_activities'] ?? $sdg['published_events'] ?? 0) > 0 ? 'bg-success' : 'bg-light text-muted border' }} fs-6">
                        {{ $sdg['published_activities'] ?? $sdg['published_events'] ?? 0 }}
                      </span>
                    </td>
                    <td>
                      <div class="d-flex align-items-center gap-2">
                        <div class="progress flex-grow-1" style="height: 6px;">
                          <div
                            class="progress-bar"
                            role="progressbar"
                            style="width: {{ $percentage }}%; background-color: {{ $sdg['color'] }};"
                            aria-valuenow="{{ $percentage }}"
                            aria-valuemin="0"
                            aria-valuemax="100"
                          ></div>
                        </div>
                        <small class="text-muted text-nowrap" style="width: 45px;">{{ $percentage }}%</small>
                      </div>
                    </td>
                    <td class="text-end">
                      <a
                        href="{{ route('activities.index', ['sdg' => $id]) }}"
                        class="btn btn-outline-primary btn-sm py-0 px-2"
                        title="Filter activities tagged with SDG {{ $id }}"
                      >
                        <i class="bi bi-filter"></i> View Activities
                      </a>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- 4. Bottom Row: Recent Activities & Activity Log -->
      <div class="row g-4">
        <!-- Recent Activities -->
        <div class="col-lg-7">
          <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
              <h5 class="card-title mb-0 fw-bold">
                <i class="bi bi-clock-history text-primary me-2"></i>Recent University Activities
              </h5>
              <a href="{{ route('activities.index') }}" class="btn btn-outline-secondary btn-sm">
                View All Activities
              </a>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Title</th>
                      <th>SDGs</th>
                      <th>Status</th>
                      <th>Date</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($recentUniversityActivities as $activityItem)
                      <tr>
                        <td>
                          <a href="{{ route('activities.show', $activityItem) }}" class="fw-semibold text-decoration-none text-dark">
                            {{ Str::limit($activityItem->title, 35) }}
                          </a>
                          <div class="text-muted small">
                            by {{ $activityItem->user?->name ?? 'Unknown' }}
                          </div>
                        </td>
                        <td>
                          <div class="d-flex flex-wrap gap-1" style="max-width: 160px;">
                            @forelse ($activityItem->sdgGoalsDetails() as $sdg)
                              <span
                                class="badge text-white px-1 py-0"
                                style="background-color: {{ $sdg['color'] }}; font-size: 0.68rem;"
                                title="{{ $sdg['name'] }}"
                              >
                                {{ $sdg['id'] }}
                              </span>
                            @empty
                              <span class="text-muted small">-</span>
                            @endforelse
                          </div>
                        </td>
                        <td>
                          <span class="badge {{ $activityItem->statusBadgeClass() }} text-uppercase fw-semibold" style="font-size: 0.72rem;">
                            {{ $statuses[$activityItem->status] ?? $activityItem->status }}
                          </span>
                        </td>
                        <td class="small text-muted text-nowrap">
                          {{ $activityItem->created_at->format('M d, Y') }}
                        </td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="4" class="text-center py-4 text-muted">
                          No activities recorded yet.
                        </td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <!-- Audit Trail / Recent Activity -->
        <div class="col-lg-5">
          <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
              <h5 class="card-title mb-0 fw-bold">
                <i class="bi bi-shield-check text-info me-2"></i>Audit Trail & User Activity
              </h5>
              @if (auth()->check() && (auth()->user()->isAdmin() || auth()->user()->canModerate()))
                <a href="{{ route('audit-logs.index') }}" class="btn btn-outline-secondary btn-sm">
                  Full Audit Log
                </a>
              @endif
            </div>
            <div class="card-body p-0">
              <ul class="list-group list-group-flush">
                @forelse ($recentActivities as $log)
                  <li class="list-group-item py-3">
                    <div class="d-flex align-items-start justify-content-between">
                      <div class="me-2">
                        <span class="badge {{ $log->actionBadgeClass() }} me-1" style="font-size: 0.7rem;">
                          {{ strtoupper($log->action) }}
                        </span>
                        <strong class="small text-dark">{{ $log->user?->name ?? 'System' }}</strong>
                        <div class="small text-secondary mt-1">
                          {{ Str::limit($log->description, 60) }}
                        </div>
                      </div>
                      <small class="text-muted text-nowrap" style="font-size: 0.72rem;">
                        {{ $log->created_at->diffForHumans() }}
                      </small>
                    </div>
                  </li>
                @empty
                  <li class="list-group-item text-center py-4 text-muted small">
                    No recent activity logs recorded yet.
                  </li>
                @endforelse
              </ul>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
  <!--end::App Content-->
</main>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    // 1. SDG Distribution Bar Chart
    const sdgCanvas = document.getElementById('sdgDistributionChart');
    if (sdgCanvas && window.Chart) {
      const labels = @json($chartLabels);
      const data = @json($chartData);
      const colors = @json($chartColors);

      new Chart(sdgCanvas, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [{
            label: 'Activities Count',
            data: data,
            backgroundColor: colors,
            borderRadius: 4,
            borderWidth: 0
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: false
            },
            tooltip: {
              callbacks: {
                label: function(context) {
                  return ` ${context.raw} Activity(ies) tagged`;
                }
              }
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              ticks: {
                stepSize: 1,
                precision: 0
              },
              grid: {
                color: 'rgba(0, 0, 0, 0.05)'
              }
            },
            x: {
              grid: {
                display: false
              }
            }
          }
        }
      });
    }

    // 2. Moderation Status Pie / Doughnut Chart
    const pieCanvas = document.getElementById('moderationPieChart');
    if (pieCanvas && window.Chart) {
      new Chart(pieCanvas, {
        type: 'doughnut',
        data: {
          labels: ['Published', 'Pending / Under Review', 'Action Needed / Rejected'],
          datasets: [{
            data: [
              {{ $publishedActivities }},
              {{ $pendingActivities }},
              {{ $actionNeededActivities }}
            ],
            backgroundColor: ['#198754', '#ffc107', '#dc3545'],
            borderWidth: 2,
            borderColor: '#ffffff'
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '65%',
          plugins: {
            legend: {
              position: 'bottom',
              labels: {
                boxWidth: 10,
                font: {
                  size: 11
                }
              }
            }
          }
        }
      });
    }
  });
</script>
@endpush