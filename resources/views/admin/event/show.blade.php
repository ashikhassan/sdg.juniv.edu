@extends('admin.master')

@section('main')
<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Event Details</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('events.index') }}">Events</a></li>
              <li class="breadcrumb-item active" aria-current="page">#{{ $event->id }}</li>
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

          <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-body py-3 d-flex justify-content-between align-items-center">
              <div>
                <span class="badge text-bg-secondary me-2">Event #{{ $event->id }}</span>
                <span class="text-secondary small">
                  Created {{ $event->created_at->format('F d, Y \a\t h:i A') }}
                </span>
              </div>
              <div class="btn-group btn-group-sm">
                <a href="{{ route('events.edit', $event) }}" class="btn btn-primary">
                  <i class="bi bi-pencil me-1"></i> Edit
                </a>
                <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">
                  <i class="bi bi-arrow-left me-1"></i> Back
                </a>
              </div>
            </div>

            <div class="card-body p-4">
              <!-- Title -->
              <h2 class="fw-bold mb-3 text-body">{{ $event->title }}</h2>

              <!-- Event Types Badges -->
              <div class="mb-4">
                <h6 class="text-secondary text-uppercase fw-semibold small mb-2">Event Classifications</h6>
                <div class="d-flex flex-wrap gap-2">
                  @if (is_array($event->event_types))
                    @foreach ($event->event_types as $typeKey)
                      <span class="badge text-bg-primary px-3 py-2 fs-6 fw-medium rounded-pill">
                        <i class="bi bi-tag-fill me-1"></i> {{ $eventTypes[$typeKey] ?? ucfirst($typeKey) }}
                      </span>
                    @endforeach
                  @endif
                </div>
              </div>

              <hr class="my-4">

              <!-- Description -->
              <div class="mb-4">
                <h6 class="text-secondary text-uppercase fw-semibold small mb-2">Description</h6>
                <div class="p-3 bg-light rounded border text-body" style="white-space: pre-line; line-height: 1.7;">
                  {{ $event->description }}
                </div>
              </div>

              <!-- Evidence Section -->
              <div class="mb-4">
                <h6 class="text-secondary text-uppercase fw-semibold small mb-3">Evidence Verification</h6>

                <div class="row g-3">
                  <!-- Evidence URL -->
                  @if ($event->evidence_url)
                    <div class="col-md-6">
                      <div class="card h-100 border-info-subtle">
                        <div class="card-body">
                          <div class="d-flex align-items-start">
                            <div class="p-2 bg-info-subtle text-info rounded me-3">
                              <i class="bi bi-link-45deg fs-3"></i>
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                              <h6 class="fw-bold mb-1">Evidence URL</h6>
                              <p class="small text-truncate text-secondary mb-2">{{ $event->evidence_url }}</p>
                              <a href="{{ $event->evidence_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info">
                                <i class="bi bi-box-arrow-up-right me-1"></i> Open External Link
                              </a>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  @endif

                  <!-- Evidence File -->
                  @if ($event->evidence_file)
                    <div class="col-md-6">
                      <div class="card h-100 {{ $event->isEvidencePdf() ? 'border-danger-subtle' : 'border-success-subtle' }}">
                        <div class="card-body">
                          <div class="d-flex align-items-start">
                            <div class="p-2 {{ $event->isEvidencePdf() ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }} rounded me-3">
                              <i class="bi {{ $event->isEvidencePdf() ? 'bi-file-earmark-pdf-fill' : 'bi-file-earmark-image-fill' }} fs-3"></i>
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                              <h6 class="fw-bold mb-1">{{ $event->isEvidencePdf() ? 'PDF Document Attachment' : 'Image Evidence' }}</h6>
                              <p class="small text-truncate text-secondary mb-2">
                                {{ $event->evidence_original_name ?? basename($event->evidence_file) }}
                              </p>
                              <a href="{{ $event->evidenceFileUrl() }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-download me-1"></i> View / Download File
                              </a>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  @endif

                  @if (! $event->evidence_url && ! $event->evidence_file)
                    <div class="col-12">
                      <div class="alert alert-light border mb-0 text-secondary">
                        <i class="bi bi-info-circle me-1"></i> No external evidence link or file was uploaded for this event.
                      </div>
                    </div>
                  @endif
                </div>

                <!-- Image preview if image -->
                @if ($event->isEvidenceImage())
                  <div class="mt-4">
                    <h6 class="text-secondary small fw-semibold mb-2">Image Preview</h6>
                    <div class="text-center p-3 bg-light rounded border">
                      <img src="{{ $event->evidenceFileUrl() }}" alt="{{ $event->title }}" class="img-fluid rounded shadow-sm" style="max-height: 480px;">
                    </div>
                  </div>
                @endif
              </div>

            </div>

            <div class="card-footer bg-light py-3 d-flex justify-content-between align-items-center">
              <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to List
              </a>
              <div class="d-flex gap-2">
                <a href="{{ route('events.edit', $event) }}" class="btn btn-primary">
                  <i class="bi bi-pencil me-1"></i> Edit Event
                </a>
              </div>
            </div>

          </div>

        </div>
      </div>
    </div>
  </div>
  <!--end::App Content-->
</main>
@endsection
