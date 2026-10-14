@php
  $selectedIds = array_values((array) old('featured', $selectedIds));
  $monthValue = old('month') ? substr(old('month'), 0, 7) : $newsletter->month->format('Y-m');
  $maxFeatured = \App\Models\Newsletter::MAX_FEATURED;
  $candidateData = $candidates->map(fn ($candidate) => [
    'id' => $candidate->id,
    'title' => $candidate->title,
    'date' => ($candidate->reviewed_at ?? $candidate->created_at)->format('d M Y'),
    'cover' => $candidate->coverImage()?->targetUrl(),
    'inMonth' => (bool) $candidate->in_month,
  ])->values();
@endphp

<div class="form-shell">
  @if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm" role="alert">
      <i class="bi bi-exclamation-octagon-fill me-2"></i>
      <strong>Please fix the following:</strong>
      <ul class="mb-0 mt-1 small">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- 1. Issue --}}
  <section class="form-section">
    <div class="form-section-header">
      <span class="step-badge">1</span>
      <div>
        <h2 class="section-title">Issue</h2>
        <p class="section-help">Which month this newsletter covers.</p>
      </div>
    </div>
    <div class="form-section-body">
      <div class="row g-3">
        <div class="col-md-4">
          <label for="month" class="form-label form-label-strong">Month <span class="text-danger">*</span></label>
          <input type="month" id="month" name="month" class="form-control @error('month') is-invalid @enderror" value="{{ $monthValue }}" max="{{ now()->format('Y-m') }}" data-reload-url="{{ $reloadUrl }}" required>
          @error('month') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-8">
          <label for="title" class="form-label form-label-strong">Title <span class="text-danger">*</span></label>
          <input type="text" id="title" name="title" maxlength="255" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $newsletter->title) }}" required>
          @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-12">
          <div class="d-flex justify-content-between align-items-end">
            <label for="intro" class="form-label form-label-strong">Editor's note <span class="text-secondary fw-normal">· optional</span></label>
            <span class="char-counter" id="introCounter"></span>
          </div>
          <textarea id="intro" name="intro" rows="3" maxlength="2000" class="form-control @error('intro') is-invalid @enderror" placeholder="A short welcome printed on the first page.">{{ old('intro', $newsletter->intro) }}</textarea>
          @error('intro') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
      </div>
    </div>
  </section>

  {{-- 2. Featured lineup --}}
  <section class="form-section">
    <div class="form-section-header">
      <span class="step-badge">2</span>
      <div class="flex-grow-1">
        <h2 class="section-title">Featured lineup</h2>
        <p class="section-help">Story 1 gets the cover spot. Use the arrows to reorder.</p>
      </div>
      <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis fs-6 px-3" id="featuredCounter">0 / {{ $maxFeatured }}</span>
    </div>
    <div class="form-section-body">
      <div id="featuredInputs"></div>
      <ol class="list-unstyled d-flex flex-column gap-2 mb-0" id="lineup"></ol>
      <div id="lineupEmpty" class="text-secondary small border rounded-3 p-3 text-center" style="border-style: dashed !important;">
        Pick activities below to feature them here.
      </div>
      @error('featured') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
      @error('featured.*') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
    </div>
  </section>

  {{-- 3. Candidates --}}
  <section class="form-section">
    <div class="form-section-header">
      <span class="step-badge">3</span>
      <div class="flex-grow-1">
        <h2 class="section-title">Published activities</h2>
        <p class="section-help">This month's activities are listed first. Anything from this month you don't feature is added as a link.</p>
      </div>
      <input type="search" id="candidateSearch" class="form-control form-control-sm" style="max-width: 220px;" placeholder="Filter by title…" aria-label="Filter activities">
    </div>
    <div class="form-section-body">
      <div class="row g-2" id="candidateGrid">
        @forelse ($candidateData as $candidate)
          <div class="col-md-6" data-candidate-title="{{ Str::lower($candidate['title']) }}">
            <button type="button" class="existing-attachment w-100 text-start candidate-option" data-candidate-id="{{ $candidate['id'] }}" onclick="toggleFeatured('{{ $candidate['id'] }}')">
              <span class="file-icon">
                @if ($candidate['cover'])
                  <img src="{{ $candidate['cover'] }}" alt="" loading="lazy">
                @else
                  <i class="bi bi-image text-secondary"></i>
                @endif
              </span>
              <span class="flex-grow-1" style="min-width: 0;">
                <span class="d-block fw-semibold small text-truncate text-body-emphasis">{{ $candidate['title'] }}</span>
                <span class="media-meta">
                  {{ $candidate['date'] }}
                  @if ($candidate['inMonth'])
                    · <span class="text-success fw-semibold">this month</span>
                  @endif
                </span>
              </span>
              <span class="candidate-state badge rounded-pill bg-body-tertiary text-body-secondary"><i class="bi bi-plus-lg"></i></span>
            </button>
          </div>
        @empty
          <div class="col-12 empty-state py-4">
            <i class="bi bi-inbox d-block mb-2"></i>
            No published activities yet.
          </div>
        @endforelse
      </div>
    </div>
  </section>

  {{-- 4. Linked --}}
  <section class="form-section">
    <div class="form-section-header">
      <span class="step-badge">4</span>
      <div>
        <h2 class="section-title">Also included as links</h2>
        <p class="section-help">Published this month and not featured: <strong id="linkedCount">0</strong>.</p>
      </div>
    </div>
    <div class="form-section-body pt-0">
      <ul class="small mb-0 ps-3" id="linkedList"></ul>
    </div>
  </section>

  <div class="form-action-bar d-flex flex-wrap align-items-center gap-2">
    <span class="small text-secondary me-auto"><i class="bi bi-info-circle me-1"></i>After saving, preview or download the PDF from the newsletter list.</span>
    <a href="{{ route('newsletters.index') }}" class="btn btn-light">Cancel</a>
    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check2-circle me-1"></i>{{ $submitLabel }}</button>
  </div>
</div>

@push('styles')
<style>
  .candidate-option.is-selected { border-color: var(--bs-primary); background: var(--bs-primary-bg-subtle); }
  .candidate-option:disabled { opacity: 0.5; cursor: not-allowed; }
  .lineup-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.55rem 0.75rem; border-radius: var(--sdg-radius-sm); background: var(--bs-tertiary-bg); }
  .lineup-item .lineup-pos { width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; background: var(--bs-primary); color: #fff; flex-shrink: 0; }
  .lineup-item:first-child .lineup-pos { background: #f28c38; }
</style>
@endpush

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const maxFeatured = {{ $maxFeatured }};
    const candidates = @json($candidateData);
    const byId = Object.fromEntries(candidates.map(c => [c.id, c]));
    const selected = @json($selectedIds).filter(id => byId[id]);

    const esc = text => { const d = document.createElement('div'); d.textContent = text ?? ''; return d.innerHTML; };

    function render() {
      document.getElementById('featuredInputs').innerHTML = selected
        .map(id => `<input type="hidden" name="featured[]" value="${esc(id)}">`).join('');

      document.getElementById('lineup').innerHTML = selected.map((id, index) => `
        <li class="lineup-item">
          <span class="lineup-pos">${index + 1}</span>
          <span class="flex-grow-1 small fw-semibold text-truncate">${esc(byId[id].title)}${index === 0 ? ' <span class="badge bg-warning-subtle text-warning-emphasis ms-1">Cover story</span>' : ''}</span>
          <button type="button" class="btn btn-sm btn-light" onclick="moveFeatured(${index}, -1)" ${index === 0 ? 'disabled' : ''} aria-label="Move up"><i class="bi bi-arrow-up"></i></button>
          <button type="button" class="btn btn-sm btn-light" onclick="moveFeatured(${index}, 1)" ${index === selected.length - 1 ? 'disabled' : ''} aria-label="Move down"><i class="bi bi-arrow-down"></i></button>
          <button type="button" class="btn btn-sm btn-outline-danger" onclick="toggleFeatured('${esc(id)}')" aria-label="Remove"><i class="bi bi-x-lg"></i></button>
        </li>`).join('');
      document.getElementById('lineupEmpty').hidden = selected.length > 0;
      document.getElementById('featuredCounter').textContent = `${selected.length} / ${maxFeatured}`;

      document.querySelectorAll('.candidate-option').forEach(button => {
        const isSelected = selected.includes(button.dataset.candidateId);
        button.classList.toggle('is-selected', isSelected);
        button.disabled = !isSelected && selected.length >= maxFeatured;
        button.querySelector('.candidate-state').innerHTML = isSelected
          ? `#${selected.indexOf(button.dataset.candidateId) + 1}`
          : '<i class="bi bi-plus-lg"></i>';
      });

      const linked = candidates.filter(c => c.inMonth && !selected.includes(c.id));
      document.getElementById('linkedCount').textContent = linked.length;
      document.getElementById('linkedList').innerHTML = linked.length
        ? linked.map(c => `<li>${esc(c.title)} <span class="text-secondary">· ${esc(c.date)}</span></li>`).join('')
        : '<li class="list-unstyled text-secondary">Nothing else was published this month.</li>';
    }

    window.toggleFeatured = function (id) {
      const index = selected.indexOf(id);
      if (index >= 0) {
        selected.splice(index, 1);
      } else if (selected.length < maxFeatured) {
        selected.push(id);
      }
      render();
    };

    window.moveFeatured = function (index, direction) {
      const target = index + direction;
      if (target < 0 || target >= selected.length) {
        return;
      }
      [selected[index], selected[target]] = [selected[target], selected[index]];
      render();
    };

    document.getElementById('candidateSearch').addEventListener('input', function () {
      const term = this.value.trim().toLowerCase();
      document.querySelectorAll('[data-candidate-title]').forEach(col => {
        col.hidden = term !== '' && !col.dataset.candidateTitle.includes(term);
      });
    });

    const intro = document.getElementById('intro');
    const introCounter = document.getElementById('introCounter');
    const updateIntro = () => { introCounter.textContent = `${intro.value.length} / 2000`; };
    intro.addEventListener('input', updateIntro);
    updateIntro();

    // Reload so the chosen month's activities come first, keeping the current lineup.
    const monthInput = document.getElementById('month');
    monthInput.addEventListener('change', function () {
      if (!monthInput.value) {
        return;
      }
      const url = new URL(monthInput.dataset.reloadUrl, window.location.origin);
      url.searchParams.set('month', monthInput.value);
      selected.forEach(id => url.searchParams.append('featured[]', id));
      window.location.href = url.toString();
    });

    render();
  });
</script>
@endpush
