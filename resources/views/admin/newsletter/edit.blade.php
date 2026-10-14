@extends('admin.master')

@section('title', 'Edit Newsletter')

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="form-shell d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
          <h1 class="mb-0 fs-3">Edit {{ $newsletter->month->format('F Y') }} Issue</h1>
          <p class="page-subtitle">Last updated {{ $newsletter->updated_at->diffForHumans() }}. <a href="{{ route('newsletters.pdf', $newsletter) }}" target="_blank" rel="noopener">Preview current PDF</a></p>
        </div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('newsletters.index') }}">Newsletters</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit</li>
          </ol>
        </nav>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <form action="{{ route('newsletters.update', $newsletter) }}" method="POST">
        @csrf
        @method('PUT')

        @include('admin.newsletter.partials.form', [
          'reloadUrl' => route('newsletters.edit', $newsletter),
          'submitLabel' => 'Save changes',
        ])
      </form>
    </div>
  </div>
</main>
@endsection
