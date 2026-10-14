@extends('admin.master')

@section('title', 'Add User')

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="form-shell d-flex flex-wrap justify-content-between align-items-end gap-2">
        <div>
          <h1 class="mb-0 fs-3">Add User</h1>
          <p class="page-subtitle">Create an account directly. It can sign in straight away when set to Active.</p>
        </div>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>
            <li class="breadcrumb-item active" aria-current="page">Create</li>
          </ol>
        </nav>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <div class="form-shell">
        @include('admin.users.partials.form')
      </div>
    </div>
  </div>
</main>
@endsection
