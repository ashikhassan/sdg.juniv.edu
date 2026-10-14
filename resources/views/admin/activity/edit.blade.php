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
    .attachment-card {
      transition: all 0.2s ease-in-out;
      background-color: #ffffff;
    }
    .attachment-card:hover {
      border-color: #0d6efd !important;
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
          <h1 class="mb-0 fs-3">Edit Activity / Program</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('activities.index') }}">Activities / Programs</a></li>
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
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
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

      <form id="activityEditForm" action="{{ route('activities.update', $activity) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-4">

          <!-- Left Column (Title, Intro / Summary, Description, Attachments) -->
          <div class="col-lg-9 offset-lg-1">

            <div class="card shadow-sm border-0 mb-4">
              <div class="card-header bg-primary text-white py-3">
                <h5 class="card-title mb-0 fw-bold">
                  <i class="bi bi-pencil-square me-2"></i>Edit Activity / Program: {{ $activity->title }}
                </h5>
              </div>
              <div class="card-body p-4">
                <!-- 1. Activity Title -->
                <div class="mb-4">
                  <label for="title" class="form-label fw-semibold">
                    Activity / Program Title <span class="text-danger">*</span>
                  </label>
                  <input
                    type="text"
                    id="title"
                    name="title"
                    class="form-control form-control-lg @error('title') is-invalid @enderror"
                    placeholder="Enter descriptive title"
                    value="{{ old('title', $activity->title) }}"
                    required
                  />
                  @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>
                <!-- 2. Intro / Summary -->
                <div class="mb-4">
                  <label for="intro" class="form-label fw-semibold">
                    Intro / Summary <span class="text-secondary small fw-normal">(1-2 sentences overview)</span>
                  </label>
                  <textarea
                    id="intro"
                    name="intro"
                    rows="2"
                    class="form-control @error('intro') is-invalid @enderror"
                    placeholder="Brief highlight or executive summary of the activity/program..."
                  >{{ old('intro', $activity->intro) }}</textarea>
                  <div class="form-text">A concise introduction displayed on highlights, overview cards, and search results.</div>
                  @error('intro')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                <!-- 3. Description (Rich Text Editor) -->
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

                <!-- 5. Activity Tags Card (Mapped to Tags Table) -->
                <div class="card shadow-sm border-0 mb-4">
                  <div class="card-header bg-white py-3">
                    <h6 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                      <i class="bi bi-tags text-primary"></i>
                      <span>Activity Tags</span>
                    </h6>
                  </div>
                  <div class="card-body p-3">
                    <p class="text-secondary small mb-2">
                      Click pre-filled thematic tags or add custom keywords.
                    </p>

                    @php
                      $existingTagNames = $activity->tags->pluck('name')->all();
                      $activeTagNames = (array) old('tags', $existingTagNames);
                    @endphp

                    <!-- Predefined Tags Pills -->
                    <div class="d-flex flex-wrap gap-2 align-items-center mb-3" id="predefinedTagsContainer">
                      @foreach ($predefinedTags as $pTag)
                        @php
                          $isSelected = in_array($pTag, $activeTagNames);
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
                    <label class="form-label small fw-semibold text-secondary mb-1">Add Custom Tag</label>
                    <div class="input-group input-group-sm mb-2">
                      <input
                        type="text"
                        id="customTagInput"
                        class="form-control"
                        placeholder="Type tag & press Add..."
                        onkeydown="if(event.key === 'Enter'){ event.preventDefault(); addCustomTag(); }"
                      />
                      <button type="button" class="btn btn-outline-primary" id="btnAddCustomTag" onclick="addCustomTag()">
                        Add
                      </button>
                    </div>

                    <div id="customTagsList" class="d-flex flex-wrap gap-2">
                      @foreach ($activeTagNames as $tagItem)
                        @if (! in_array($tagItem, $predefinedTags))
                          <span class="badge bg-secondary-subtle text-secondary-emphasis border px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2 custom-tag-badge">
                            <input type="hidden" name="tags[]" value="{{ $tagItem }}" />
                            <span>{{ $tagItem }}</span>
                            <button type="button" class="btn-close btn-close-xs" aria-label="Remove" onclick="this.closest('.custom-tag-badge').remove()"></button>
                          </span>
                        @endif
                      @endforeach
                    </div>
                    @error('tags')
                      <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                  </div>
                </div>

                <!-- 6. Activity Types Card -->
                <div class="card shadow-sm border-0 mb-4">
                  <div class="card-header bg-white py-3">
                    <h6 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
                      <i class="bi bi-grid text-primary"></i>
                      <span>Activity Types <span class="text-danger">*</span></span>
                    </h6>
                  </div>
                  <div class="card-body p-3">
                    @php
                      $selectedTypes = old('activity_types', $activity->activity_types ?? []);
                    @endphp
                    <p class="text-secondary small mb-2">Select all classifications that apply:</p>
                    <div class="d-flex flex-column gap-2">
                      @foreach ($activityTypes as $key => $label)
                        <div class="form-check">
                          <input
                            class="form-check-input"
                            type="checkbox"
                            name="activity_types[]"
                            value="{{ $key }}"
                            id="type_{{ Str::slug($key) }}"
                            {{ is_array($selectedTypes) && in_array($key, $selectedTypes) ? 'checked' : '' }}
                          />
                          <label class="form-check-label small" for="type_{{ Str::slug($key) }}">
                            {{ $label }}
                          </label>
                        </div>
                      @endforeach
                    </div>
                    @error('activity_types')
                      <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror
                  </div>
                </div>

                <!-- 7. SDG Goals Card -->
                @include('admin.activity.partials.sdg-selector', [
                  'allSdgs' => $allSdgs,
                  'selectedSdgs' => old('sdg_goals', $activity->sdg_goals ?? [])
                ])

                <!-- 4. Evidence & Attachments (Single Compiled Section with Detailed Attachments) -->
                <div class="card border shadow-none bg-light-subtle mb-4">
                  <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                      <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check text-primary fs-5"></i>
                        <span>Evidence & Attachments</span>
                      </h6>
                      <small class="text-secondary">Manage existing attachments and add new supporting evidence with type & title.</small>
                    </div>
                    <button
                      type="button"
                      class="btn btn-sm btn-primary shadow-sm"
                      id="btnAddAttachmentRow"
                      onclick="addDynamicAttachmentRow()"
                    >
                      <i class="bi bi-plus-circle me-1"></i> Add Attachment
                    </button>
                  </div>
                  <div class="card-body p-3">

                    <!-- Existing Attachments Table -->
                    @if ($activity->attachments->isNotEmpty())
                      <h6 class="fw-semibold mb-2 d-flex align-items-center justify-content-between small text-secondary text-uppercase">
                        <span>Current Attachments ({{ $activity->attachments->count() }})</span>
                        <small class="text-muted fw-normal text-none">Click "Remove" to delete any item upon save.</small>
                      </h6>
                      <div class="table-responsive mb-4">
                        <table class="table table-sm table-bordered align-middle mb-0 bg-white">
                          <thead class="table-light">
                            <tr>
                              <th>Type</th>
                              <th>Title / Caption</th>
                              <th>Target / File</th>
                              <th class="text-center" style="width: 130px;">Action</th>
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
                                      {{ Str::limit($att->url, 35) }} <i class="bi bi-box-arrow-up-right ms-1"></i>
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

                    <!-- Add New Detailed Attachments -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="fw-semibold text-secondary small text-uppercase">
                        <i class="bi bi-plus-circle me-1"></i> Add New Attachments
                      </span>
                    </div>

                    <div id="dynamicAttachmentsContainer" class="d-flex flex-column gap-3">
                      <!-- Dynamic rows will be injected here -->
                    </div>

                    <div id="noAttachmentsNotice" class="text-center py-4 bg-white rounded border border-dashed text-secondary small" style="display: none;">
                      <i class="bi bi-paperclip fs-3 d-block mb-1 text-primary"></i>
                      No new attachments added. Click <strong>"Add Attachment"</strong> to attach more files or links with specific types.
                    </div>

                  </div>
                </div>

                <!-- Sticky Action & Moderation Panel -->
                <div class="card shadow-sm border-0 mb-4" style="top: 20px; z-index: 10;">
                  <div class="card-header bg-white py-3 fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-send-check text-success"></i>
                    <span>Publishing & Actions</span>
                  </div>
                  <div class="card-body p-3">

                    @if (auth()->user()->canModerate())
                      <!-- Moderator Status Override Panel -->
                      <div class="mb-3 p-2 rounded bg-warning-subtle border border-warning-subtle">
                        <label class="form-label fw-bold text-warning-emphasis small mb-1">
                          <i class="bi bi-shield-shaded me-1"></i>Moderation Status
                        </label>
                        <select name="status" class="form-select form-select-sm mb-2">
                          @foreach ($statuses as $statusCode => $statusLabel)
                            <option value="{{ $statusCode }}" {{ old('status', $activity->status) === $statusCode ? 'selected' : '' }}>
                              {{ $statusLabel }}
                            </option>
                          @endforeach
                        </select>

                        <label class="form-label fw-semibold text-secondary small mb-1">Moderator Feedback</label>
                        <input
                          type="text"
                          name="moderation_comment"
                          class="form-control form-control-sm"
                          placeholder="Comment for user (optional)..."
                          value="{{ old('moderation_comment', $activity->moderation_comment) }}"
                        />
                      </div>
                    @endif

                    <div class="d-grid gap-2">
                      <button type="submit" class="btn btn-primary py-2 fw-semibold">
                        <i class="bi bi-check-lg me-1"></i> Update Activity / Program
                      </button>
                      <a href="{{ route('activities.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i> Back to All Activities
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </form>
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

      const card = document.createElement('div');
      card.className = 'card border attachment-card p-3 shadow-none';
      card.id = `attachment_row_${idx}`;
      card.innerHTML = `
        <div class="row g-2 align-items-center">
          <div class="col-md-3">
            <label class="form-label small fw-semibold text-secondary mb-1">Attachment Type</label>
            <select name="attachments[${idx}][type]" class="form-select form-select-sm" onchange="handleAttachmentTypeChange(${idx}, this.value)">
              <option value="pdf" ${type === 'pdf' ? 'selected' : ''}>PDF Document (.pdf)</option>
              <option value="doc" ${type === 'doc' ? 'selected' : ''}>Word Document (.doc, .docx)</option>
              <option value="image" ${type === 'image' ? 'selected' : ''}>Image (JPG, PNG, WebP)</option>
              <option value="link" ${type === 'link' ? 'selected' : ''}>Web Link / URL</option>
              <option value="report" ${type === 'report' ? 'selected' : ''}>Report / Publication</option>
              <option value="other" ${type === 'other' ? 'selected' : ''}>Other</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-semibold text-secondary mb-1">Title / Caption</label>
            <input type="text" name="attachments[${idx}][title]" class="form-control form-control-sm" placeholder="e.g. Assessment Report, Photos, Notice" value="${escapeHtml(title)}" />
          </div>
          <div class="col-md-4" id="attachment_source_${idx}">
            ${renderAttachmentSourceInput(idx, type, url)}
          </div>
          <div class="col-md-1 text-end pt-md-3">
            <button type="button" class="btn btn-outline-danger btn-sm w-100" title="Remove Attachment" onclick="removeAttachmentRow('attachment_row_${idx}')">
              <i class="bi bi-trash"></i>
            </button>
          </div>
        </div>
      `;

      container.appendChild(card);
    }

    function renderAttachmentSourceInput(idx, type, url = '') {
      if (type === 'link') {
        return `
          <label class="form-label small fw-semibold text-secondary mb-1">Web Link / URL</label>
          <div class="input-group input-group-sm">
            <span class="input-group-text"><i class="bi bi-globe"></i></span>
            <input type="url" name="attachments[${idx}][url]" class="form-control form-control-sm" placeholder="https://example.com/coverage" value="${escapeHtml(url)}" />
          </div>
        `;
      }

      let accept = '.pdf,.doc,.docx,image/*';
      if (type === 'pdf') accept = '.pdf';
      else if (type === 'doc') accept = '.doc,.docx';
      else if (type === 'image') accept = 'image/png,image/jpeg,image/webp,image/gif';

      return `
        <label class="form-label small fw-semibold text-secondary mb-1">Select File</label>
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
