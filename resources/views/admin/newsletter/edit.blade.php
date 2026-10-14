@extends('admin.master')

@section('title', 'Edit Newsletter')

@section('main')
<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Edit Newsletter</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('newsletters.index') }}">Newsletters</a></li>
              <li class="breadcrumb-item active" aria-current="page">Edit</li>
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
      <form action="{{ route('newsletters.update', $newsletter) }}" method="POST">
        @csrf
        @method('PUT')

        @include('admin.newsletter.partials.form', [
          'reloadUrl' => route('newsletters.edit', $newsletter),
          'submitLabel' => 'Update Newsletter',
        ])
      </form>
    </div>
  </div>
  <!--end::App Content-->
</main>
@endsection
