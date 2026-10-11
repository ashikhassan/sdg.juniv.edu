@extends('admin.master')

@section('main')
<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Edit Event</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('events.index') }}">Events</a></li>
              <li class="breadcrumb-item active" aria-current="page">Edit #{{ $event->id }}</li>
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

          @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
              <i class="bi bi-exclamation-triangle-fill me-2"></i>
              <strong>Please correct the following errors:</strong>
              <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-primary text-white py-3">
              <h4 class="card-title mb-0 fw-bold">
                <i class="bi bi-pencil-square me-2"></i>Update Event: {{ $event->title }}
              </h4>
            </div>

            <form action="{{ route('events.update', $event) }}" method="POST" enctype="multipart/form-data">
              @csrf
              @method('PUT')
              <div class="card-body p-4">

                <!-- Title -->
                <div class="mb-4">
                  <label for="title" class="form-label fw-semibold">Event Title <span class="text-danger">*</span></label>
                  <input
                    type="text"
                    id="title"
                    name="title"
                    class="form-control form-control-lg @error('title') is-invalid @enderror"
                    placeholder="Enter descriptive event title"
                    value="{{ old('title', $event->title) }}"
                    required
                  />
                  @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                <!-- Description -->
                <div class="mb-4">
                  <label for="description" class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
                  <textarea
                    id="description"
                    name="description"
                    rows="5"
                    class="form-control @error('description') is-invalid @enderror"
                    placeholder="Detail the objectives, participating departments, outcomes, and impact..."
                    required
                  >{{ old('description', $event->description) }}</textarea>
                  @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                <!-- Event Types (Multiple Checkbox) -->
                @php
                  $selectedTypes = old('event_types', $event->event_types ?? []);
                @endphp
                <div class="mb-4">
                  <label class="form-label fw-semibold d-block">
                    Event Types (Select Multiple) <span class="text-danger">*</span>
                  </label>
                  <p class="text-secondary small mb-2">Check all relevant classifications that apply to this event.</p>
                  <div class="row g-2 p-3 bg-light rounded border">
                    @foreach ($eventTypes as $key => $label)
                      <div class="col-sm-6 col-md-3">
                        <div class="form-check">
                          <input
                            class="form-check-input"
                            type="checkbox"
                            name="event_types[]"
                            value="{{ $key }}"
                            id="type_{{ Str::slug($key) }}"
                            {{ is_array($selectedTypes) && in_array($key, $selectedTypes) ? 'checked' : '' }}
                          />
                          <label class="form-check-label" for="type_{{ Str::slug($key) }}">
                            {{ $label }}
                          </label>
                        </div>
                      </div>
                    @endforeach
                  </div>
                  @error('event_types')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                  @enderror
                </div>

                <!-- Evidence Card -->
                <div class="card border-info-subtle mb-3">
                  <div class="card-header bg-info-subtle text-info-emphasis py-2">
                    <i class="bi bi-shield-check me-2"></i><strong>Evidence & Verification Attachments</strong>
                  </div>
                  <div class="card-body">
                    <div class="row g-3">
                      <!-- URL -->
                      <div class="col-md-6">
                        <label for="evidence_url" class="form-label fw-semibold">
                          <i class="bi bi-link-45deg me-1"></i>Evidence URL
                        </label>
                        <input
                          type="url"
                          id="evidence_url"
                          name="evidence_url"
                          class="form-control @error('evidence_url') is-invalid @enderror"
                          placeholder="https://..."
                          value="{{ old('evidence_url', $event->evidence_url) }}"
                        />
                        <div class="form-text">Web page link, news coverage, or online publication.</div>
                        @error('evidence_url')
                          <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        @if ($event->evidence_url)
                          <div class="mt-2">
                            <a href="{{ $event->evidence_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info">
                              <i class="bi bi-box-arrow-up-right me-1"></i> Visit Current URL
                            </a>
                          </div>
                        @endif
                      </div>

                      <!-- File Upload -->
                      <div class="col-md-6">
                        <label for="evidence_file" class="form-label fw-semibold">
                          <i class="bi bi-file-earmark-arrow-up me-1"></i>Evidence File (Replace Image / PDF)
                        </label>
                        <input
                          type="file"
                          id="evidence_file"
                          name="evidence_file"
                          class="form-control @error('evidence_file') is-invalid @enderror"
                          accept=".pdf,image/png,image/jpeg,image/webp,image/gif"
                        />
                        <div class="form-text">Upload new file to replace existing attachment.</div>
                        @error('evidence_file')
                          <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        @if ($event->evidence_file)
                          <div class="mt-3 p-2 bg-light rounded border">
                            <div class="d-flex align-items-center justify-content-between">
                              <div class="d-flex align-items-center">
                                <i class="bi {{ $event->isEvidencePdf() ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-image-fill text-info' }} fs-3 me-2"></i>
                                <div>
                                  <div class="fw-semibold small text-truncate" style="max-width: 200px;">
                                    {{ $event->evidence_original_name ?? basename($event->evidence_file) }}
                                  </div>
                                  <a href="{{ $event->evidenceFileUrl() }}" target="_blank" class="small text-decoration-none">
                                    View / Download
                                  </a>
                                </div>
                              </div>
                              <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="clear_evidence_file" value="1" id="clearEvidence">
                                <label class="form-check-label text-danger small" for="clearEvidence">
                                  Remove file
                                </label>
                              </div>
                            </div>

                            @if ($event->isEvidenceImage())
                              <div class="mt-2 text-center">
                                <img src="{{ $event->evidenceFileUrl() }}" alt="Evidence preview" class="img-thumbnail" style="max-height: 140px;">
                              </div>
                            @endif
                          </div>
                        @endif
                      </div>
                    </div>
                  </div>
                </div>

              </div>
              <div class="card-footer bg-light py-3 d-flex justify-content-between align-items-center">
                <a href="{{ route('events.index') }}" class="btn btn-outline-secondary">
                  <i class="bi bi-arrow-left me-1"></i> Back to Events
                </a>
                <button type="submit" class="btn btn-primary px-4">
                  <i class="bi bi-check-lg me-1"></i> Update Event
                </button>
              </div>
            </form>
          </div>

        </div>
      </div>
    </div>
  </div>
  <!--end::App Content-->
</main>
@endsection
