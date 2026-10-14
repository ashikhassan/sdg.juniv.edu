@extends('admin.master')

@section('title', 'Audit Trail')

@section('main')
<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">System Audit Trail</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Audit Trail</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>
  <!--end::App Content Header-->

  <!--begin::App Content-->
  <div class="app-content">
    <div class="container-fluid">

      <!-- Summary Metric Cards -->
      <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
          <div class="card h-100 border-start border-primary border-4 shadow-sm">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between">
                <div>
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">Total Activities</p>
                  <h3 class="mb-0 fw-bold">{{ $summary['total'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-primary-subtle text-primary">
                  <i class="bi bi-clock-history fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="card h-100 border-start border-success border-4 shadow-sm">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between">
                <div>
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">Activity Operations</p>
                  <h3 class="mb-0 fw-bold text-success">{{ $summary['activities'] ?? $summary['events'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-success-subtle text-success">
                  <i class="bi bi-calendar-check fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="card h-100 border-start border-info border-4 shadow-sm">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between">
                <div>
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">User Changes</p>
                  <h3 class="mb-0 fw-bold text-info">{{ $summary['users'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-info-subtle text-info">
                  <i class="bi bi-people-fill fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="card h-100 border-start border-secondary border-4 shadow-sm">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between">
                <div>
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">Logins & Sessions</p>
                  <h3 class="mb-0 fw-bold text-secondary">{{ $summary['logins'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-secondary-subtle text-secondary">
                  <i class="bi bi-key-fill fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Filters Form -->
      <div class="card shadow-sm mb-4">
        <div class="card-body">
          <form method="GET" action="{{ route('audit-logs.index') }}" class="row g-3">
            <div class="col-md-5">
              <label for="search" class="form-label small fw-semibold">Search Keywords</label>
              <div class="input-group">
                <span class="input-group-text bg-body-tertiary"><i class="bi bi-search"></i></span>
                <input
                  type="text"
                  class="form-control"
                  id="search"
                  name="search"
                  value="{{ $search }}"
                  placeholder="Search description, user name/email, IP..."
                />
              </div>
            </div>

            <div class="col-md-3">
              <label for="action" class="form-label small fw-semibold">Action Type</label>
              <select name="action" id="action" class="form-select">
                <option value="">All Actions</option>
                @foreach ($actions as $action)
                  <option value="{{ $action }}" {{ $selectedAction === $action ? 'selected' : '' }}>
                    {{ str_replace('_', ' ', ucfirst($action)) }}
                  </option>
                @endforeach
              </select>
            </div>

            <div class="col-md-3">
              <label for="user_id" class="form-label small fw-semibold">User</label>
              <select name="user_id" id="user_id" class="form-select">
                <option value="">All Users</option>
                @foreach ($users as $u)
                  <option value="{{ $u->id }}" {{ $selectedUser == $u->id ? 'selected' : '' }}>
                    {{ $u->name }} ({{ $u->email }})
                  </option>
                @endforeach
              </select>
            </div>

            <div class="col-md-1 d-flex align-items-end">
              <div class="d-flex gap-2 w-100">
                <button type="submit" class="btn btn-primary w-100" title="Apply filters">
                  <i class="bi bi-funnel"></i>
                </button>
                @if ($search || $selectedAction || $selectedUser)
                  <a href="{{ route('audit-logs.index') }}" class="btn btn-outline-secondary" title="Reset filters">
                    <i class="bi bi-arrow-counterclockwise"></i>
                  </a>
                @endif
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- Activity Logs Table Card -->
      <div class="card shadow-sm mb-4">
        <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between">
          <h5 class="card-title mb-0 fw-semibold text-secondary">
            <i class="bi bi-shield-check me-2 text-primary"></i>Activity Audit Trail Records
          </h5>
          <span class="badge bg-body-tertiary text-body-secondary border text-muted">
            Showing {{ $logs->firstItem() ?? 0 }} - {{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }} entries
          </span>
        </div>

        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th scope="col" style="width: 170px;">Date & Time</th>
                <th scope="col" style="width: 220px;">Actor (User)</th>
                <th scope="col" style="width: 150px;">Action</th>
                <th scope="col">Description</th>
                <th scope="col" style="width: 140px;">IP / Client</th>
                <th scope="col" class="text-end" style="width: 90px;">Details</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($logs as $log)
                <tr>
                  <td>
                    <div class="fw-semibold text-body-emphasis">{{ $log->created_at->format('M d, Y') }}</div>
                    <div class="text-muted small">
                      <i class="bi bi-clock me-1"></i>{{ $log->created_at->format('h:i:s A') }}
                      <span class="text-secondary opacity-75">({{ $log->created_at->diffForHumans() }})</span>
                    </div>
                  </td>
                  <td>
                    @if ($log->user)
                      <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                          <i class="bi bi-person fw-bold"></i>
                        </div>
                        <div>
                          <div class="fw-semibold text-body-emphasis">{{ $log->user->name }}</div>
                          <div class="text-muted small">{{ $log->user->email }}</div>
                        </div>
                      </div>
                    @else
                      <span class="badge text-bg-secondary opacity-75">System / Guest</span>
                    @endif
                  </td>
                  <td>
                    <span class="badge {{ $log->actionBadgeClass() }} px-2 py-1 fw-semibold text-uppercase" style="font-size: 0.72rem;">
                      {{ $log->actionLabel() }}
                    </span>
                  </td>
                  <td>
                    <div class="text-body-emphasis">{{ $log->description }}</div>
                    @if ($log->subject_type)
                      <div class="text-secondary small">
                        Target: <span class="badge bg-body-tertiary text-body-secondary border text-muted">{{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</span>
                      </div>
                    @endif
                  </td>
                  <td>
                    <div class="text-body-emphasis small font-monospace">
                      <i class="bi bi-hdd-network me-1 text-secondary"></i>{{ $log->ip_address ?? 'N/A' }}
                    </div>
                  </td>
                  <td class="text-end">
                    @if ($log->properties)
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-info"
                        title="View payload details"
                        data-bs-toggle="modal"
                        data-bs-target="#logModal{{ $log->id }}"
                      >
                        <i class="bi bi-info-circle"></i>
                      </button>

                      <!-- Modal for Payload Details -->
                      <div class="modal fade" id="logModal{{ $log->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered text-start">
                          <div class="modal-content">
                            <div class="modal-header bg-body-tertiary">
                              <h5 class="modal-title fs-6">
                                <i class="bi bi-journal-code me-2 text-primary"></i>Audit Log Record #{{ $log->id }}
                              </h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-3">
                              <div class="mb-2">
                                <strong>Action:</strong> <span class="badge {{ $log->actionBadgeClass() }}">{{ $log->actionLabel() }}</span>
                              </div>
                              <div class="mb-2">
                                <strong>Description:</strong> {{ $log->description }}
                              </div>
                              <div class="mb-2">
                                <strong>User:</strong> {{ $log->user?->name ?? 'System' }} ({{ $log->user?->email ?? 'N/A' }})
                              </div>
                              <div class="mb-2">
                                <strong>Timestamp:</strong> {{ $log->created_at->format('Y-m-d H:i:s') }}
                              </div>
                              <div class="mb-2">
                                <strong>IP Address:</strong> {{ $log->ip_address ?? 'N/A' }}
                              </div>
                              <div class="mb-3">
                                <strong>User Agent:</strong> <small class="text-muted d-block text-break">{{ $log->user_agent ?? 'N/A' }}</small>
                              </div>
                              <div>
                                <label class="form-label fw-bold mb-1">Properties & Payload:</label>
                                <pre class="bg-dark text-light p-3 rounded small mb-0" style="max-height: 250px; overflow-y: auto;"><code>{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                              </div>
                            </div>
                            <div class="modal-footer py-2">
                              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                            </div>
                          </div>
                        </div>
                      </div>
                    @else
                      <span class="text-muted small">-</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center py-5 text-secondary">
                    <i class="bi bi-shield-slash fs-1 d-block mb-2 text-muted"></i>
                    No audit records match the selected filters.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @if ($logs->hasPages())
          <div class="card-footer bg-transparent py-3">
            <div class="d-flex justify-content-center">
              {{ $logs->links() }}
            </div>
          </div>
        @endif
      </div>

    </div>
  </div>
  <!--end::App Content-->
</main>
@endsection
