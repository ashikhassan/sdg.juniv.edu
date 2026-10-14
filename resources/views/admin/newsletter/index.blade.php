@extends('admin.master')

@section('title', 'Newsletters')

@section('main')
<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Monthly Newsletters</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Newsletters</li>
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

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
          <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      <div class="card card-soft">
        <div class="card-header bg-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h5 class="card-title mb-0 fw-bold"><i class="bi bi-newspaper text-primary me-2"></i>Newsletter Issues</h5>
            <small class="text-secondary">Each issue features up to {{ \App\Models\Newsletter::MAX_FEATURED }} activities; other activities published that month are listed as links.</small>
          </div>
          <a href="{{ route('newsletters.create') }}" class="btn btn-primary btn-sm shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> New Newsletter
          </a>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th class="ps-3">Month</th>
                  <th>Title</th>
                  <th class="text-center">Featured</th>
                  <th class="text-center">Other Links</th>
                  <th>Created By</th>
                  <th class="text-end pe-3">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($newsletters as $newsletter)
                  <tr>
                    <td class="ps-3 fw-semibold text-nowrap">{{ $newsletter->month->format('F Y') }}</td>
                    <td>{{ $newsletter->title }}</td>
                    <td class="text-center"><span class="badge text-bg-primary">{{ $newsletter->featured_activities_count }}</span></td>
                    <td class="text-center"><span class="badge bg-body-tertiary text-body-secondary border">{{ $newsletter->otherActivities()->count() }}</span></td>
                    <td class="small text-secondary">{{ $newsletter->creator?->name ?? '—' }}</td>
                    <td class="text-end pe-3 text-nowrap">
                      <a href="{{ route('newsletters.pdf', $newsletter) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Preview PDF">
                        <i class="bi bi-eye"></i>
                      </a>
                      <a href="{{ route('newsletters.pdf', ['newsletter' => $newsletter, 'download' => 1]) }}" class="btn btn-sm btn-outline-success" title="Download PDF">
                        <i class="bi bi-file-earmark-pdf"></i>
                      </a>
                      <a href="{{ route('newsletters.edit', $newsletter) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <form action="{{ route('newsletters.destroy', $newsletter) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this newsletter issue?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" class="text-center text-secondary py-5">
                      <i class="bi bi-newspaper fs-2 d-block mb-2 text-primary"></i>
                      No newsletters yet. Click <strong>"New Newsletter"</strong> to create the first monthly issue.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
        @if ($newsletters->hasPages())
          <div class="card-footer bg-body">
            {{ $newsletters->links() }}
          </div>
        @endif
      </div>

    </div>
  </div>
  <!--end::App Content-->
</main>
@endsection
