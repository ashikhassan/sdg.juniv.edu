@php
  $selectedSdgs = array_map('intval', (array) $selectedSdgs);
@endphp

<section class="form-section" id="section-sdgs">
  <div class="form-section-header">
    <span class="step-badge">{{ $step ?? 3 }}</span>
    <div class="flex-grow-1">
      <h2 class="section-title">Sustainable Development Goals</h2>
      <p class="section-help">Pick every UN goal this activity contributes to. <span id="sdgSelectedCount" class="fw-semibold text-body">{{ count($selectedSdgs) }}</span> selected.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <button type="button" id="btnAiSuggestSdgs" class="btn btn-sm btn-outline-primary rounded-pill" onclick="requestAiSdgSuggestions()">
        <i class="bi bi-stars me-1"></i>Suggest with AI
      </button>
      <button type="button" class="btn btn-sm btn-light rounded-pill" onclick="clearAllSdgs()">Clear</button>
    </div>
  </div>

  <div class="form-section-body">
    <div id="aiSuggestionNotice" class="alert alert-info border-0 small mb-3" style="display: none;" role="status">
      <div class="d-flex align-items-start gap-2">
        <span class="spinner-border spinner-border-sm mt-1" id="aiSpinner" role="status" style="display: none;"></span>
        <i class="bi bi-robot" id="aiIcon"></i>
        <div id="aiNoticeText" class="flex-grow-1"></div>
      </div>
    </div>

    <div class="sdg-picker" id="sdgGridContainer">
      @foreach ($allSdgs as $sdg)
        <div>
          <input
            class="choice-chip-input sdg-checkbox"
            type="checkbox"
            name="sdg_goals[]"
            value="{{ $sdg['id'] }}"
            id="sdg_input_{{ $sdg['id'] }}"
            data-color="{{ $sdg['color'] }}"
            @checked(in_array($sdg['id'], $selectedSdgs, true))
            onchange="updateSdgCount()"
          />
          <label class="sdg-option" for="sdg_input_{{ $sdg['id'] }}" style="--sdg-color: {{ $sdg['color'] }};" title="{{ $sdg['statement'] }}">
            <span class="sdg-num">{{ $sdg['id'] }}</span>
            <span class="sdg-label">{{ $sdg['title'] }}</span>
            <i class="bi bi-check-circle-fill sdg-tick" aria-hidden="true"></i>
          </label>
        </div>
      @endforeach
    </div>

    @error('sdg_goals')
      <div class="text-danger small mt-2">{{ $message }}</div>
    @enderror
    @error('sdg_goals.*')
      <div class="text-danger small mt-2">{{ $message }}</div>
    @enderror
  </div>
</section>

<script>
  function updateSdgCount() {
    const counter = document.getElementById('sdgSelectedCount');
    if (counter) {
      counter.textContent = document.querySelectorAll('.sdg-checkbox:checked').length;
    }
  }

  // Kept for callers (AI generator) that toggle checkboxes programmatically; styling is pure CSS.
  function syncSdgCardState() {
    updateSdgCount();
  }

  function clearAllSdgs() {
    document.querySelectorAll('.sdg-checkbox').forEach(cb => { cb.checked = false; });
    updateSdgCount();
  }

  function showSdgNotice(tone, html, busy = false) {
    const notice = document.getElementById('aiSuggestionNotice');
    notice.style.display = 'block';
    notice.className = `alert alert-${tone} border-0 small mb-3`;
    document.getElementById('aiSpinner').style.display = busy ? 'inline-block' : 'none';
    document.getElementById('aiIcon').style.display = busy ? 'none' : 'inline-block';
    document.getElementById('aiNoticeText').innerHTML = html;
  }

  function escapeSdgText(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
  }

  async function requestAiSdgSuggestions() {
    const title = document.getElementById('title')?.value.trim() ?? '';
    const description = window.activityQuill
      ? window.activityQuill.getText().trim()
      : (document.getElementById('description')?.value.trim() ?? '');
    const btn = document.getElementById('btnAiSuggestSdgs');

    if (!title && !description) {
      showSdgNotice('warning', '<strong>Add a title or description first</strong> so the AI can analyse the activity.');
      return;
    }

    btn.disabled = true;
    showSdgNotice('info', 'Analysing activity with AI…', true);

    try {
      const response = await fetch("{{ route('activities.suggest-sdgs') }}", {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json',
        },
        body: JSON.stringify({ title, description }),
      });
      const data = await response.json();

      if (data.success && Array.isArray(data.sdg_ids) && data.sdg_ids.length > 0) {
        data.sdg_ids.forEach(id => {
          const cb = document.getElementById('sdg_input_' + id);
          if (cb) {
            cb.checked = true;
          }
        });
        updateSdgCount();

        const badges = data.sdg_ids.map(id => {
          const color = document.getElementById('sdg_input_' + id)?.dataset.color ?? '#0d6efd';
          return `<span class="sdg-dot me-1" style="background:${color}">${Number(id)}</span>`;
        }).join('');
        const provider = escapeSdgText((data.provider || 'AI').toUpperCase().replace('_', ' '));
        const model = data.model ? ` · ${escapeSdgText(data.model)}` : '';
        const rationale = data.rationale ? `<div class="mt-1">${escapeSdgText(data.rationale)}</div>` : '';

        showSdgNotice('success', `<div class="d-flex flex-wrap align-items-center gap-1"><strong class="me-1">Suggested:</strong>${badges}<span class="text-secondary ms-1">${provider}${model}</span></div>${rationale}`);
      } else {
        showSdgNotice('warning', escapeSdgText(data.message || 'No specific goals identified. Select goals manually.'));
      }
    } catch (err) {
      showSdgNotice('danger', `<strong>AI suggestion failed:</strong> ${escapeSdgText(err.message)}`);
    } finally {
      btn.disabled = false;
    }
  }
</script>
