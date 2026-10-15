@extends('admin.master')

@section('title', 'Newsletter Subscribers')

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center g-2">
        <div class="col-sm-7">
          <h1 class="mb-0 fs-3">Newsletter Subscribers</h1>
          <p class="page-subtitle">People who receive the monthly newsletter. Sign-ups are double opt-in: they count only after confirming by email.</p>
        </div>
        <div class="col-sm-5 text-sm-end d-flex flex-wrap gap-2 justify-content-sm-end">
          <a href="{{ route('subscribe.policy') }}" target="_blank" rel="noopener" class="btn btn-light"><i class="bi bi-shield-lock me-1"></i> Privacy policy</a>
          <a href="{{ route('subscribers.export', array_filter($filters)) }}" class="btn btn-outline-secondary"><i class="bi bi-download me-1"></i> Export CSV</a>
          <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addSubscriberModal"><i class="bi bi-person-plus me-1"></i> Add</button>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      @foreach (['success' => ['success', 'check-circle-fill'], 'error' => ['danger', 'exclamation-triangle-fill']] as $flash => [$tone, $icon])
        @if (session($flash))
          <div class="alert alert-{{ $tone }} alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-{{ $icon }} me-2"></i>{{ session($flash) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        @endif
      @endforeach

      <div class="row g-3 mb-4">
        @foreach ([
          ['Active subscribers', $summary['subscribed'], 'envelope-check', 'success', 'subscribed'],
          ['Awaiting confirmation', $summary['pending'], 'hourglass-split', 'warning', 'pending'],
          ['Unsubscribed', $summary['unsubscribed'], 'envelope-dash', 'secondary', 'unsubscribed'],
          ['New this month', $summary['new_this_month'], 'graph-up-arrow', 'primary', 'subscribed'],
        ] as [$label, $value, $icon, $tone, $status])
          <div class="col-xl-3 col-sm-6">
            <a href="{{ route('subscribers.index', ['status' => $status]) }}" class="stat-card">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="stat-label">{{ $label }}</div>
                  <div class="stat-value">{{ number_format($value) }}</div>
                </div>
                <span class="stat-icon bg-{{ $tone }}-subtle text-{{ $tone }}-emphasis"><i class="bi bi-{{ $icon }}"></i></span>
              </div>
            </a>
          </div>
        @endforeach
      </div>

      <div class="row g-4">
        <div class="col-xl-9">
          <form method="GET" action="{{ route('subscribers.index') }}" class="filter-bar mb-3">
            <div class="row g-2 align-items-center">
              <div class="col-md-6">
                <div class="input-group">
                  <span class="input-group-text bg-transparent"><i class="bi bi-search"></i></span>
                  <input type="search" name="search" class="form-control" placeholder="Search email or name…" value="{{ $filters['search'] }}" aria-label="Search subscribers">
                </div>
              </div>
              <div class="col-md-4">
                <select name="status" class="form-select" onchange="this.form.submit()" aria-label="Filter by status">
                  <option value="">All statuses</option>
                  @foreach ($statuses as $code => $label)
                    <option value="{{ $code }}" @selected($filters['status'] === $code)>{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit">Apply</button>
                @if (array_filter($filters))
                  <a href="{{ route('subscribers.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
              </div>
            </div>
          </form>

          <div class="card card-soft">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead>
                  <tr>
                    <th class="ps-4">Subscriber</th>
                    <th>Status</th>
                    <th>Source</th>
                    <th>Joined</th>
                    <th class="text-end pe-4">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($subscribers as $subscriber)
                    <tr>
                      <td class="ps-4">
                        <div class="fw-semibold text-body-emphasis">{{ $subscriber->email }}</div>
                        @if ($subscriber->name)
                          <div class="media-meta">{{ $subscriber->name }}</div>
                        @endif
                      </td>
                      <td>
                        <span class="status-pill {{ $subscriber->statusPillClass() }}">{{ $statuses[$subscriber->status] ?? $subscriber->status }}</span>
                        @if ($subscriber->status === \App\Models\NewsletterSubscriber::STATUS_UNSUBSCRIBED && $subscriber->unsubscribe_reason)
                          <div class="media-meta mt-1">“{{ $subscriber->unsubscribe_reason }}”</div>
                        @elseif ($subscriber->confirmationExpired())
                          <div class="media-meta mt-1 text-danger-emphasis">Confirmation link expired</div>
                        @endif
                      </td>
                      <td class="media-meta text-capitalize">{{ $subscriber->source }}</td>
                      <td class="media-meta text-nowrap">
                        {{ $subscriber->created_at->format('M d, Y') }}
                        @if ($subscriber->confirmed_at)
                          <br>confirmed {{ $subscriber->confirmed_at->diffForHumans() }}
                        @endif
                      </td>
                      <td class="text-end pe-4 text-nowrap">
                        @if ($subscriber->status === \App\Models\NewsletterSubscriber::STATUS_PENDING)
                          <form action="{{ route('subscribers.resend', $subscriber) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary" title="Resend confirmation email"><i class="bi bi-send"></i></button>
                          </form>
                        @elseif ($subscriber->status === \App\Models\NewsletterSubscriber::STATUS_SUBSCRIBED)
                          <form action="{{ route('subscribers.status', $subscriber) }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="unsubscribed">
                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Unsubscribe"><i class="bi bi-envelope-dash"></i></button>
                          </form>
                        @elseif ($subscriber->confirmed_at)
                          <form action="{{ route('subscribers.status', $subscriber) }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="subscribed">
                            <button type="submit" class="btn btn-sm btn-outline-success" title="Restore subscription (only on the person's request)"><i class="bi bi-arrow-counterclockwise"></i></button>
                          </form>
                        @endif
                        <button type="button" class="btn btn-sm btn-outline-danger" title="Delete permanently" data-bs-toggle="modal" data-bs-target="#deleteSubscriber{{ $subscriber->id }}"><i class="bi bi-trash"></i></button>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="5">
                        <div class="empty-state">
                          <i class="bi bi-envelope-paper d-block mb-2"></i>
                          {{ array_filter($filters) ? 'No subscribers match these filters.' : 'No subscribers yet. The sign-up form is at the bottom of every public page.' }}
                        </div>
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            @if ($subscribers->hasPages())
              <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                <small class="text-secondary">Showing {{ $subscribers->firstItem() }}–{{ $subscribers->lastItem() }} of {{ $subscribers->total() }}</small>
                {{ $subscribers->links('pagination::bootstrap-5') }}
              </div>
            @endif
          </div>
        </div>

        <div class="col-xl-3">
          <div class="card card-soft mb-4">
            <div class="card-header">
              <h5 class="card-title">How it works</h5>
            </div>
            <div class="card-body small">
              <ol class="ps-3 mb-0 d-flex flex-column gap-2">
                <li>Visitors sign up on the public site and agree to the privacy policy.</li>
                <li>They get a confirmation email; links expire after {{ \App\Models\NewsletterSubscriber::CONFIRMATION_TTL_HOURS }} hours.</li>
                <li>Unconfirmed sign-ups are deleted after {{ config('newsletter.prune_unconfirmed_after_days') }} days.</li>
                <li>Every email has a one-click unsubscribe link.</li>
              </ol>
            </div>
          </div>

          @if ($topReasons->isNotEmpty())
            <div class="card card-soft">
              <div class="card-header">
                <h5 class="card-title">Why people leave</h5>
              </div>
              <ul class="list-group list-group-flush small">
                @foreach ($topReasons as $reason => $count)
                  <li class="list-group-item d-flex justify-content-between">{{ $reason }}<span class="fw-semibold">{{ $count }}</span></li>
                @endforeach
              </ul>
            </div>
          @endif
        </div>
      </div>

      @foreach ($subscribers as $subscriber)
        <div class="modal fade" id="deleteSubscriber{{ $subscriber->id }}" tabindex="-1" aria-labelledby="deleteSubscriberLabel{{ $subscriber->id }}" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
              <div class="modal-body p-4 text-center">
                <h5 class="fw-bold mb-2" id="deleteSubscriberLabel{{ $subscriber->id }}">Delete {{ $subscriber->email }}?</h5>
                <p class="text-secondary mb-0">Use this for deletion requests. To just stop emails, unsubscribe instead: deleting also removes the record that they opted out.</p>
              </div>
              <div class="modal-footer border-0 justify-content-center pb-4">
                <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                <form action="{{ route('subscribers.destroy', $subscriber) }}" method="POST">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-danger px-4">Delete</button>
                </form>
              </div>
            </div>
          </div>
        </div>
      @endforeach

      <div class="modal fade" id="addSubscriberModal" tabindex="-1" aria-labelledby="addSubscriberLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content border-0 shadow">
            <form action="{{ route('subscribers.store') }}" method="POST">
              @csrf
              <div class="modal-header border-0">
                <h5 class="modal-title" id="addSubscriberLabel">Add a subscriber</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body pt-0">
                <p class="small text-secondary">We'll email them a confirmation link. They are only added once they click it.</p>
                <div class="mb-3">
                  <label for="subscriberEmail" class="form-label form-label-strong">Email <span class="text-danger">*</span></label>
                  <input type="email" id="subscriberEmail" name="email" class="form-control @error('email', 'addSubscriber') is-invalid @enderror" value="{{ old('email') }}" required>
                  @error('email', 'addSubscriber')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>
                <div>
                  <label for="subscriberName" class="form-label form-label-strong">Name <span class="text-secondary fw-normal">· optional</span></label>
                  <input type="text" id="subscriberName" name="name" class="form-control" value="{{ old('name') }}" maxlength="120">
                </div>
              </div>
              <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i> Send confirmation</button>
              </div>
            </form>
          </div>
        </div>
      </div>

    </div>
  </div>
</main>
@endsection

@if ($errors->addSubscriber->any())
  @push('scripts')
    <script>
      document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('addSubscriberModal')).show());
    </script>
  @endpush
@endif
