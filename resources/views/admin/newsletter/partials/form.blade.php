@php
  $selectedIds = array_values((array) old('featured', $selectedIds));
  $monthValue = old('month') ? substr(old('month'), 0, 7) : $newsletter->month->format('Y-m');
@endphp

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

<div class="row g-4">
  <div class="col-lg-9 offset-lg-1">

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-header bg-primary text-white py-3">
        <h5 class="card-title mb-0 fw-bold"><i class="bi bi-newspaper me-2"></i>Issue Details</h5>
      </div>
      <div class="card-body p-4">
        <div class="row g-3">
          <div class="col-md-4">
            <label for="month" class="form-label fw-semibold">Month <span class="text-danger">*</span></label>
            <input
              type="month"
              id="month"
              name="month"
              class="form-control @error('month') is-invalid @enderror"
              value="{{ $monthValue }}"
              data-reload-url="{{ $reloadUrl }}"
              required
            />
            <div class="form-text">Other published activities from this month are listed as links.</div>
            @error('month')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
          <div class="col-md-8">
            <label for="title" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
            <input
              type="text"
              id="title"
              name="title"
              class="form-control @error('title') is-invalid @enderror"
              value="{{ old('title', $newsletter->title) }}"
              required
            />
            @error('title')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
          <div class="col-12">
            <label for="intro" class="form-label fw-semibold">Editor's Note <span class="text-secondary small fw-normal">(optional)</span></label>
            <textarea
              id="intro"
              name="intro"
              rows="3"
              class="form-control @error('intro') is-invalid @enderror"
              placeholder="Short opening message printed under the masthead..."
            >{{ old('intro', $newsletter->intro) }}</textarea>
            @error('intro')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h6 class="card-title mb-0 fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-star text-warning"></i>
            <span>Featured Activities <span class="text-danger">*</span></span>
          </h6>
          <small class="text-secondary">Pick up to {{ \App\Models\Newsletter::MAX_FEATURED }} published activities. Order of selection = order in the newsletter.</small>
        </div>
        <span class="badge rounded-pill text-bg-primary fs-6" id="featuredCounter">0 / {{ \App\Models\Newsletter::MAX_FEATURED }}</span>
      </div>
      <div class="card-body p-0">
        <div id="featuredInputs"></div>
        @error('featured')
          <div class="text-danger small px-3 pt-2">{{ $message }}</div>
        @enderror
        <div class="table-responsive" style="max-height: 520px;">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light sticky-top">
              <tr>
                <th class="ps-3" style="width: 60px;"></th>
                <th>Activity / Program</th>
                <th class="text-nowrap">Published</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($candidates as $candidate)
                <tr>
                  <td class="ps-3">
                    <input
                      type="checkbox"
                      class="form-check-input featured-check"
                      id="feature_{{ $candidate->id }}"
                      value="{{ $candidate->id }}"
                      {{ in_array($candidate->id, $selectedIds, true) ? 'checked' : '' }}
                    />
                    <span class="badge text-bg-warning featured-position d-none" data-position-for="{{ $candidate->id }}"></span>
                  </td>
                  <td>
                    <label for="feature_{{ $candidate->id }}" class="fw-semibold d-block" style="cursor: pointer;">{{ $candidate->title }}</label>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                      @if ($candidate->in_month)
                        <span class="badge text-bg-success">This month</span>
                      @endif
                      @foreach ($candidate->tags as $tag)
                        <span class="badge text-bg-light border">{{ $tag->name }}</span>
                      @endforeach
                    </div>
                  </td>
                  <td class="small text-secondary text-nowrap">{{ ($candidate->reviewed_at ?? $candidate->created_at)->format('d M Y') }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="3" class="text-center text-secondary py-4">No published activities available yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card shadow-sm border-0 mb-4">
      <div class="card-body p-3 d-grid gap-2">
        <button type="submit" class="btn btn-primary py-2 fw-semibold">
          <i class="bi bi-check-lg me-1"></i> {{ $submitLabel }}
        </button>
        <a href="{{ route('newsletters.index') }}" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-arrow-left me-1"></i> Back to Newsletters
        </a>
      </div>
    </div>

  </div>
</div>

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const maxFeatured = {{ \App\Models\Newsletter::MAX_FEATURED }};
      const selectedOrder = @json($selectedIds);
      const inputsContainer = document.getElementById('featuredInputs');
      const counter = document.getElementById('featuredCounter');
      const checks = document.querySelectorAll('.featured-check');

      function render() {
        inputsContainer.innerHTML = '';
        selectedOrder.forEach(function (id) {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'featured[]';
          input.value = id;
          inputsContainer.appendChild(input);
        });

        document.querySelectorAll('.featured-position').forEach(function (badge) {
          const position = selectedOrder.indexOf(badge.dataset.positionFor);
          badge.textContent = position >= 0 ? '#' + (position + 1) : '';
          badge.classList.toggle('d-none', position < 0);
        });

        checks.forEach(function (check) {
          check.disabled = !check.checked && selectedOrder.length >= maxFeatured;
        });

        counter.textContent = selectedOrder.length + ' / ' + maxFeatured;
      }

      checks.forEach(function (check) {
        check.addEventListener('change', function () {
          const index = selectedOrder.indexOf(check.value);
          if (check.checked && index < 0) {
            selectedOrder.push(check.value);
          } else if (!check.checked && index >= 0) {
            selectedOrder.splice(index, 1);
          }
          render();
        });
      });

      // Reload candidate list so the chosen month's activities appear first.
      const monthInput = document.getElementById('month');
      monthInput.addEventListener('change', function () {
        if (!monthInput.value) {
          return;
        }
        const url = new URL(monthInput.dataset.reloadUrl, window.location.origin);
        url.searchParams.set('month', monthInput.value);
        selectedOrder.forEach(function (id) {
          url.searchParams.append('featured[]', id);
        });
        window.location.href = url.toString();
      });

      render();
    });
  </script>
@endpush
