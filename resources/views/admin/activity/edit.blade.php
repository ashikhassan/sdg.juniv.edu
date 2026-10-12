@extends('admin.master')

@push('styles')
  <!-- Quill 2.0 Rich Text Editor Styles -->
  <link href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css" rel="stylesheet">
  <style>
    .ql-toolbar.ql-snow {
      border-top-left-radius: 0.375rem;
      border-top-right-radius: 0.375rem;
      background-color: #f8fafc;
      border-color: #dee2e6;
    }
    .ql-container.ql-snow {
      border-bottom-left-radius: 0.375rem;
      border-bottom-right-radius: 0.375rem;
      border-color: #dee2e6;
      font-family: inherit;
    }
    .ql-editor {
      min-height: 220px;
      font-size: 0.95rem;
      line-height: 1.6;
    }
    .tag-btn.active {
      background-color: #0d6efd;
      color: #fff;
      border-color: #0d6efd;
    }
    .custom-tag-badge {
      font-size: 0.85rem;
      font-weight: 500;
    }
    .attachment-row {
      transition: all 0.2s ease-in-out;
    }
    .attachment-row:hover {
      background-color: #f8f9fa;
    }
    .deleted-row {
      opacity: 0.5;
      text-decoration: line-through;
      background-color: #ffeef0 !important;
    }
  </style>
@endpush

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

            <form id="activityEditForm" action="{{ route('activities.update', $activity) }}" method="POST" enctype="multipart/form-data">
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

                <!-- Intro Field -->
                <div class="mb-4">
                  <label for="intro" class="form-label fw-semibold">
                    Introduction / Summary <span class="text-secondary small fw-normal">(Brief 1-2 sentence overview)</span>
                  </label>
                  <textarea
                    id="intro"
                    name="intro"
                    rows="2"
                    class="form-control @error('intro') is-invalid @enderror"
                    placeholder="Brief highlight or executive summary of this activity..."
                  >{{ old('intro', $activity->intro) }}</textarea>
                  <div class="form-text">A concise introduction displayed on highlights, overview cards, and search results.</div>
                  @error('intro')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                <!-- Tags (Pre-filled + Custom Tags) -->
                <div class="mb-4">
                  <label class="form-label fw-semibold d-block">
                    <i class="bi bi-tags me-1 text-primary"></i> Activity Tags
                  </label>
                  <p class="text-secondary small mb-2">
                    Click any pre-filled thematic tags below to select/unselect, or add your own custom tags.
                  </p>
                  @php
                    $savedTags = (array) old('tags', $activity->tags ?? []);
                  @endphp
                  <!-- Predefined tags pills -->
                  <div class="d-flex flex-wrap gap-2 align-items-center mb-2" id="predefinedTagsContainer">
                    @foreach ($predefinedTags as $pTag)
                      @php
                        $isSelected = in_array($pTag, $savedTags);
                      @endphp
                      <label class="btn btn-sm rounded-pill tag-btn px-3 py-1 {{ $isSelected ? 'active btn-primary text-white border-primary' : 'btn-outline-secondary' }}" style="cursor: pointer; user-select: none;">
                        <input
                          type="checkbox"
                          name="tags[]"
                          value="{{ $pTag }}"
                          class="d-none tag-checkbox"
                          {{ $isSelected ? 'checked' : '' }}
                          onchange="toggleTagPill(this)"
                        />
                        <i class="bi {{ $isSelected ? 'bi-check-lg' : 'bi-plus-lg' }} me-1 tag-icon"></i>
                        <span>{{ $pTag }}</span>
                      </label>
                    @endforeach
                  </div>

                  <!-- Custom Tag Input -->
                  <div class="row g-2 align-items-center mt-1">
                    <div class="col-auto">
                      <div class="input-group input-group-sm" style="max-width: 360px;">
                        <span class="input-group-text bg-light"><i class="bi bi-plus-lg"></i> Custom Tag</span>
                        <input
                          type="text"
                          id="customTagInput"
                          class="form-control"
                          placeholder="e.g. Climate, Youth..."
                          onkeydown="if(event.key === 'Enter'){ event.preventDefault(); addCustomTag(); }"
                        />
                        <button type="button" class="btn btn-outline-primary" id="btnAddCustomTag" onclick="addCustomTag()">
                          Add
                        </button>
                      </div>
                    </div>
                    <div class="col-12">
                      <div id="customTagsList" class="d-flex flex-wrap gap-2 mt-1">
                        @foreach ($savedTags as $tagItem)
                          @if (! in_array($tagItem, $predefinedTags))
                            <span class="badge bg-secondary-subtle text-secondary-emphasis border px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2 custom-tag-badge">
                              <input type="hidden" name="tags[]" value="{{ $tagItem }}" />
                              <span>{{ $tagItem }}</span>
                              <button type="button" class="btn-close btn-close-xs" aria-label="Remove" onclick="this.closest('.custom-tag-badge').remove()"></button>
                            </span>
                          @endif
                        @endforeach
                      </div>
                    </div>
                  </div>
                  @error('tags')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                  @enderror
                </div>

                <!-- Description with Rich Text Editor -->
                <div class="mb-4">
                  <label for="description" class="form-label fw-semibold">
                    Description <span class="text-danger">*</span>
                  </label>
                  <!-- Quill Editor Container -->
                  <div id="quill-editor" class="bg-white">{!! old('description', $activity->description) !!}</div>
                  <!-- Hidden input to submit form -->
                  <textarea
                    id="description"
                    name="description"
                    class="d-none"
                    required
                  >{{ old('description', $activity->description) }}</textarea>
                  @error('description')
                    <div class="text-danger small mt-1">{{ $message }}</div>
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

                <!-- Evidence & Attachments Management -->
                <div class="card border-info-subtle mb-3 shadow-none">
                  <div class="card-header bg-info-subtle text-info-emphasis py-2 d-flex justify-content-between align-items-center">
                    <div>
                      <i class="bi bi-shield-check me-2"></i><strong>Evidence & Attachments Management</strong>
                    </div>
                    <button
                      type="button"
                      class="btn btn-sm btn-primary shadow-sm"
                      id="btnAddAttachmentRow"
                      onclick="addDynamicAttachmentRow()"
                    >
                      <i class="bi bi-plus-circle me-1"></i> Add More Attachment
                    </button>
                  </div>
                  <div class="card-body">

                    <!-- Existing Attachments List with Instant Removal Flag -->
                    @if ($activity->attachments->isNotEmpty())
                      <h6 class="fw-semibold mb-2 d-flex align-items-center justify-content-between">
                        <span>Existing Attachments ({{ $activity->attachments->count() }})</span>
                        <small class="text-secondary fw-normal">Select "Remove" on any attachment to delete it on update.</small>
                      </h6>
                      <div class="table-responsive mb-4">
                        <table class="table table-sm table-bordered align-middle mb-0 bg-white">
                          <thead class="table-light">
                            <tr>
                              <th>Type</th>
                              <th>Name / Title</th>
                              <th>File / Target</th>
                              <th class="text-center" style="width: 140px;">Action</th>
                            </tr>
                          </thead>
                          <tbody>
                            @foreach ($activity->attachments as $att)
                              <tr id="existing_att_row_{{ $att->id }}">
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
                                      class="form-check-input visually-hidden"
                                      type="checkbox"
                                      name="delete_attachment_ids[]"
                                      value="{{ $att->id }}"
                                      id="del_att_{{ $att->id }}"
                                      onchange="toggleExistingAttachmentDelete({{ $att->id }}, this.checked)"
                                    />
                                    <button
                                      type="button"
                                      id="del_att_btn_{{ $att->id }}"
                                      class="btn btn-outline-danger btn-sm px-2 py-1"
                                      onclick="clickExistingAttachmentDelete({{ $att->id }})"
                                      title="Remove attachment"
                                    >
                                      <i class="bi bi-trash me-1"></i> Remove
                                    </button>
                                  </div>
                                </td>
                              </tr>
                            @endforeach
                          </tbody>
                        </table>
                      </div>
                    @endif

                    <!-- Quick Web URL & Multi-file Upload -->
                    <div class="row g-3 mb-3 pb-3 border-bottom">
                      <!-- New Web URL -->
                      <div class="col-md-6">
                        <label for="evidence_url" class="form-label fw-semibold small">
                          <i class="bi bi-link-45deg me-1"></i>Add Web Link (Quick Add)
                        </label>
                        <input
                          type="url"
                          id="evidence_url"
                          name="evidence_url"
                          class="form-control form-control-sm @error('evidence_url') is-invalid @enderror"
                          placeholder="https://example.com/coverage-link"
                          value="{{ old('evidence_url', $activity->evidence_url) }}"
                        />
                        <div class="form-text small">External article, report link, or official publication.</div>
                        @error('evidence_url')
                          <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                      </div>

                      <!-- New Multiple Files -->
                      <div class="col-md-6">
                        <label for="attachment_files" class="form-label fw-semibold small">
                          <i class="bi bi-files me-1"></i>Upload New Files (Multiple)
                        </label>
                        <input
                          type="file"
                          id="attachment_files"
                          name="attachment_files[]"
                          class="form-control form-control-sm @error('attachment_files') is-invalid @enderror @error('attachment_files.*') is-invalid @enderror"
                          accept=".pdf,.doc,.docx,image/png,image/jpeg,image/webp,image/gif"
                          multiple
                        />
                        <div class="form-text small">Upload new <strong>PDF, Word (.doc, .docx)</strong>, or <strong>Images</strong> (Max 15MB each).</div>
                        @error('attachment_files')
                          <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @error('attachment_files.*')
                          <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                      </div>
                    </div>

                    <!-- Dynamic Attachments Repeater Section -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="fw-semibold text-secondary small text-uppercase">
                        <i class="bi bi-paperclip me-1"></i> Add More Attachments with Specific Types
                      </span>
                      <small class="text-muted">Specify individual attachment title, type, and file or link.</small>
                    </div>

                    <div id="dynamicAttachmentsContainer" class="d-flex flex-column gap-2">
                      <!-- Dynamic rows will be injected here -->
                    </div>

                    <div id="noAttachmentsNotice" class="text-center py-3 bg-light rounded border border-dashed text-secondary small">
                      <i class="bi bi-plus-circle-dotted fs-4 d-block mb-1 text-primary"></i>
                      Click <strong>"Add More Attachment"</strong> to attach additional documents, images, reports, or links with specific types.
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

@push('scripts')
  <!-- Quill 2.0 Rich Text Editor Script -->
  <script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>
  <script>
    // Initialize Quill Editor
    let quillInstance = null;
    document.addEventListener('DOMContentLoaded', function () {
      quillInstance = new Quill('#quill-editor', {
        theme: 'snow',
        placeholder: 'Detail the objectives, participating departments, outcomes, and impact...',
        modules: {
          toolbar: [
            [{ 'header': [1, 2, 3, false] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
            [{ 'color': [] }, { 'background': [] }],
            ['link', 'blockquote', 'code-block'],
            ['clean']
          ]
        }
      });

      // Synchronize Quill content to hidden textarea
      const hiddenTextarea = document.getElementById('description');
      quillInstance.on('text-change', function () {
        hiddenTextarea.value = quillInstance.root.innerHTML;
      });

      // On form submit, ensure description has latest HTML
      const editForm = document.getElementById('activityEditForm');
      if (editForm) {
        editForm.addEventListener('submit', function (e) {
          const text = quillInstance.getText().trim();
          if (!text) {
            hiddenTextarea.value = '';
          } else {
            hiddenTextarea.value = quillInstance.root.innerHTML;
          }
        });
      }

      // Expose globally for AI generator modal
      window.activityQuill = quillInstance;
    });

    // Tag pills toggle function
    function toggleTagPill(checkbox) {
      const label = checkbox.closest('.tag-btn');
      const icon = label.querySelector('.tag-icon');
      if (checkbox.checked) {
        label.classList.add('active', 'btn-primary', 'text-white', 'border-primary');
        label.classList.remove('btn-outline-secondary');
        if (icon) {
          icon.className = 'bi bi-check-lg me-1 tag-icon';
        }
      } else {
        label.classList.remove('active', 'btn-primary', 'text-white', 'border-primary');
        label.classList.add('btn-outline-secondary');
        if (icon) {
          icon.className = 'bi bi-plus-lg me-1 tag-icon';
        }
      }
    }

    // Add custom tag function
    function addCustomTag(providedTag) {
      const input = document.getElementById('customTagInput');
      const tagText = (providedTag || (input ? input.value : '')).trim();
      if (!tagText) return;

      // Check if it matches any predefined tag
      let matchedPredefined = false;
      document.querySelectorAll('.tag-checkbox').forEach(cb => {
        if (cb.value.toLowerCase() === tagText.toLowerCase()) {
          cb.checked = true;
          toggleTagPill(cb);
          matchedPredefined = true;
        }
      });

      if (matchedPredefined) {
        if (input) input.value = '';
        return;
      }

      // Check if already in custom tags list
      const list = document.getElementById('customTagsList');
      const existing = list.querySelectorAll('input[name="tags[]"]');
      for (let item of existing) {
        if (item.value.toLowerCase() === tagText.toLowerCase()) {
          if (input) input.value = '';
          return;
        }
      }

      // Create new tag badge
      const badge = document.createElement('span');
      badge.className = 'badge bg-secondary-subtle text-secondary-emphasis border px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2 custom-tag-badge';
      badge.innerHTML = `
        <input type="hidden" name="tags[]" value="${escapeHtml(tagText)}" />
        <span>${escapeHtml(tagText)}</span>
        <button type="button" class="btn-close btn-close-xs" aria-label="Remove" onclick="this.closest('.custom-tag-badge').remove()"></button>
      `;

      list.appendChild(badge);
      if (input) input.value = '';
    }

    // Existing Attachment Deletion Toggle
    function clickExistingAttachmentDelete(attId) {
      const checkbox = document.getElementById('del_att_' + attId);
      if (checkbox) {
        checkbox.checked = !checkbox.checked;
        toggleExistingAttachmentDelete(attId, checkbox.checked);
      }
    }

    function toggleExistingAttachmentDelete(attId, isDeleting) {
      const row = document.getElementById('existing_att_row_' + attId);
      const btn = document.getElementById('del_att_btn_' + attId);
      if (row) {
        if (isDeleting) {
          row.classList.add('deleted-row');
          if (btn) {
            btn.className = 'btn btn-danger btn-sm px-2 py-1';
            btn.innerHTML = '<i class="bi bi-arrow-counterclockwise me-1"></i> Undo';
          }
        } else {
          row.classList.remove('deleted-row');
          if (btn) {
            btn.className = 'btn btn-outline-danger btn-sm px-2 py-1';
            btn.innerHTML = '<i class="bi bi-trash me-1"></i> Remove';
          }
        }
      }
    }

    // Dynamic Attachments Repeater Logic
    let attachmentRowIndex = 0;

    function addDynamicAttachmentRow(defaults = {}) {
      const container = document.getElementById('dynamicAttachmentsContainer');
      const emptyNotice = document.getElementById('noAttachmentsNotice');
      if (emptyNotice) {
        emptyNotice.style.display = 'none';
      }

      const idx = attachmentRowIndex++;
      const type = defaults.type || 'pdf';
      const title = defaults.title || '';
      const url = defaults.url || '';

      const row = document.createElement('div');
      row.className = 'card border attachment-row p-3 mb-2 shadow-none bg-white';
      row.id = `attachment_row_${idx}`;
      row.innerHTML = `
        <div class="row g-2 align-items-center">
          <div class="col-md-2">
            <label class="form-label small fw-semibold text-secondary mb-1">Type</label>
            <select name="attachments[${idx}][type]" class="form-select form-select-sm attachment-type-select" onchange="handleAttachmentTypeChange(${idx}, this.value)">
              <option value="pdf" ${type === 'pdf' ? 'selected' : ''}>PDF (.pdf)</option>
              <option value="doc" ${type === 'doc' ? 'selected' : ''}>Word (.doc, .docx)</option>
              <option value="image" ${type === 'image' ? 'selected' : ''}>Image (JPG, PNG)</option>
              <option value="link" ${type === 'link' ? 'selected' : ''}>Web Link / URL</option>
              <option value="report" ${type === 'report' ? 'selected' : ''}>Report / Publication</option>
              <option value="other" ${type === 'other' ? 'selected' : ''}>Other</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold text-secondary mb-1">Title / Caption</label>
            <input type="text" name="attachments[${idx}][title]" class="form-control form-control-sm" placeholder="e.g. Activity Report, Photos..." value="${escapeHtml(title)}" />
          </div>
          <div class="col-md-5" id="attachment_source_${idx}">
            ${renderAttachmentSourceInput(idx, type, url)}
          </div>
          <div class="col-md-1 text-end pt-md-3">
            <button type="button" class="btn btn-outline-danger btn-sm w-100" title="Remove Attachment" onclick="removeAttachmentRow('attachment_row_${idx}')">
              <i class="bi bi-trash"></i>
            </button>
          </div>
        </div>
      `;

      container.appendChild(row);
    }

    function renderAttachmentSourceInput(idx, type, url = '') {
      if (type === 'link') {
        return `
          <label class="form-label small fw-semibold text-secondary mb-1">Web Link / URL</label>
          <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="bi bi-globe"></i></span>
            <input type="url" name="attachments[${idx}][url]" class="form-control form-control-sm" placeholder="https://example.com/doc" value="${escapeHtml(url)}" />
          </div>
        `;
      }

      let accept = '.pdf,.doc,.docx,image/*';
      if (type === 'pdf') accept = '.pdf';
      else if (type === 'doc') accept = '.doc,.docx';
      else if (type === 'image') accept = 'image/png,image/jpeg,image/webp,image/gif';

      return `
        <label class="form-label small fw-semibold text-secondary mb-1">Choose File</label>
        <div class="input-group input-group-sm">
          <input type="file" name="attachments[${idx}][file]" class="form-control form-control-sm" accept="${accept}" />
          <button type="button" class="btn btn-outline-secondary btn-sm" title="Clear chosen file" onclick="clearAttachmentFile(this)">
            <i class="bi bi-x-circle"></i>
          </button>
        </div>
      `;
    }

    function handleAttachmentTypeChange(idx, newType) {
      const sourceCol = document.getElementById(`attachment_source_${idx}`);
      if (sourceCol) {
        sourceCol.innerHTML = renderAttachmentSourceInput(idx, newType);
      }
    }

    function clearAttachmentFile(button) {
      const fileInput = button.closest('.input-group')?.querySelector('input[type="file"]');
      if (fileInput) {
        fileInput.value = '';
      }
    }

    function removeAttachmentRow(rowId) {
      const row = document.getElementById(rowId);
      if (row) {
        row.remove();
      }
      const container = document.getElementById('dynamicAttachmentsContainer');
      const emptyNotice = document.getElementById('noAttachmentsNotice');
      if (container && container.children.length === 0 && emptyNotice) {
        emptyNotice.style.display = 'block';
      }
    }

    function escapeHtml(text) {
      if (!text) return '';
      const div = document.createElement('div');
      div.innerText = text;
      return div.innerHTML;
    }
  </script>
@endpush
