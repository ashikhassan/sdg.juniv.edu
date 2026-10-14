@extends('admin.master')

@section('title', 'Edit Activity')

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="form-shell d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
          <h1 class="mb-0 fs-3">Edit Activity / Program</h1>
          <p class="page-subtitle"><code>{{ $activity->id }}</code> · {{ $statuses[$activity->status] ?? $activity->status }} · last updated {{ $activity->updated_at->diffForHumans() }}</p>
        </div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('activities.index') }}">Activities / Programs</a></li>
            <li class="breadcrumb-item"><a href="{{ route('activities.show', $activity) }}">{{ $activity->id }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit</li>
          </ol>
        </nav>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      @include('admin.activity.partials.form')
    </div>
  </div>
</main>
@endsection
