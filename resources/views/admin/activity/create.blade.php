@extends('admin.master')

@section('main')
<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Add New Activity</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('activities.index') }}">Activities</a></li>
              <li class="breadcrumb-item active" aria-current="page">Create</li>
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

          <!-- AI Activity Generator Card & Modal -->
          @include('admin.activity.partials.ai-generator-modal')

          <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-primary text-white py-3">
              <h4 class="card-title mb-0 fw-bold">
                <i class="bi bi-plus-circle me-2"></i>Activity Information Form
              </h4>
            </div>

            <form action="{{ route('activities.store') }}" method="POST" enctype="multipart/form-data">
              @csrf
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
                    value="{{ old('title') }}"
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
                  >{{ old('description') }}</textarea>
                  @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                <!-- Activity Types (Multiple Checkbox) -->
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
                            {{ is_array(old('activity_types')) && in_array($key, old('activity_types')) ? 'checked' : '' }}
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
                  'selectedSdgs' => old('sdg_goals', [])
                ])

                <!-- Evidence Card -->
                <div class="card border-info-subtle mb-3">
                  <div class="card-header bg-info-subtle text-info-emphasis py-2 d-flex justify-content-between align-items-center">
                    <div>
                      <i class="bi bi-shield-check me-2"></i><strong>Evidence & Attachments (PDF, DOC, Images, Links)</strong>
                    </div>
                    <span class="badge text-bg-info">Multiple Supported</span>
                  </div>
                  <div class="card-body">
                    <div class="row g-3">
                      <!-- Primary / Additional URL -->
                      <div class="col-md-6">
                        <label for="evidence_url" class="form-label fw-semibold">
                          <i class="bi bi-link-45deg me-1"></i>Evidence Web Link
                        </label>
                        <input
                          type="url"
                          id="evidence_url"
                          name="evidence_url"
                          class="form-control @error('evidence_url') is-invalid @enderror"
                          placeholder="https://example.com/activity-coverage"
                          value="{{ old('evidence_url') }}"
                        />
                        <div class="form-text">Link to university website page, news report, or online publication.</div>
                        @error('evidence_url')
                          <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                      </div>

                      <!-- Multiple Files Upload -->
                      <div class="col-md-6">
                        <label for="attachment_files" class="form-label fw-semibold">
                          <i class="bi bi-files me-1"></i>Upload Attachments (Multiple Files)
                        </label>
                        <input
                          type="file"
                          id="attachment_files"
                          name="attachment_files[]"
                          class="form-control @error('attachment_files') is-invalid @enderror @error('attachment_files.*') is-invalid @enderror"
                          accept=".pdf,.doc,.docx,image/png,image/jpeg,image/webp,image/gif"
                          multiple
                        />
                        <div class="form-text">
                          Select one or multiple files: <strong>PDF, Word (.doc, .docx)</strong>, or <strong>Images</strong> (Max 15MB each).
                        </div>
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
                  <i class="bi bi-check-lg me-1"></i> Create Activity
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
