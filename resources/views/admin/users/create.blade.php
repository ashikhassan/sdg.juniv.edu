@extends('admin.master')

@section('title', 'Add User')

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Add New User</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>
              <li class="breadcrumb-item active" aria-current="page">Create</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <div class="row justify-content-center">
        <div class="col-lg-8">

          @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
              <i class="bi bi-exclamation-triangle-fill me-2"></i>
              <strong>Please check the errors below:</strong>
              <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          <div class="card card-soft mb-4">
            <div class="card-header bg-primary text-white py-3">
              <h4 class="card-title mb-0 fw-bold">
                <i class="bi bi-person-plus-fill me-2"></i>Create User Account
              </h4>
            </div>

            <form action="{{ route('users.store') }}" method="POST">
              @csrf
              <div class="card-body p-4">

                <!-- Name -->
                <div class="mb-3">
                  <label for="name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                  <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-control @error('name') is-invalid @enderror"
                    placeholder="Enter user's name"
                    value="{{ old('name') }}"
                    required
                  />
                  @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                <!-- Email -->
                <div class="mb-3">
                  <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                  <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control @error('email') is-invalid @enderror"
                    placeholder="user@juniv.edu"
                    value="{{ old('email') }}"
                    required
                  />
                  @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                <!-- Password -->
                <div class="mb-4">
                  <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                  <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="Set account password (min. 8 characters)"
                    required
                  />
                  @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>

                <div class="row g-3">
                  <!-- Role -->
                  <div class="col-md-6">
                    <label for="role" class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
                    <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                      @foreach ($roles as $roleName)
                        <option value="{{ $roleName }}" {{ old('role', 'user') === $roleName ? 'selected' : '' }}>
                          {{ ucfirst($roleName) }}
                        </option>
                      @endforeach
                    </select>
                    <div class="form-text">Admins have full access, Moderators review events, Users author events.</div>
                    @error('role')
                      <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                  </div>

                  <!-- Status -->
                  <div class="col-md-6">
                    <label for="status" class="form-label fw-semibold">Account Status <span class="text-danger">*</span></label>
                    <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                      @foreach ($statuses as $statusCode => $statusLabel)
                        <option value="{{ $statusCode }}" {{ old('status', 'active') === $statusCode ? 'selected' : '' }}>
                          {{ $statusLabel }}
                        </option>
                      @endforeach
                    </select>
                    <div class="form-text">Only active users can sign in to the platform.</div>
                    @error('status')
                      <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                  </div>
                </div>

              </div>
              <div class="card-footer bg-body-tertiary py-3 d-flex justify-content-between align-items-center">
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">
                  <i class="bi bi-arrow-left me-1"></i> Back to Users
                </a>
                <button type="submit" class="btn btn-primary px-4">
                  <i class="bi bi-check-lg me-1"></i> Save User
                </button>
              </div>
            </form>
          </div>

        </div>
      </div>
    </div>
  </div>
</main>
@endsection
