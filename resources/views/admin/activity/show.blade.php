@extends('admin.master')

@section('title', Str::limit($activity->title, 60))

@section('main')
<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Activity / Program Details</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('activities.index') }}">Activities / Programs</a></li>
              <li class="breadcrumb-item active" aria-current="page">{{ $activity->id }}</li>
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
      <div class="row justify-content-center">
        <div class="col-lg-10">

          @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
              <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          <!-- Moderation Feedback Banner -->
          @if ($activity->moderation_comment)
            <div class="alert {{ $activity->status === 'publish' ? 'alert-success' : ($activity->status === 'need connection' ? 'alert-warning' : 'alert-danger') }} shadow-sm border-2 mb-4" role="alert">
              <div class="d-flex align-items-start">
                <i class="bi bi-chat-square-quote-fill fs-3 me-3"></i>
                <div class="flex-grow-1">
                  <h5 class="alert-heading fw-bold mb-1">
                    Moderator Feedback (Status: {{ $statuses[$activity->status] ?? ucfirst($activity->status) }})
                  </h5>
                  <p class="mb-1" style="white-space: pre-line;">{{ $activity->moderation_comment }}</p>
                  @if ($activity->reviewer)
                    <div class="small opacity-75 mt-1">
                      Reviewed by {{ $activity->reviewer->name }} &bull; {{ $activity->reviewed_at?->format('F d, Y \a\t h:i A') }}
                    </div>
                  @endif
                </div>
                @if ($activity->needsConnection() && (auth()->id() === $activity->user_id || auth()->user()->canModerate()))
                  <a href="{{ route('activities.edit', $activity) }}" class="btn btn-warning btn-sm ms-2">
                    <i class="bi bi-pencil me-1"></i> Make Corrections
                  </a>
                @endif
              </div>
            </div>
          @endif

          <div class="card card-soft mb-4">
            <div class="card-header bg-body py-3 d-flex justify-content-between align-items-center">
              <div>
                <span class="badge text-bg-secondary me-2 font-monospace">{{ $activity->id }}</span>
                <span class="badge {{ $activity->statusBadgeClass() }} me-2 text-uppercase fw-semibold px-2 py-1">
                  {{ $statuses[$activity->status] ?? ucfirst($activity->status) }}
                </span>
                <span class="text-secondary small">
                  Submitted {{ $activity->created_at->format('F d, Y \a\t h:i A') }}
                  @if ($activity->user)
                    by <strong>{{ $activity->user->name }}</strong>
                  @endif
                </span>
              </div>
              <div class="btn-group btn-group-sm">
                @if (auth()->user()->canModerate() || $activity->user_id === auth()->id())
                  <a href="{{ route('activities.edit', $activity) }}" class="btn btn-primary">
                    <i class="bi bi-pencil me-1"></i> Edit
                  </a>
                @endif
                <a href="{{ route('activities.index') }}" class="btn btn-outline-secondary">
                  <i class="bi bi-arrow-left me-1"></i> Back
                </a>
              </div>
            </div>

            <div class="card-body p-4">
              <!-- Title -->
              <h2 class="fw-bold mb-3 text-body">{{ $activity->title }}</h2>

              <!-- Intro / Executive Summary -->
              @if (!empty($activity->intro))
                <div class="mb-4">
                  <p class="lead fs-5 text-secondary border-start border-4 border-primary ps-3 py-2 bg-body-tertiary rounded-end mb-0">
                    {{ $activity->intro }}
                  </p>
                </div>
              @endif

              <!-- Activity Types Badges -->
              <div class="mb-4">
                <h6 class="text-secondary text-uppercase fw-semibold small mb-2">Activity Classifications</h6>
                <div class="d-flex flex-wrap gap-2">
                  @if (is_array($activity->activity_types))
                    @foreach ($activity->activity_types as $typeKey)
                      <span class="badge text-bg-primary px-3 py-2 fs-6 fw-medium rounded-pill">
                        <i class="bi bi-grid-fill me-1"></i> {{ $activityTypes[$typeKey] ?? ucfirst($typeKey) }}
                      </span>
                    @endforeach
                  @endif
                </div>
              </div>

              <!-- Tags Badges -->
              @if ($activity->tags && $activity->tags->isNotEmpty())
                <div class="mb-4">
                  <h6 class="text-secondary text-uppercase fw-semibold small mb-2">Activity Tags</h6>
                  <div class="d-flex flex-wrap gap-2">
                    @foreach ($activity->tags as $tag)
                      <span class="badge bg-secondary-subtle text-secondary-emphasis border px-3 py-2 fs-6 fw-medium rounded-pill">
                        <i class="bi bi-tag-fill me-1 text-primary"></i> {{ is_string($tag) ? $tag : $tag->name }}
                      </span>
                    @endforeach
                  </div>
                </div>
              @endif

              <!-- SDG Goals Badges -->
              @if (!empty($activity->sdg_goals))
                <div class="mb-4">
                  <h6 class="text-secondary text-uppercase fw-semibold small mb-2">Sustainable Development Goals (SDGs)</h6>
                  <div class="d-flex flex-wrap gap-2">
                    @foreach ($activity->sdgGoalsDetails() as $sdg)
                      <a
                        href="{{ $sdg['url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="badge text-white px-3 py-2 fs-6 fw-semibold rounded-pill text-decoration-none shadow-sm d-inline-flex align-items-center gap-1"
                        style="background-color: {{ $sdg['color'] }};"
                        title="Click to view details for {{ $sdg['title'] }}: {{ $sdg['name'] }}"
                      >
                        <i class="bi {{ $sdg['icon'] }}"></i>
                        <span>SDG {{ $sdg['id'] }}: {{ $sdg['name'] }}</span>
                        <i class="bi bi-box-arrow-up-right ms-1 small" style="font-size: 0.75rem;"></i>
                      </a>
                    @endforeach
                  </div>
                </div>
              @endif

              <hr class="my-4">

              <!-- Description -->
              <div class="mb-4">
                <h6 class="text-secondary text-uppercase fw-semibold small mb-2">Description</h6>
                <div class="p-3 p-md-4 bg-body-tertiary rounded border text-body" style="line-height: 1.7;">
                  {!! \App\Support\HtmlSanitizer::clean($activity->description) !!}
                </div>
              </div>

              <!-- Evidence Section -->
              <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <h6 class="text-secondary text-uppercase fw-semibold small mb-0">
                    Evidence & Attachments Verification
                  </h6>
                  <span class="badge bg-secondary-subtle text-secondary">
                    {{ $activity->attachments->count() }} {{ Str::plural('item', $activity->attachments->count()) }}
                  </span>
                </div>

                <div class="row g-3">
                  @forelse ($activity->attachments as $attachment)
                    <div class="col-md-6">
                      <div class="card h-100 border shadow-none bg-body-tertiary">
                        <div class="card-body">
                          <div class="d-flex align-items-start">
                            <div class="p-2 bg-body rounded me-3 shadow-sm">
                              <i class="bi {{ $attachment->iconClass() }} fs-3"></i>
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                              <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="badge bg-body-tertiary text-body-secondary border text-uppercase small" style="font-size: 0.7rem;">
                                   {{ $attachment->type }}
                                </span>
                                @if ($attachment->formattedSize())
                                  <span class="text-secondary small">{{ $attachment->formattedSize() }}</span>
                                @endif
                              </div>

                              <h6 class="fw-bold mb-1 text-truncate" title="{{ $attachment->title ?? $attachment->file_name ?? $attachment->url }}">
                                {{ $attachment->title ?? $attachment->file_name ?? 'Attachment Link' }}
                              </h6>

                              @if ($attachment->isLink())
                                <p class="small text-truncate text-secondary mb-2">{{ $attachment->url }}</p>
                                <a href="{{ $attachment->url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success">
                                  <i class="bi bi-box-arrow-up-right me-1"></i> Open Web Link
                                </a>
                              @else
                                <p class="small text-truncate text-secondary mb-2">{{ $attachment->file_name }}</p>
                                <a href="{{ $attachment->targetUrl() }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                  <i class="bi bi-download me-1"></i> View / Download
                                </a>
                              @endif
                            </div>
                          </div>

                          @if ($attachment->isImage())
                            <div class="mt-3 text-center bg-body p-2 rounded border">
                              <img src="{{ $attachment->targetUrl() }}" alt="{{ $attachment->title }}" class="img-fluid rounded" style="max-height: 160px;">
                            </div>
                          @endif
                        </div>
                      </div>
                    </div>
                  @empty
                    @if ($activity->evidence_url || $activity->evidence_file)
                      <!-- Fallback for legacy evidence columns -->
                      @if ($activity->evidence_url)
                        <div class="col-md-6">
                          <div class="card h-100 border-info-subtle">
                            <div class="card-body">
                              <div class="d-flex align-items-start">
                                <div class="p-2 bg-info-subtle text-info rounded me-3"><i class="bi bi-link-45deg fs-3"></i></div>
                                <div class="flex-grow-1 overflow-hidden">
                                  <h6 class="fw-bold mb-1">Evidence URL</h6>
                                  <p class="small text-truncate text-secondary mb-2">{{ $activity->evidence_url }}</p>
                                  <a href="{{ $activity->evidence_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> Open External Link
                                  </a>
                                </div>
                              </div>
                            </div>
                          </div>
                        </div>
                      @endif
                      @if ($activity->evidence_file)
                        <div class="col-md-6">
                          <div class="card h-100 {{ $activity->isEvidencePdf() ? 'border-danger-subtle' : 'border-success-subtle' }}">
                            <div class="card-body">
                              <div class="d-flex align-items-start">
                                <div class="p-2 {{ $activity->isEvidencePdf() ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }} rounded me-3">
                                  <i class="bi {{ $activity->isEvidencePdf() ? 'bi-file-earmark-pdf-fill' : 'bi-file-earmark-image-fill' }} fs-3"></i>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                  <h6 class="fw-bold mb-1">{{ $activity->isEvidencePdf() ? 'PDF Document' : 'Image Evidence' }}</h6>
                                  <a href="{{ $activity->evidenceFileUrl() }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-download me-1"></i> View / Download
                                  </a>
                                </div>
                              </div>
                            </div>
                          </div>
                        </div>
                      @endif
                    @else
                      <div class="col-12">
                        <div class="alert alert-light border mb-0 text-secondary">
                          <i class="bi bi-info-circle me-1"></i> No attachments or evidence links have been added to this activity.
                        </div>
                      </div>
                    @endif
                  @endforelse
                </div>
              </div>

              <!-- Moderation & Note History Timeline -->
              <div class="mb-2">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <h6 class="text-secondary text-uppercase fw-semibold small mb-0">
                    <i class="bi bi-clock-history me-1 text-primary"></i> Moderation Notes & Review History
                  </h6>
                  <span class="badge bg-secondary-subtle text-secondary">
                    {{ $activity->moderationHistories->count() }} {{ Str::plural('entry', $activity->moderationHistories->count()) }}
                  </span>
                </div>

                @if ($activity->moderationHistories->isEmpty())
                  <div class="alert alert-light border text-secondary small mb-0">
                    <i class="bi bi-info-circle me-1"></i> No review notes have been logged for this activity yet.
                  </div>
                @else
                  <div class="list-group shadow-none border">
                    @foreach ($activity->moderationHistories as $history)
                      <div class="list-group-item p-3 {{ $loop->first ? 'bg-light-subtle' : '' }}">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                          <div class="d-flex align-items-center gap-2">
                            <span class="badge {{ $history->statusBadgeClass() }} px-2 py-1 text-uppercase" style="font-size: 0.72rem;">
                              {{ $history->statusLabel() }}
                            </span>
                            <span class="badge bg-body-tertiary text-body-secondary border text-capitalize small">
                              {{ $history->action ?? 'review' }}
                            </span>
                          </div>
                          <span class="text-secondary small">
                            <i class="bi bi-calendar3 me-1"></i>{{ $history->created_at->format('M d, Y h:i A') }}
                            <span class="opacity-75">({{ $history->created_at->diffForHumans() }})</span>
                          </span>
                        </div>

                        <p class="mb-2 text-body-emphasis small fw-medium" style="white-space: pre-line;">{{ $history->comment ?: 'Status updated with no additional comment.' }}</p>

                        <div class="text-secondary small" style="font-size: 0.75rem;">
                          <i class="bi bi-person-circle me-1"></i> Actor: <strong>{{ $history->user?->name ?? 'System' }}</strong>
                          @if ($history->user?->email)
                            <span class="text-muted">({{ $history->user->email }})</span>
                          @endif
                        </div>
                      </div>
                    @endforeach
                  </div>
                @endif
              </div>

            </div>

            <!-- Moderator Panel if Admin or Moderator -->
            @if (auth()->user()->canModerate())
              <div class="card-footer bg-warning-subtle p-4 border-top">
                <div class="d-flex align-items-center mb-3">
                  <i class="bi bi-shield-lock-fill fs-4 text-warning-emphasis me-2"></i>
                  <h5 class="mb-0 fw-bold text-warning-emphasis">Moderator Review Action</h5>
                </div>

                <form action="{{ route('activities.moderate', $activity) }}" method="POST">
                  @csrf
                  <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                      <label class="form-label fw-semibold">Decision Status</label>
                      <select name="status" class="form-select" required>
                        <option value="publish" {{ $activity->status === 'publish' ? 'selected' : '' }}>
                          Publish (Approved)
                        </option>
                        <option value="under review" {{ $activity->status === 'under review' ? 'selected' : '' }}>
                          Under Review
                        </option>
                        <option value="need connection" {{ $activity->status === 'need connection' ? 'selected' : '' }}>
                          Need Connection (Step back with comment)
                        </option>
                        <option value="reject" {{ $activity->status === 'reject' ? 'selected' : '' }}>
                          Reject
                        </option>
                        <option value="pending" {{ $activity->status === 'pending' ? 'selected' : '' }}>
                          Pending
                        </option>
                      </select>
                    </div>

                    <div class="col-md-6">
                      <label class="form-label fw-semibold">Moderation Comment to User</label>
                      <input
                        type="text"
                        name="moderation_comment"
                        class="form-control"
                        placeholder="State required revisions, evidence notes, or rejection reason..."
                        value="{{ old('moderation_comment', $activity->moderation_comment) }}"
                      />
                    </div>

                    <div class="col-md-2">
                      <button type="submit" class="btn btn-warning w-100 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Update
                      </button>
                    </div>
                  </div>
                </form>
              </div>
            @endif

            <div class="card-footer bg-body-tertiary py-3 d-flex justify-content-between align-items-center">
              <a href="{{ route('activities.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Directory
              </a>
              @if (auth()->user()->canModerate() || $activity->user_id === auth()->id())
                <a href="{{ route('activities.edit', $activity) }}" class="btn btn-primary">
                  <i class="bi bi-pencil me-1"></i> Edit Activity
                </a>
              @endif
            </div>

          </div>

        </div>
      </div>
    </div>
  </div>
  <!--end::App Content-->
</main>
@endsection
