@extends('admin.master')

@section('main')
<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Edit Activity</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('activities.index') }}">Activities</a></li>
              <li class="breadcrumb-item active" aria-current="page">Edit {{ $activity->id }}</li>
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

          @if ($activity->moderation_comment)
            <div class="alert alert-warning border-warning shadow-sm mb-4">
              <div class="d-flex align-items-start">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-warning-emphasis me-3"></i>
                <div>
                  <h5 class="alert-heading fw-bold mb-1">Moderator Review Feedback (Status: {{ $statuses[$activity->status] ?? $activity->status }})</h5>
                  <p class="mb-0" style="white-space: pre-line;">{{ $activity->moderation_comment }}</p>
                  @if (! auth()->user()->canModerate())
                    <div class="small text-secondary mt-2">
                      <i class="bi bi-info-circle me-1"></i> Saving this form will submit your revisions back to the moderation queue as <strong>Pending</strong>.
                    </div>
                  @endif
                </div>
              </div>
            </div>
          @endif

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

          <!-- AI Activity Generator Card & Modal -->
          @include('admin.activity.partials.ai-generator-modal')

          <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-primary text-white py-3">
              <h4 class="card-title mb-0 fw-bold">
                <i class="bi bi-pencil-square me-2"></i>Update Activity: {{ $activity->title }}
              </h4>
            </div>

            <form action="{{ route('activities.update', $activity) }}" method="POST" enctype="multipart/form-data">
              @csrf
              @method('PUT')
              <div class="card-body p-4">

                <!-- Title -->
                <div class="mb-4">
                  <label for="title" class="form-label fw-semibold">Activity Title <span class="text-danger">*</span></label>
                  <input
                    type="text"
                    id="title"
                    name="title"
                    class="form-control form-control-lg @error('title') is-invalid @enderror"
                    placeholder="Enter descriptive activity title"
                    value="{{ old('title', $activity->title) }}"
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
                  >{{ old('description', $activity->description) }}</textarea>
                  @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                <!-- Activity Types (Multiple Checkbox) -->
                @php
                  $selectedTypes = old('activity_types', $activity->activity_types ?? []);
                @endphp
                <div class="mb-4">
                  <label class="form-label fw-semibold d-block">
                    Activity Types (Select Multiple) <span class="text-danger">*</span>
                  </label>
                  <p class="text-secondary small mb-2">Check all relevant classifications that apply to this activity.</p>
                  <div class="row g-2 p-3 bg-light rounded border">
                    @foreach ($activityTypes as $key => $label)
                      <div class="col-sm-6 col-md-3">
                        <div class="form-check">
                          <input
                            class="form-check-input"
                            type="checkbox"
                            name="activity_types[]"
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
                  @error('activity_types')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                  @enderror
                </div>

                <!-- Sustainable Development Goals (SDG) -->
                @include('admin.activity.partials.sdg-selector', [
                  'allSdgs' => $allSdgs,
                  'selectedSdgs' => old('sdg_goals', $activity->sdg_goals ?? [])
                ])

                @if (auth()->user()->canModerate())
                  <!-- Moderator Status Override Panel -->
                  <div class="card border-warning-subtle bg-warning-subtle mb-4">
                    <div class="card-body">
                      <h6 class="fw-bold text-warning-emphasis mb-3">
                        <i class="bi bi-shield-shaded me-1"></i>Moderation Status & Notes
                      </h6>
                      <div class="row g-3">
                        <div class="col-md-5">
                          <label class="form-label fw-semibold">Status</label>
                          <select name="status" class="form-select">
                            @foreach ($statuses as $statusCode => $statusLabel)
                              <option value="{{ $statusCode }}" {{ old('status', $activity->status) === $statusCode ? 'selected' : '' }}>
                                {{ $statusLabel }}
                              </option>
                            @endforeach
                          </select>
                        </div>
                        <div class="col-md-7">
                          <label class="form-label fw-semibold">Moderation Comment</label>
                          <input
                            type="text"
                            name="moderation_comment"
                            class="form-control"
                            placeholder="Feedback for user (optional)..."
                            value="{{ old('moderation_comment', $activity->moderation_comment) }}"
                          />
                        </div>
                      </div>
                    </div>
                  </div>
                @endif

                <!-- Evidence Card -->
                <div class="card border-info-subtle mb-3">
                  <div class="card-header bg-info-subtle text-info-emphasis py-2 d-flex justify-content-between align-items-center">
                    <div>
                      <i class="bi bi-shield-check me-2"></i><strong>Evidence & Attachments Management</strong>
                    </div>
                    <span class="badge text-bg-info">{{ $activity->attachments->count() }} Attached</span>
                  </div>
                  <div class="card-body">
                    <!-- Existing Attachments List -->
                    @if ($activity->attachments->isNotEmpty())
                      <h6 class="fw-semibold mb-2">Existing Attachments</h6>
                      <div class="table-responsive mb-4">
                        <table class="table table-sm table-bordered align-middle mb-0 bg-white">
                          <thead class="table-light">
                            <tr>
                              <th>Type</th>
                              <th>Name / Title</th>
                              <th>File / Target</th>
                              <th class="text-center" style="width: 120px;">Delete?</th>
                            </tr>
                          </thead>
                          <tbody>
                            @foreach ($activity->attachments as $att)
                              <tr>
                                <td>
                                  <span class="badge text-bg-light border text-uppercase">
                                    <i class="bi {{ $att->iconClass() }} me-1"></i> {{ $att->type }}
                                  </span>
                                </td>
                                <td class="fw-medium">
                                  {{ $att->title ?? $att->file_name ?? $att->url }}
                                </td>
                                <td>
                                  @if ($att->isLink())
                                    <a href="{{ $att->url }}" target="_blank" class="small text-decoration-none">
                                      {{ Str::limit($att->url, 40) }} <i class="bi bi-box-arrow-up-right ms-1"></i>
                                    </a>
                                  @else
                                    <a href="{{ $att->targetUrl() }}" target="_blank" class="small text-decoration-none">
                                      {{ $att->file_name }} ({{ $att->formattedSize() }}) <i class="bi bi-download ms-1"></i>
                                    </a>
                                  @endif
                                </td>
                                <td class="text-center">
                                  <div class="form-check d-inline-block">
                                    <input
                                      class="form-check-input"
                                      type="checkbox"
                                      name="delete_attachment_ids[]"
                                      value="{{ $att->id }}"
                                      id="del_att_{{ $att->id }}"
                                    />
                                    <label class="form-check-label text-danger small" for="del_att_{{ $att->id }}">
                                      Remove
                                    </label>
                                  </div>
                                </td>
                              </tr>
                            @endforeach
                          </tbody>
                        </table>
                      </div>
                    @endif

                    <!-- Add New Attachments -->
                    <h6 class="fw-semibold mb-2">Add New Evidence Attachments</h6>
                    <div class="row g-3">
                      <!-- New Web URL -->
                      <div class="col-md-6">
                        <label for="evidence_url" class="form-label fw-semibold">
                          <i class="bi bi-link-45deg me-1"></i>Add Web Link
                        </label>
                        <input
                          type="url"
                          id="evidence_url"
                          name="evidence_url"
                          class="form-control @error('evidence_url') is-invalid @enderror"
                          placeholder="https://example.com/coverage-link"
                          value="{{ old('evidence_url') }}"
                        />
                        <div class="form-text">External article, report link, or official publication.</div>
                        @error('evidence_url')
                          <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                      </div>

                      <!-- New Multiple Files -->
                      <div class="col-md-6">
                        <label for="attachment_files" class="form-label fw-semibold">
                          <i class="bi bi-files me-1"></i>Upload New Files (Multiple)
                        </label>
                        <input
                          type="file"
                          id="attachment_files"
                          name="attachment_files[]"
                          class="form-control @error('attachment_files') is-invalid @enderror @error('attachment_files.*') is-invalid @enderror"
                          accept=".pdf,.doc,.docx,image/png,image/jpeg,image/webp,image/gif"
                          multiple
                        />
                        <div class="form-text">Upload new <strong>PDF, Word (.doc, .docx)</strong>, or <strong>Images</strong> (Max 15MB each).</div>
                        @error('attachment_files')
                          <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @error('attachment_files.*')
                          <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                      </div>
                    </div>
                  </div>
                </div>

              </div>
              <div class="card-footer bg-light py-3 d-flex justify-content-between align-items-center">
                <a href="{{ route('activities.index') }}" class="btn btn-outline-secondary">
                  <i class="bi bi-arrow-left me-1"></i> Back to Activities
                </a>
                <button type="submit" class="btn btn-primary px-4">
                  <i class="bi bi-check-lg me-1"></i> Update Activity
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
