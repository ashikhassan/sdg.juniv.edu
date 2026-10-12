@extends('admin.master')

@section('main')
<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Activities / Programs</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Activities / Programs</li>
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

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
          <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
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

      <!-- Summary Cards -->
      <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
          <div class="card h-100 border-start border-primary border-4 shadow-sm">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between">
                <div>
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">Total Activities / Programs</p>
                  <h3 class="mb-0 fw-bold">{{ $summary['total'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-primary-subtle text-primary">
                  <i class="bi bi-calendar-event fs-4"></i>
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
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">Published</p>
                  <h3 class="mb-0 fw-bold text-success">{{ $summary['published'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-success-subtle text-success">
                  <i class="bi bi-check-circle fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="card h-100 border-start border-warning border-4 shadow-sm">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between">
                <div>
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">Pending Review</p>
                  <h3 class="mb-0 fw-bold text-warning">{{ $summary['pending'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-warning-subtle text-warning">
                  <i class="bi bi-hourglass-split fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="card h-100 border-start border-danger border-4 shadow-sm">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between">
                <div>
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">Needs Correction / Rejected</p>
                  <h3 class="mb-0 fw-bold text-danger">{{ $summary['needs_action'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-danger-subtle text-danger">
                  <i class="bi bi-exclamation-diamond fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Events Card -->
      <div class="card shadow-sm mb-4">
        <div class="card-header bg-body py-3">
          <div class="row g-2 align-items-center">
            <div class="col-md-3">
              <h3 class="card-title fw-bold mb-0">
                <i class="bi bi-list-task me-2 text-primary"></i>Activities / Programs Directory
              </h3>
            </div>
            <div class="col-md-9">
              <form method="GET" action="{{ route('activities.index') }}" class="d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
                <!-- Search input -->
                <div class="input-group input-group-sm" style="max-width: 180px;">
                  <span class="input-group-text"><i class="bi bi-search"></i></span>
                  <input
                    type="search"
                    name="search"
                    class="form-control"
                    placeholder="Search activities..."
                    value="{{ $search }}"
                  />
                </div>

                <!-- Activity Type Filter -->
                <select name="type" class="form-select form-select-sm" style="max-width: 160px;" onchange="this.form.submit()">
                  <option value="">All Types</option>
                  @foreach ($activityTypes as $key => $label)
                    <option value="{{ $key }}" {{ $selectedType === $key ? 'selected' : '' }}>
                      {{ $label }}
                    </option>
                  @endforeach
                </select>

                <!-- Status Filter -->
                <select name="status" class="form-select form-select-sm" style="max-width: 150px;" onchange="this.form.submit()">
                  <option value="">All Statuses</option>
                  @foreach ($statuses as $statusCode => $statusLabel)
                    <option value="{{ $statusCode }}" {{ $selectedStatus === $statusCode ? 'selected' : '' }}>
                      {{ $statusLabel }}
                    </option>
                  @endforeach
                </select>

                <!-- SDG Filter -->
                <select name="sdg" class="form-select form-select-sm" style="max-width: 170px;" onchange="this.form.submit()">
                  <option value="">All SDG Goals</option>
                  @foreach ($allSdgs as $sdgItem)
                    <option value="{{ $sdgItem['id'] }}" {{ (string)$selectedSdg === (string)$sdgItem['id'] ? 'selected' : '' }}>
                      SDG {{ $sdgItem['id'] }}: {{ Str::limit($sdgItem['name'], 18) }}
                    </option>
                  @endforeach
                </select>

                <button class="btn btn-outline-secondary btn-sm" type="submit">Filter</button>

                @if ($search !== '' || $selectedType !== '' || $selectedStatus !== '' || $selectedSdg !== '')
                  <a href="{{ route('activities.index') }}" class="btn btn-outline-danger btn-sm" title="Clear Filters">
                    <i class="bi bi-x-circle"></i> Clear
                  </a>
                @endif

                <a href="{{ route('activities.create') }}" class="btn btn-primary btn-sm">
                  <i class="bi bi-plus-lg me-1"></i> Add Activity / Program
                </a>
              </form>
            </div>
          </div>
        </div>

        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width: 100px;">ID</th>
                  <th>Title & Description</th>
                  <th>SDG Goals</th>
                  <th>Activity Types</th>
                  <th>Status</th>
                  <th>Evidence</th>
                  <th class="text-end" style="min-width: 150px;">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($activities as $activity)
                  <tr>
                    <td>
                      <code class="text-primary fw-bold">{{ $activity->id }}</code>
                    </td>
                    <td>
                      <div class="d-flex align-items-baseline">
                        <a href="{{ route('activities.show', $activity) }}" class="fw-semibold text-decoration-none text-body">
                          {{ $activity->title }}
                        </a>
                      </div>
                      <p class="text-secondary small mb-0 text-truncate" style="max-width: 320px;">
                        {{ Str::limit($activity->description, 80) }}
                      </p>
                      @if ($activity->user)
                        <div class="text-muted small">
                          <i class="bi bi-person me-1"></i> {{ $activity->user->name }}
                        </div>
                      @endif

                      <!-- Moderation Comment & History Indicator -->
                      @if ($activity->moderationHistories->isNotEmpty())
                        <div class="mt-2 d-flex flex-wrap align-items-center gap-1">
                          <button
                            type="button"
                            class="btn btn-sm btn-outline-secondary py-0 px-2 rounded-pill d-inline-flex align-items-center"
                            style="font-size: 0.72rem;"
                            data-bs-toggle="modal"
                            data-bs-target="#noteHistoryModal{{ $activity->id }}"
                            title="View full moderation note history"
                          >
                            <i class="bi bi-clock-history me-1 text-primary"></i>
                            <strong>{{ $activity->moderationHistories->count() }}</strong>&nbsp;{{ Str::plural('Note', $activity->moderationHistories->count()) }}
                          </button>
                          @if ($activity->moderation_comment)
                            <span class="text-secondary small text-truncate" style="max-width: 220px;" title="{{ $activity->moderation_comment }}">
                              &bull; {{ Str::limit($activity->moderation_comment, 40) }}
                            </span>
                          @endif
                        </div>
                      @elseif ($activity->moderation_comment)
                        <div class="alert alert-warning py-1 px-2 mt-1 mb-0 small border-warning">
                          <i class="bi bi-chat-left-dots-fill me-1"></i>
                          <strong>Moderator Note:</strong> {{ Str::limit($activity->moderation_comment, 70) }}
                        </div>
                      @endif
                    </td>
                    <td>
                      <div class="d-flex flex-wrap gap-1" style="max-width: 220px;">
                        @forelse ($activity->sdgGoalsDetails() as $sdg)
                          <a
                            href="{{ $sdg['url'] }}"
                            target="_blank"
                            class="badge text-white text-decoration-none shadow-sm"
                            style="background-color: {{ $sdg['color'] }}; font-size: 0.72rem;"
                            title="{{ $sdg['title'] }}: {{ $sdg['name'] }}"
                          >
                            SDG {{ $sdg['id'] }}
                          </a>
                        @empty
                          <span class="text-muted small">None</span>
                        @endforelse
                      </div>
                    </td>
                    <td>
                      <div class="d-flex flex-wrap gap-1">
                        @if (is_array($activity->activity_types))
                          @foreach ($activity->activity_types as $typeKey)
                            <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle fw-medium">
                              {{ $activityTypes[$typeKey] ?? ucfirst($typeKey) }}
                            </span>
                          @endforeach
                        @endif
                      </div>
                    </td>
                    <td>
                      <span class="badge {{ $activity->statusBadgeClass() }} px-2 py-1 text-uppercase fw-semibold">
                        {{ $statuses[$activity->status] ?? ucfirst($activity->status) }}
                      </span>
                      @if ($activity->reviewed_by && $activity->reviewer)
                        <div class="text-secondary small mt-1" style="font-size: 0.75rem;">
                          by {{ $activity->reviewer->name }}
                        </div>
                      @endif
                    </td>
                    <td>
                      <div class="d-flex flex-column gap-1">
                        @if ($activity->evidence_url)
                          <a
                            href="{{ $activity->evidence_url }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="text-decoration-none small text-truncate"
                            style="max-width: 140px;"
                            title="{{ $activity->evidence_url }}"
                          >
                            <i class="bi bi-link-45deg me-1 text-primary"></i> Link
                          </a>
                        @endif

                        @if ($activity->evidence_file)
                          <a
                            href="{{ $activity->evidenceFileUrl() }}"
                            target="_blank"
                            class="badge {{ $activity->isEvidencePdf() ? 'text-bg-danger' : 'text-bg-info' }} text-decoration-none align-self-start"
                          >
                            <i class="bi {{ $activity->isEvidencePdf() ? 'bi-file-earmark-pdf-fill' : 'bi-file-earmark-image-fill' }} me-1"></i>
                            {{ $activity->isEvidencePdf() ? 'PDF' : 'Image' }}
                          </a>
                        @endif

                        @if (! $activity->evidence_url && ! $activity->evidence_file)
                          <span class="text-muted small">None</span>
                        @endif
                      </div>
                    </td>
                    <td class="text-end text-nowrap">
                      <div class="btn-group btn-group-sm">
                        <a href="{{ route('activities.show', $activity) }}" class="btn btn-outline-secondary" title="View details">
                          <i class="bi bi-eye"></i>
                        </a>

                        @if (auth()->user()->canModerate())
                          <!-- Moderation Button -->
                          <button
                            type="button"
                            class="btn btn-outline-warning"
                            title="Moderate Activity"
                            data-bs-toggle="modal"
                            data-bs-target="#moderateModal{{ $activity->id }}"
                          >
                            <i class="bi bi-shield-check"></i>
                          </button>
                        @endif

                        @if (auth()->user()->canModerate() || $activity->user_id === auth()->id())
                          <a href="{{ route('activities.edit', $activity) }}" class="btn btn-outline-primary" title="Edit activity">
                            <i class="bi bi-pencil"></i>
                          </a>
                          <button
                            type="button"
                            class="btn btn-outline-danger"
                            title="Delete activity"
                            data-bs-toggle="modal"
                            data-bs-target="#deleteModal{{ $activity->id }}"
                          >
                            <i class="bi bi-trash"></i>
                          </button>
                        @endif
                      </div>

                      @if (auth()->user()->canModerate())
                        <!-- Moderation Modal -->
                        <div class="modal fade" id="moderateModal{{ $activity->id }}" tabindex="-1" aria-hidden="true">
                          <div class="modal-dialog modal-dialog-centered text-start">
                            <div class="modal-content">
                              <div class="modal-header bg-warning-subtle text-warning-emphasis">
                                <h5 class="modal-title">
                                  <i class="bi bi-shield-shaded me-2"></i>Activity Moderation & Review
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                              </div>
                              <form action="{{ route('activities.moderate', $activity) }}" method="POST">
                                @csrf
                                <div class="modal-body p-4">
                                  <h6 class="fw-bold mb-2">{{ $activity->title }}</h6>
                                  <p class="text-secondary small mb-3">Submitted by: {{ $activity->user?->name ?? 'Unknown' }} ({{ $activity->created_at->format('M d, Y') }})</p>

                                  @if ($activity->moderationHistories->isNotEmpty())
                                    <div class="mb-3">
                                      <label class="form-label fw-semibold small text-muted text-uppercase mb-1">
                                        <i class="bi bi-clock-history me-1"></i>Previous Moderation Note History
                                      </label>
                                      <div class="border rounded p-2 bg-light-subtle" style="max-height: 180px; overflow-y: auto;">
                                        @foreach ($activity->moderationHistories as $history)
                                          <div class="border-bottom pb-2 mb-2 {{ $loop->last ? 'border-0 pb-0 mb-0' : '' }}">
                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                              <span class="badge {{ $history->statusBadgeClass() }}" style="font-size: 0.68rem;">
                                                {{ $history->statusLabel() }}
                                              </span>
                                              <small class="text-muted" style="font-size: 0.72rem;">
                                                {{ $history->created_at->format('M d, Y h:i A') }}
                                              </small>
                                            </div>
                                            <p class="mb-1 small text-dark fw-medium">{{ $history->comment ?: '(No comment provided)' }}</p>
                                            <div class="text-secondary" style="font-size: 0.7rem;">
                                              by {{ $history->user?->name ?? 'System' }} &bull; <span class="text-capitalize">{{ $history->action ?? 'review' }}</span>
                                            </div>
                                          </div>
                                        @endforeach
                                      </div>
                                    </div>
                                  @endif

                                  <div class="mb-3">
                                    <label class="form-label fw-semibold">Moderation Status Decision <span class="text-danger">*</span></label>
                                    <select name="status" class="form-select" required>
                                      <option value="publish" {{ $activity->status === 'publish' ? 'selected' : '' }}>
                                        Publish (Approved - Publicly visible)
                                      </option>
                                      <option value="under review" {{ $activity->status === 'under review' ? 'selected' : '' }}>
                                        Under Review (In progress)
                                      </option>
                                      <option value="need connection" {{ $activity->status === 'need connection' ? 'selected' : '' }}>
                                        Need Connection (Step back to user with feedback)
                                      </option>
                                      <option value="reject" {{ $activity->status === 'reject' ? 'selected' : '' }}>
                                        Reject (Declined)
                                      </option>
                                      <option value="pending" {{ $activity->status === 'pending' ? 'selected' : '' }}>
                                        Pending (Awaiting review)
                                      </option>
                                    </select>
                                  </div>

                                  <div class="mb-3">
                                    <label class="form-label fw-semibold">Moderator Comment / Feedback to User</label>
                                    <textarea
                                      name="moderation_comment"
                                      rows="3"
                                      class="form-control"
                                      placeholder="Provide instructions, corrections, or reasons for rejection / step back..."
                                    >{{ old('moderation_comment', $activity->moderation_comment) }}</textarea>
                                    <div class="form-text">Visible to the user so they can adjust and re-submit evidence or details.</div>
                                  </div>
                                </div>
                                <div class="modal-footer">
                                  <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                  <button type="submit" class="btn btn-warning btn-sm">
                                    <i class="bi bi-check2-circle me-1"></i> Submit Moderation Decision
                                  </button>
                                </div>
                              </form>
                            </div>
                          </div>
                        </div>
                      @endif

                      <!-- Delete Confirmation Modal -->
                      <div class="modal fade" id="deleteModal{{ $activity->id }}" tabindex="-1" aria-labelledby="deleteModalLabel{{ $activity->id }}" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                          <div class="modal-content text-start">
                            <div class="modal-header">
                              <h5 class="modal-title text-danger" id="deleteModalLabel{{ $activity->id }}">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>Confirm Deletion
                              </h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                              <p>Are you sure you want to delete activity: <strong>"{{ $activity->title }}"</strong>?</p>
                              <p class="text-secondary small mb-0">This action will also remove any attached evidence files and cannot be undone.</p>
                            </div>
                            <div class="modal-footer">
                              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                              <form action="{{ route('activities.destroy', $activity) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Yes, Delete</button>
                              </form>
                            </div>
                          </div>
                        </div>
                      </div>

                      <!-- Moderation Note History Modal -->
                      <div class="modal fade" id="noteHistoryModal{{ $activity->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable text-start">
                          <div class="modal-content">
                            <div class="modal-header bg-light">
                              <h5 class="modal-title fs-6">
                                <i class="bi bi-clock-history me-2 text-primary"></i>Moderation History: {{ Str::limit($activity->title, 35) }}
                              </h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-3">
                              @if ($activity->moderationHistories->isEmpty())
                                <p class="text-muted small text-center my-3">No moderation notes recorded for this activity yet.</p>
                              @else
                                <div class="timeline-wrapper">
                                  @foreach ($activity->moderationHistories as $history)
                                    <div class="card shadow-sm border-0 mb-3 bg-body-tertiary">
                                      <div class="card-body p-3">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                          <span class="badge {{ $history->statusBadgeClass() }} px-2 py-1 text-uppercase" style="font-size: 0.72rem;">
                                            {{ $history->statusLabel() }}
                                          </span>
                                          <small class="text-muted">
                                            <i class="bi bi-calendar3 me-1"></i>{{ $history->created_at->format('M d, Y h:i A') }}
                                          </small>
                                        </div>
                                        <p class="mb-2 text-dark small fw-medium">{{ $history->comment ?: 'Status updated with no feedback note.' }}</p>
                                        <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 0.75rem;">
                                          <span><i class="bi bi-person me-1"></i>Reviewed by: <strong>{{ $history->user?->name ?? 'System' }}</strong></span>
                                          <span class="text-capitalize badge text-bg-light border">{{ $history->action ?? 'review' }}</span>
                                        </div>
                                      </div>
                                    </div>
                                  @endforeach
                                </div>
                              @endif
                            </div>
                            <div class="modal-footer py-2">
                              <a href="{{ route('activities.show', $activity) }}" class="btn btn-outline-primary btn-sm">Full Activity Details</a>
                              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                            </div>
                          </div>
                        </div>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7" class="text-center py-5 text-secondary">
                      <i class="bi bi-calendar-x fs-1 d-block mb-2 text-muted"></i>
                      <h5>No activities found</h5>
                      <p class="small mb-3">Get started by creating your first university activity with evidence attachments.</p>
                      <button
                        type="button"
                        class="btn btn-primary btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#createActivityModal"
                      >
                        <i class="bi bi-plus-lg me-1"></i> Add Activity
                      </button>
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        @if ($activities->hasPages())
          <div class="card-footer bg-body d-flex justify-content-between align-items-center py-3">
            <small class="text-secondary">
              Showing {{ $activities->firstItem() }} to {{ $activities->lastItem() }} of {{ $activities->total() }} activities
            </small>
            <div>
              {{ $activities->links('pagination::bootstrap-5') }}
            </div>
          </div>
        @endif
      </div>

    </div>
  </div>
  <!--end::App Content-->
</main>

<!-- Create Activity Modal -->
<div class="modal fade" id="createActivityModal" tabindex="-1" aria-labelledby="createActivityModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="createActivityModalLabel">
          <i class="bi bi-plus-circle me-2"></i>Create New Activity
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="{{ route('activities.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="modal-body p-4">

          <!-- Title -->
          <div class="mb-3">
            <label for="activityTitle" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
            <input
              type="text"
              id="activityTitle"
              name="title"
              class="form-control @error('title') is-invalid @enderror"
              placeholder="e.g. National Symposium on Climate Action 2026"
              value="{{ old('title') }}"
              required
            />
            @error('title')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <!-- Description -->
          <div class="mb-3">
            <label for="activityDescription" class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
            <textarea
              id="activityDescription"
              name="description"
              rows="4"
              class="form-control @error('description') is-invalid @enderror"
              placeholder="Provide a comprehensive description of the activity, key objectives, and expected impact..."
              required
            >{{ old('description') }}</textarea>
            @error('description')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <!-- Activity Types (Multiple Checkbox) -->
          <div class="mb-4">
            <label class="form-label fw-semibold d-block">
              Activity Types (Multiple Selection) <span class="text-danger">*</span>
            </label>
            <div class="row g-2 p-3 bg-light rounded border">
              @foreach ($activityTypes as $key => $label)
                <div class="col-sm-6 col-md-4">
                  <div class="form-check">
                    <input
                      class="form-check-input"
                      type="checkbox"
                      name="activity_types[]"
                      value="{{ $key }}"
                      id="create_type_{{ Str::slug($key) }}"
                      {{ is_array(old('activity_types')) && in_array($key, old('activity_types')) ? 'checked' : '' }}
                    />
                    <label class="form-check-label" for="create_type_{{ Str::slug($key) }}">
                      {{ $label }}
                    </label>
                  </div>
                </div>
              @endforeach
            </div>
            @error('activity_types')
              <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
          </div>

          @if (auth()->user()->canModerate())
            <div class="mb-3">
              <label class="form-label fw-semibold">Initial Status</label>
              <select name="status" class="form-select">
                <option value="pending">Pending</option>
                <option value="publish" selected>Publish Immediately</option>
                <option value="under review">Under Review</option>
              </select>
            </div>
          @else
            <div class="alert alert-info py-2 small mb-3">
              <i class="bi bi-info-circle me-1"></i> This activity will be submitted as <strong>Pending</strong> and published upon Administrator or Moderator approval.
            </div>
          @endif

          <!-- Evidence Inputs -->
          <div class="card border-info-subtle mb-3">
            <div class="card-header bg-info-subtle text-info-emphasis py-2">
              <i class="bi bi-shield-check me-2"></i><strong>Evidence Attachments & Verification</strong>
            </div>
            <div class="card-body">
              <!-- Evidence URL -->
              <div class="mb-3">
                <label for="evidenceUrl" class="form-label fw-semibold">
                  <i class="bi bi-link-45deg me-1"></i>Evidence URL
                </label>
                <input
                  type="url"
                  id="evidenceUrl"
                  name="evidence_url"
                  class="form-control @error('evidence_url') is-invalid @enderror"
                  placeholder="https://example.com/coverage-or-publication"
                  value="{{ old('evidence_url') }}"
                />
                <div class="form-text">Link to newspaper article, website page, or published proceedings.</div>
                @error('evidence_url')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <!-- Evidence File (Image or PDF) -->
              <div class="mb-0">
                <label for="evidenceFile" class="form-label fw-semibold">
                  <i class="bi bi-file-earmark-arrow-up me-1"></i>Evidence File (Image or PDF Attachment)
                </label>
                <input
                  type="file"
                  id="evidenceFile"
                  name="evidence_file"
                  class="form-control @error('evidence_file') is-invalid @enderror"
                  accept=".pdf,image/png,image/jpeg,image/webp,image/gif"
                />
                <div class="form-text">Supported formats: PDF documents or images (JPEG, PNG, WEBP). Maximum 15MB.</div>
                @error('evidence_file')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>
            </div>
          </div>

        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i> Save Activity
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection