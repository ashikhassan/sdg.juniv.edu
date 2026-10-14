@if (auth()->user()->canModerate())
  {{-- Moderation --}}
  <div class="modal fade" id="moderateModal{{ $activity->id }}" tabindex="-1" aria-labelledby="moderateModalLabel{{ $activity->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
        <div class="modal-header bg-warning-subtle text-warning-emphasis border-0">
          <h5 class="modal-title fs-6" id="moderateModalLabel{{ $activity->id }}">
            <i class="bi bi-shield-check me-2"></i>Review Activity
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="{{ route('activities.moderate', $activity) }}" method="POST">
          @csrf
          <div class="modal-body p-4">
            <h6 class="fw-bold mb-1">{{ $activity->title }}</h6>
            <p class="text-secondary small mb-3">Submitted by {{ $activity->user?->name ?? 'Unknown' }} · {{ $activity->created_at->format('M d, Y') }}</p>

            @if ($activity->moderationHistories->isNotEmpty())
              <label class="form-label fw-semibold small text-secondary text-uppercase mb-1">Previous notes</label>
              <div class="border rounded-3 p-2 mb-3 bg-body-tertiary" style="max-height: 170px; overflow-y: auto;">
                @foreach ($activity->moderationHistories as $history)
                  <div class="{{ $loop->last ? '' : 'border-bottom pb-2 mb-2' }}">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <span class="badge {{ $history->statusBadgeClass() }}" style="font-size: 0.68rem;">{{ $history->statusLabel() }}</span>
                      <small class="text-secondary" style="font-size: 0.72rem;">{{ $history->created_at->format('M d, Y h:i A') }}</small>
                    </div>
                    <p class="mb-0 small">{{ $history->comment ?: '(No comment provided)' }}</p>
                    <div class="text-secondary" style="font-size: 0.7rem;">by {{ $history->user?->name ?? 'System' }}</div>
                  </div>
                @endforeach
              </div>
            @endif

            <div class="mb-3">
              <label class="form-label fw-semibold" for="moderateStatus{{ $activity->id }}">Decision <span class="text-danger">*</span></label>
              <select name="status" id="moderateStatus{{ $activity->id }}" class="form-select" required>
                <option value="publish" @selected($activity->status === 'publish')>Publish — approved and publicly visible</option>
                <option value="under review" @selected($activity->status === 'under review')>Under review — evaluation in progress</option>
                <option value="need connection" @selected($activity->status === 'need connection')>Need connection — return to author with feedback</option>
                <option value="reject" @selected($activity->status === 'reject')>Reject — declined</option>
                <option value="pending" @selected($activity->status === 'pending')>Pending — awaiting review</option>
              </select>
            </div>

            <div>
              <label class="form-label fw-semibold" for="moderateComment{{ $activity->id }}">Feedback to author</label>
              <textarea
                name="moderation_comment"
                id="moderateComment{{ $activity->id }}"
                rows="3"
                class="form-control"
                placeholder="Corrections, missing evidence, or reason for rejection..."
              >{{ $activity->moderation_comment }}</textarea>
              <div class="form-text">The author sees this note and can revise and resubmit.</div>
            </div>
          </div>
          <div class="modal-footer border-0">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-warning">
              <i class="bi bi-check2-circle me-1"></i> Save Decision
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endif

@if ($activity->isDeletableBy(auth()->user()))
  {{-- Delete confirmation --}}
  <div class="modal fade" id="deleteModal{{ $activity->id }}" tabindex="-1" aria-labelledby="deleteModalLabel{{ $activity->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
        <div class="modal-body p-4 text-center">
          <span class="stat-icon bg-danger-subtle text-danger mx-auto mb-3" style="width: 56px; height: 56px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 1.5rem;">
            <i class="bi bi-trash3"></i>
          </span>
          <h5 class="fw-bold mb-2" id="deleteModalLabel{{ $activity->id }}">Delete this activity?</h5>
          <p class="text-secondary mb-0">"{{ $activity->title }}" and all its evidence files will be permanently removed.</p>
        </div>
        <div class="modal-footer border-0 justify-content-center pb-4">
          <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
          <form action="{{ route('activities.destroy', $activity) }}" method="POST" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger px-4">Delete</button>
          </form>
        </div>
      </div>
    </div>
  </div>
@endif

@if ($activity->moderationHistories->isNotEmpty())
  {{-- Moderation note history --}}
  <div class="modal fade" id="noteHistoryModal{{ $activity->id }}" tabindex="-1" aria-labelledby="noteHistoryModalLabel{{ $activity->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow">
        <div class="modal-header border-0">
          <h5 class="modal-title fs-6" id="noteHistoryModalLabel{{ $activity->id }}">
            <i class="bi bi-clock-history me-2 text-primary"></i>Review history · {{ Str::limit($activity->title, 40) }}
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body pt-0">
          <ul class="mini-timeline px-1">
            @foreach ($activity->moderationHistories as $history)
              <li>
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="badge {{ $history->statusBadgeClass() }}" style="font-size: 0.68rem;">{{ $history->statusLabel() }}</span>
                  <small class="text-secondary">{{ $history->created_at->format('M d, Y h:i A') }}</small>
                </div>
                <p class="mb-1 small">{{ $history->comment ?: 'Status updated with no feedback note.' }}</p>
                <div class="media-meta">by {{ $history->user?->name ?? 'System' }} · <span class="text-capitalize">{{ str_replace('_', ' ', $history->action ?? 'review') }}</span></div>
              </li>
            @endforeach
          </ul>
        </div>
        <div class="modal-footer border-0">
          <a href="{{ route('activities.show', $activity) }}" class="btn btn-outline-primary btn-sm">Open activity</a>
          <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
@endif
