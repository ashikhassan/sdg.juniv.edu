<div class="card border-primary-subtle shadow-sm mb-4">
  <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
    <div>
      <h5 class="card-title mb-0 fw-bold text-primary">
        <i class="bi bi-bullseye me-2"></i>Sustainable Development Goals (SDG)
      </h5>
      <small class="text-muted">Select one or multiple UN SDG goals addressed by this activity.</small>
    </div>
    <div class="d-flex align-items-center gap-2">
      <button
        type="button"
        id="btnAiSuggestSdgs"
        class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1 shadow-sm"
        onclick="requestAiSdgSuggestions()"
      >
        <i class="bi bi-stars text-warning"></i>
        <span>AI Suggest SDGs</span>
      </button>
      <button
        type="button"
        class="btn btn-outline-secondary btn-sm"
        onclick="clearAllSdgs()"
      >
        Clear All
      </button>
    </div>
  </div>

  <div class="card-body">
    <!-- AI Suggestion status box -->
    <div id="aiSuggestionNotice" class="alert alert-info alert-dismissible fade show mb-3" style="display: none;" role="alert">
      <div class="d-flex align-items-center gap-2">
        <span class="spinner-border spinner-border-sm" id="aiSpinner" role="status" style="display: none;"></span>
        <i class="bi bi-robot fs-5" id="aiIcon"></i>
        <div id="aiNoticeText" class="small"></div>
      </div>
    </div>

    <!-- 17 SDG Grid -->
    <div class="row g-2 overflow-auto" id="sdgGridContainer" style="max-height: 480px; padding-right: 4px;">
      @foreach ($allSdgs as $sdg)
        @php
          $isSelected = is_array($selectedSdgs) && in_array($sdg['id'], $selectedSdgs);
        @endphp
        <div class="col-12 col-sm-6 col-lg-12 col-xl-6">
          <div
            class="card h-100 sdg-card border p-2 position-relative {{ $isSelected ? 'border-2 shadow-sm' : '' }}"
            id="sdg_card_{{ $sdg['id'] }}"
            style="border-color: {{ $isSelected ? $sdg['color'] : '#dee2e6' }} !important; background-color: {{ $isSelected ? $sdg['color'].'10' : '#ffffff' }}; cursor: pointer; transition: all 0.2s ease-in-out;"
            onclick="toggleSdgCheckbox({{ $sdg['id'] }}, event)"
          >
            <div class="d-flex align-items-start gap-2">
              <div class="form-check pt-1 m-0">
                <input
                  class="form-check-input sdg-checkbox"
                  type="checkbox"
                  name="sdg_goals[]"
                  value="{{ $sdg['id'] }}"
                  id="sdg_input_{{ $sdg['id'] }}"
                  data-color="{{ $sdg['color'] }}"
                  {{ $isSelected ? 'checked' : '' }}
                  onclick="event.stopPropagation(); syncSdgCardState({{ $sdg['id'] }});"
                />
              </div>

              <div class="flex-grow-1">
                <div class="d-flex align-items-center justify-content-between mb-1">
                  <span
                    class="badge rounded-pill text-white fw-bold px-2 py-1"
                    style="background-color: {{ $sdg['color'] }}; font-size: 0.72rem;"
                  >
                    SDG {{ $sdg['id'] }}
                  </span>
                  <a
                    href="{{ $sdg['url'] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-secondary small text-decoration-none"
                    title="View official SDG {{ $sdg['id'] }} overview"
                    onclick="event.stopPropagation();"
                  >
                    <i class="bi bi-box-arrow-up-right"></i>
                  </a>
                </div>
                <div class="fw-semibold text-dark small line-clamp-2" style="line-height: 1.25;">
                  {{ $sdg['name'] }}
                </div>
              </div>
            </div>
          </div>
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
</div>

<script>
  function syncSdgCardState(id) {
    const checkbox = document.getElementById('sdg_input_' + id);
    const card = document.getElementById('sdg_card_' + id);
    if (!checkbox || !card) return;

    const color = checkbox.getAttribute('data-color') || '#0d6efd';
    if (checkbox.checked) {
      card.style.borderColor = color;
      card.style.backgroundColor = color + '15';
      card.classList.add('shadow-sm', 'border-2');
    } else {
      card.style.borderColor = '#dee2e6';
      card.style.backgroundColor = '#ffffff';
      card.classList.remove('shadow-sm', 'border-2');
    }
  }

  function toggleSdgCheckbox(id, event) {
    // If user clicked the link or the checkbox directly, skip toggle
    if (event.target.tagName === 'A' || event.target.tagName === 'INPUT') {
      return;
    }
    const checkbox = document.getElementById('sdg_input_' + id);
    if (checkbox) {
      checkbox.checked = !checkbox.checked;
      syncSdgCardState(id);
    }
  }

  function clearAllSdgs() {
    document.querySelectorAll('.sdg-checkbox').forEach(cb => {
      cb.checked = false;
      const id = cb.value;
      syncSdgCardState(id);
    });
  }

  async function requestAiSdgSuggestions() {
    const titleInput = document.getElementById('title');
    const descInput = document.getElementById('description');
    const notice = document.getElementById('aiSuggestionNotice');
    const noticeText = document.getElementById('aiNoticeText');
    const spinner = document.getElementById('aiSpinner');
    const btn = document.getElementById('btnAiSuggestSdgs');

    const title = titleInput ? titleInput.value.trim() : '';
    const description = descInput ? descInput.value.trim() : '';

    if (!title && !description) {
      notice.style.display = 'block';
      notice.className = 'alert alert-warning alert-dismissible fade show mb-3';
      noticeText.innerHTML = '<strong>Please provide a title or description first</strong> so the AI model can analyze your activity contents and suggest appropriate SDG goals.';
      return;
    }

    btn.disabled = true;
    spinner.style.display = 'inline-block';
    notice.style.display = 'block';
    notice.className = 'alert alert-info alert-dismissible fade show mb-3';
    noticeText.innerHTML = 'Analyzing activity with AI Model...';

    try {
      const response = await fetch("{{ route('activities.suggest-sdgs') }}", {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({
          title: title,
          description: description
        })
      });

      const data = await response.json();

      if (data.success && Array.isArray(data.sdg_ids) && data.sdg_ids.length > 0) {
        // Uncheck all first or keep existing? Let's check the suggested ones
        data.sdg_ids.forEach(id => {
          const cb = document.getElementById('sdg_input_' + id);
          if (cb) {
            cb.checked = true;
            syncSdgCardState(id);
          }
        });

        notice.className = 'alert alert-success alert-dismissible fade show mb-3';
        const providerName = (data.provider || 'AI').toUpperCase().replace('_', ' ');
        const modelName = data.model ? ` (${data.model})` : '';
        const sdgBadges = data.sdg_ids.map(id => `<span class="badge bg-primary me-1">SDG ${id}</span>`).join(' ');

        noticeText.innerHTML = `
          <div>
            <strong>AI Recommended SDGs:</strong> ${sdgBadges}
            <div class="mt-1 small">
              Provider: <em>${providerName}${modelName}</em>.
              ${data.rationale ? `<br><span>${data.rationale}</span>` : ''}
            </div>
          </div>
        `;
      } else {
        notice.className = 'alert alert-warning alert-dismissible fade show mb-3';
        noticeText.innerHTML = `<strong>Note:</strong> ${data.message || 'No specific SDG goals were identified. You may select goals manually.'}`;
      }
    } catch (err) {
      notice.className = 'alert alert-danger alert-dismissible fade show mb-3';
      noticeText.innerHTML = `<strong>AI Suggestion Error:</strong> ${err.message}`;
    } finally {
      spinner.style.display = 'none';
      btn.disabled = false;
    }
  }
</script>
