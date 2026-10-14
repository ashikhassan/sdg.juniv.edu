@extends('admin.master')

@section('title', 'Newsletters')

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center g-2">
        <div class="col-sm-7">
          <h1 class="mb-0 fs-3">Monthly Newsletters</h1>
          <p class="page-subtitle">Each issue features up to {{ \App\Models\Newsletter::MAX_FEATURED }} activities; everything else published that month is listed as links.</p>
        </div>
        <div class="col-sm-5 text-sm-end">
          <a href="{{ route('newsletters.create') }}" class="btn btn-primary shadow-sm"><i class="bi bi-plus-lg me-1"></i> New Newsletter</a>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
          <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      @unless ($currentMonthIssue)
        <div class="ai-banner d-flex flex-wrap align-items-center gap-3 mb-4">
          <span class="ai-icon"><i class="bi bi-calendar-plus"></i></span>
          <div class="flex-grow-1" style="min-width: 220px;">
            <div class="fw-bold text-body-emphasis">No issue for {{ now()->format('F Y') }} yet</div>
            <div class="small text-secondary">{{ $currentMonthPublished }} {{ Str::plural('activity', $currentMonthPublished) }} published so far this month.</div>
          </div>
          <a href="{{ route('newsletters.create', ['month' => now()->format('Y-m')]) }}" class="btn btn-primary rounded-pill px-3">
            <i class="bi bi-magic me-1"></i> Start {{ now()->format('F') }} issue
          </a>
        </div>
      @endunless

      @if ($newsletters->isEmpty())
        <div class="card card-soft">
          <div class="empty-state">
            <i class="bi bi-newspaper d-block mb-3"></i>
            <h5 class="text-body">No newsletters yet</h5>
            <p class="small mb-3">Pick a month, choose up to {{ \App\Models\Newsletter::MAX_FEATURED }} highlights and download a ready-to-share PDF.</p>
            <a href="{{ route('newsletters.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Create the first issue</a>
          </div>
        </div>
      @else
        <div class="row g-4">
          @foreach ($newsletters as $newsletter)
            <div class="col-md-6 col-xxl-4">
              <article class="activity-card">
                <div class="d-flex gap-1 p-2 bg-body-tertiary" style="height: 120px;">
                  @forelse ($newsletter->featuredActivities->take(3) as $featured)
                    @php($cover = $featured->coverImage())
                    <div class="flex-fill rounded-3 overflow-hidden position-relative" style="background: var(--bs-secondary-bg);">
                      @if ($cover)
                        <img src="{{ $cover->targetUrl() }}" alt="" loading="lazy" class="w-100 h-100" style="object-fit: cover;">
                      @else
                        <div class="w-100 h-100 d-flex align-items-center justify-content-center text-secondary"><i class="bi bi-image"></i></div>
                      @endif
                    </div>
                  @empty
                    <div class="flex-fill d-flex align-items-center justify-content-center text-secondary small">No featured activities</div>
                  @endforelse
                </div>

                <div class="card-body">
                  <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis px-3 py-2">{{ $newsletter->month->format('F Y') }}</span>
                    @if ($newsletter->month->isSameMonth(now()))
                      <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Current</span>
                    @endif
                  </div>
                  <a href="{{ route('newsletters.edit', $newsletter) }}" class="activity-title">{{ $newsletter->title }}</a>
                  @if ($newsletter->intro)
                    <p class="activity-summary">{{ $newsletter->intro }}</p>
                  @endif
                  <div class="d-flex gap-3 media-meta mt-auto">
                    <span><i class="bi bi-star me-1"></i>{{ $newsletter->featured_activities_count }} featured</span>
                    <span><i class="bi bi-link-45deg me-1"></i>{{ $otherCounts[$newsletter->id] ?? 0 }} linked</span>
                    <span class="ms-auto">{{ $newsletter->creator?->name ?? '—' }} · {{ $newsletter->updated_at->diffForHumans() }}</span>
                  </div>
                </div>

                <div class="card-footer d-flex align-items-center gap-2">
                  <a href="{{ route('newsletters.pdf', ['newsletter' => $newsletter, 'download' => 1]) }}" class="btn btn-sm btn-success flex-grow-1">
                    <i class="bi bi-file-earmark-arrow-down me-1"></i> Download PDF
                  </a>
                  <a href="{{ route('newsletters.pdf', $newsletter) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light" title="Preview PDF"><i class="bi bi-eye"></i></a>
                  <a href="{{ route('newsletters.edit', $newsletter) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                  <button type="button" class="btn btn-sm btn-outline-danger" title="Delete" data-bs-toggle="modal" data-bs-target="#deleteNewsletter{{ $newsletter->id }}"><i class="bi bi-trash"></i></button>
                </div>
              </article>

              <div class="modal fade" id="deleteNewsletter{{ $newsletter->id }}" tabindex="-1" aria-labelledby="deleteNewsletterLabel{{ $newsletter->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                  <div class="modal-content border-0 shadow">
                    <div class="modal-body p-4 text-center">
                      <h5 class="fw-bold mb-2" id="deleteNewsletterLabel{{ $newsletter->id }}">Delete the {{ $newsletter->month->format('F Y') }} issue?</h5>
                      <p class="text-secondary mb-0">The activities stay published; only this issue and its featured selection are removed.</p>
                    </div>
                    <div class="modal-footer border-0 justify-content-center pb-4">
                      <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                      <form action="{{ route('newsletters.destroy', $newsletter) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger px-4">Delete</button>
                      </form>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        @if ($newsletters->hasPages())
          <div class="d-flex justify-content-end mt-4">{{ $newsletters->links('pagination::bootstrap-5') }}</div>
        @endif
      @endif

    </div>
  </div>
</main>
@endsection
