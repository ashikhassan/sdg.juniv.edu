@php
  $isEdit = $activity->exists;
  $user = auth()->user();
  $canModerate = $user->canModerate();
  $selectedTypes = (array) old('activity_types', $activity->activity_types ?? []);
  $selectedTags = (array) old('tags', $isEdit ? $activity->tags->pluck('name')->all() : []);
  $customTags = array_values(array_filter($selectedTags, fn ($tag) => ! in_array($tag, $predefinedTags, true)));
  $descriptionHtml = \App\Support\HtmlSanitizer::clean(old('description', $activity->description));
  $resubmits = $isEdit && ! $canModerate && in_array($activity->status, [
    \App\Models\Activity::STATUS_NEED_CONNECTION,
    \App\Models\Activity::STATUS_REJECT,
    \App\Models\Activity::STATUS_PUBLISH,
  ], true);
@endphp

<div class="form-shell">

  @if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm d-flex gap-2 mb-4" role="alert">
      <i class="bi bi-exclamation-octagon-fill fs-5"></i>
      <div>
        <strong>Please fix {{ $errors->count() }} {{ Str::plural('problem', $errors->count()) }} before saving:</strong>
        <ul class="mb-0 mt-1 small">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    </div>
  @endif

  @if ($isEdit && $activity->moderation_comment && ! $activity->isPublished())
    <div class="alert alert-warning border-0 shadow-sm d-flex gap-3 mb-4">
      <i class="bi bi-chat-left-quote-fill fs-4"></i>
      <div>
        <div class="fw-bold mb-1">Reviewer feedback · {{ $statuses[$activity->status] ?? $activity->status }}</div>
        <div style="white-space: pre-line;">{{ $activity->moderation_comment }}</div>
        @if ($resubmits)
          <div class="small mt-2 opacity-75"><i class="bi bi-arrow-repeat me-1"></i>Saving your changes sends the activity back to the review queue as <strong>Pending</strong>.</div>
        @endif
      </div>
    </div>
  @endif

  @include('admin.activity.partials.ai-generator-modal')

  <form
    id="activityForm"
    action="{{ $isEdit ? route('activities.update', $activity) : route('activities.store') }}"
    method="POST"
    enctype="multipart/form-data"
  >
    @csrf
    @if ($isEdit)
      @method('PUT')
    @endif

    {{-- 1. Basics --}}
    <section class="form-section" id="section-basics">
      <div class="form-section-header">
        <span class="step-badge">1</span>
        <div>
          <h2 class="section-title">Activity details</h2>
          <p class="section-help">What happened, in a sentence and in full.</p>
        </div>
      </div>
      <div class="form-section-body">
        <div class="mb-4">
          <div class="d-flex justify-content-between align-items-end">
            <label for="title" class="form-label form-label-strong">Title <span class="text-danger">*</span></label>
            <span class="char-counter" data-counter-for="title" data-max="255"></span>
          </div>
          <input
            type="text"
            id="title"
            name="title"
            maxlength="255"
            class="form-control form-control-lg @error('title') is-invalid @enderror"
            placeholder="e.g. Bird Fair 2025: opening the campus wetlands to the public"
            value="{{ old('title', $activity->title) }}"
            required
          />
          @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div class="mb-4">
          <div class="d-flex justify-content-between align-items-end">
            <label for="intro" class="form-label form-label-strong">Summary <span class="text-secondary fw-normal">· optional</span></label>
            <span class="char-counter" data-counter-for="intro" data-max="1000"></span>
          </div>
          <textarea
            id="intro"
            name="intro"
            rows="2"
            maxlength="1000"
            class="form-control @error('intro') is-invalid @enderror"
            placeholder="One or two sentences shown on cards, search results and the newsletter."
          >{{ old('intro', $activity->intro) }}</textarea>
          @error('intro')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div>
          <label class="form-label form-label-strong" for="description">Full description <span class="text-danger">*</span></label>
          <div id="quill-editor">{!! $descriptionHtml !!}</div>
          <textarea id="description" name="description" class="d-none">{{ $descriptionHtml }}</textarea>
          <div id="descriptionError" class="text-danger small mt-1 {{ $errors->has('description') ? '' : 'd-none' }}">
            {{ $errors->first('description') ?: 'Please write a description.' }}
          </div>
          <div class="form-text">Objectives, participating departments, outcomes and impact.</div>
        </div>
      </div>
    </section>

    {{-- 2. Classification --}}
    <section class="form-section" id="section-classification">
      <div class="form-section-header">
        <span class="step-badge">2</span>
        <div>
          <h2 class="section-title">Type &amp; themes</h2>
          <p class="section-help">How the activity is classified and found.</p>
        </div>
      </div>
      <div class="form-section-body">
        <label class="form-label form-label-strong d-block">Activity type <span class="text-danger">*</span> <span class="text-secondary fw-normal small">· select all that apply</span></label>
        <div class="d-flex flex-wrap gap-2 mb-1">
          @foreach ($activityTypes as $key => $label)
            <span>
              <input
                class="choice-chip-input"
                type="checkbox"
                name="activity_types[]"
                value="{{ $key }}"
                id="type_{{ Str::slug($key) }}"
                @checked(in_array($key, $selectedTypes, true))
              />
              <label class="choice-chip" for="type_{{ Str::slug($key) }}">
                <i class="bi bi-plus-lg chip-plus"></i><i class="bi bi-check-lg chip-check"></i>{{ $label }}
              </label>
            </span>
          @endforeach
        </div>
        @error('activity_types')
          <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror

        <hr class="my-4 opacity-10">

        <label class="form-label form-label-strong d-block">Tags <span class="text-secondary fw-normal small">· optional</span></label>
        <div class="d-flex flex-wrap gap-2 mb-3" id="predefinedTagsContainer">
          @foreach ($predefinedTags as $pTag)
            <span>
              <input
                class="choice-chip-input tag-checkbox"
                type="checkbox"
                name="tags[]"
                value="{{ $pTag }}"
                id="tag_{{ Str::slug($pTag) }}"
                @checked(in_array($pTag, $selectedTags, true))
              />
              <label class="choice-chip" for="tag_{{ Str::slug($pTag) }}">
                <i class="bi bi-hash"></i>{{ $pTag }}
              </label>
            </span>
          @endforeach
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
          <div class="input-group input-group-sm" style="max-width: 320px;">
            <input
              type="text"
              id="customTagInput"
              class="form-control"
              placeholder="Add your own tag…"
              maxlength="50"
              onkeydown="if (event.key === 'Enter') { event.preventDefault(); addCustomTag(); }"
            />
            <button type="button" class="btn btn-outline-primary" id="btnAddCustomTag" onclick="addCustomTag()">
              <i class="bi bi-plus-lg"></i> Add
            </button>
          </div>
          <div id="customTagsList" class="d-flex flex-wrap gap-2">
            @foreach ($customTags as $tagItem)
              <span class="custom-tag-badge">
                <input type="hidden" name="tags[]" value="{{ $tagItem }}" />
                <span>#{{ $tagItem }}</span>
                <button type="button" class="btn-close" aria-label="Remove tag {{ $tagItem }}" onclick="this.closest('.custom-tag-badge').remove()"></button>
              </span>
            @endforeach
          </div>
        </div>
        @error('tags')
          <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
      </div>
    </section>

    {{-- 3. SDGs --}}
    @include('admin.activity.partials.sdg-selector', [
      'step' => 3,
      'allSdgs' => $allSdgs,
      'selectedSdgs' => old('sdg_goals', $activity->sdg_goals ?? []),
    ])

    {{-- 4. Evidence --}}
    <section class="form-section" id="section-evidence">
      <div class="form-section-header">
        <span class="step-badge">4</span>
        <div class="flex-grow-1">
          <h2 class="section-title">Evidence &amp; attachments</h2>
          <p class="section-help">Reports, photos, certificates or links that prove the activity took place. The first image becomes the cover.</p>
        </div>
        <button type="button" class="btn btn-sm btn-primary rounded-pill" id="btnAddAttachmentRow" onclick="addDynamicAttachmentRow()">
          <i class="bi bi-plus-lg me-1"></i>Add
        </button>
      </div>
      <div class="form-section-body">
        @if ($isEdit && $activity->attachments->isNotEmpty())
          <div class="small text-secondary fw-semibold text-uppercase mb-2">Current ({{ $activity->attachments->count() }})</div>
          <div class="d-flex flex-column gap-2 mb-4">
            @foreach ($activity->attachments as $att)
              <div class="existing-attachment" id="existing_att_row_{{ $att->id }}">
                <span class="file-icon">
                  @if ($att->isImage() && $att->file_path)
                    <img src="{{ $att->targetUrl() }}" alt="" loading="lazy">
                  @else
                    <i class="bi {{ $att->iconClass() }}"></i>
                  @endif
                </span>
                <div class="flex-grow-1" style="min-width: 0;">
                  <div class="attachment-name fw-semibold small text-truncate">{{ $att->title ?? $att->file_name ?? $att->url }}</div>
                  <a href="{{ $att->targetUrl() }}" target="_blank" rel="noopener" class="media-meta text-decoration-none text-truncate d-block">
                    @if ($att->isLink())
                      <i class="bi bi-box-arrow-up-right me-1"></i>{{ Str::limit($att->url, 60) }}
                    @else
                      <i class="bi bi-download me-1"></i>{{ $att->file_name }}{{ $att->formattedSize() ? ' · '.$att->formattedSize() : '' }}
                    @endif
                  </a>
                </div>
                <span class="badge text-bg-light border text-uppercase d-none d-sm-inline">{{ $att->type }}</span>
                <input class="d-none" type="checkbox" name="delete_attachment_ids[]" value="{{ $att->id }}" id="del_att_{{ $att->id }}" />
                <button type="button" id="del_att_btn_{{ $att->id }}" class="btn btn-sm btn-outline-danger" onclick="toggleExistingAttachmentDelete({{ $att->id }})" title="Remove on save">
                  <i class="bi bi-trash"></i>
                </button>
              </div>
            @endforeach
          </div>
          <div class="small text-secondary fw-semibold text-uppercase mb-2">Add new</div>
        @endif

        <div id="dynamicAttachmentsContainer" class="d-flex flex-column gap-2"></div>

        <button type="button" id="noAttachmentsNotice" class="empty-state w-100 border rounded-3 bg-transparent py-4" style="border-style: dashed !important; display: none;" onclick="addDynamicAttachmentRow()">
          <i class="bi bi-cloud-arrow-up d-block mb-1"></i>
          <span class="small">No new attachments. <strong class="text-primary">Add a file or link</strong></span>
        </button>
      </div>
    </section>

    {{-- Sticky actions --}}
    <div class="form-action-bar">
      @if ($canModerate)
        <div class="moderator-panel mb-3">
          <div class="row g-2 align-items-end">
            <div class="{{ $isEdit ? 'col-md-4' : 'col-md-6' }}">
              <label class="form-label small fw-semibold mb-1" for="status"><i class="bi bi-shield-check me-1"></i>Status</label>
              <select name="status" id="status" class="form-select form-select-sm">
                @foreach ($statuses as $statusCode => $statusLabel)
                  <option value="{{ $statusCode }}" @selected(old('status', $isEdit ? $activity->status : \App\Models\Activity::STATUS_PUBLISH) === $statusCode)>{{ $statusLabel }}</option>
                @endforeach
              </select>
            </div>
            @if ($isEdit)
              <div class="col-md-8">
                <label class="form-label small fw-semibold mb-1" for="moderation_comment">Feedback to author <span class="fw-normal text-secondary">· optional</span></label>
                <input type="text" name="moderation_comment" id="moderation_comment" maxlength="2000" class="form-control form-control-sm" value="{{ old('moderation_comment', $activity->moderation_comment) }}" placeholder="Shown to the author on their activity" />
              </div>
            @else
              <div class="col-md-6 small text-secondary">As a reviewer you can publish straight away or keep it in the queue.</div>
            @endif
          </div>
        </div>
      @endif

      <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="small text-secondary me-auto">
          @if (! $canModerate)
            <i class="bi bi-info-circle me-1"></i>
            {{ $isEdit && ! $resubmits ? 'Changes are saved to your submission.' : 'Submissions are reviewed by a moderator before publishing.' }}
          @endif
        </div>
        <a href="{{ $isEdit ? route('activities.show', $activity) : route('activities.index') }}" class="btn btn-light">Cancel</a>
        <button type="submit" class="btn btn-primary px-4" id="activitySubmitButton">
          <i class="bi bi-check2-circle me-1"></i>
          {{ $isEdit ? ($resubmits ? 'Save & resubmit' : 'Save changes') : ($canModerate ? 'Save activity' : 'Submit for review') }}
        </button>
      </div>
    </div>
  </form>
</div>

@include('admin.activity.partials.form-scripts')
