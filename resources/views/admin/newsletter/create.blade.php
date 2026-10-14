@extends('admin.master')

@section('title', 'Create Newsletter')

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="form-shell d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
          <h1 class="mb-0 fs-3">Create Newsletter</h1>
          <p class="page-subtitle">Pick a month and up to five highlights for the PDF issue.</p>
        </div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('newsletters.index') }}">Newsletters</a></li>
            <li class="breadcrumb-item active" aria-current="page">Create</li>
          </ol>
        </nav>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <form action="{{ route('newsletters.store') }}" method="POST">
        @csrf

        @include('admin.newsletter.partials.form', [
          'reloadUrl' => route('newsletters.create'),
          'submitLabel' => 'Create newsletter',
        ])
      </form>
    </div>
  </div>
</main>
@endsection
