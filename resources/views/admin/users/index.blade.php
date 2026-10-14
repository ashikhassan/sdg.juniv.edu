@extends('admin.master')

@section('title', 'Users')

@section('main')
<main class="app-main">
  <!--begin::App Content Header-->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">User Management</h1>
        </div>
        <div class="col-sm-6">
          <nav aria-label="breadcrumb">
            <ol class="breadcrumb float-sm-end mb-0">
              <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Users</li>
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

      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
          <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      <!-- Summary KPI Cards -->
      <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
          <div class="card h-100 border-start border-primary border-4 shadow-sm">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between">
                <div>
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">Total Users</p>
                  <h3 class="mb-0 fw-bold">{{ $summary['total'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-primary-subtle text-primary">
                  <i class="bi bi-people fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="card h-100 border-start border-warning border-4 shadow-sm">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between">
                <div>
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">Pending Approvals</p>
                  <h3 class="mb-0 fw-bold text-warning">{{ $summary['pending'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-warning-subtle text-warning">
                  <i class="bi bi-hourglass-split fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="card h-100 border-start border-success border-4 shadow-sm">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between">
                <div>
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">Active Accounts</p>
                  <h3 class="mb-0 fw-bold text-success">{{ $summary['active'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-success-subtle text-success">
                  <i class="bi bi-person-check fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="card h-100 border-start border-info border-4 shadow-sm">
            <div class="card-body">
              <div class="d-flex align-items-center justify-content-between">
                <div>
                  <p class="text-secondary small text-uppercase fw-semibold mb-1">Admins / Mods</p>
                  <h3 class="mb-0 fw-bold text-info">{{ $summary['admins'] }} / {{ $summary['moderators'] }}</h3>
                </div>
                <div class="rounded-circle p-3 bg-info-subtle text-info">
                  <i class="bi bi-shield-lock fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Users Table Card -->
      <div class="card shadow-sm mb-4">
        <div class="card-header bg-body py-3">
          <div class="row g-2 align-items-center">
            <div class="col-md-4">
              <h3 class="card-title fw-bold mb-0">
                <i class="bi bi-people-fill me-2 text-primary"></i>All Users
              </h3>
            </div>
            <div class="col-md-8">
              <form method="GET" action="{{ route('users.index') }}" class="d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
                <!-- Search -->
                <div class="input-group input-group-sm" style="max-width: 200px;">
                  <span class="input-group-text"><i class="bi bi-search"></i></span>
                  <input
                    type="search"
                    name="search"
                    class="form-control"
                    placeholder="Search name/email..."
                    value="{{ $search }}"
                  />
                </div>

                <!-- Role Filter -->
                <select name="role" class="form-select form-select-sm" style="max-width: 140px;" onchange="this.form.submit()">
                  <option value="">All Roles</option>
                  @foreach ($roles as $roleName)
                    <option value="{{ $roleName }}" {{ $selectedRole === $roleName ? 'selected' : '' }}>
                      {{ ucfirst($roleName) }}
                    </option>
                  @endforeach
                </select>

                <!-- Status Filter -->
                <select name="status" class="form-select form-select-sm" style="max-width: 150px;" onchange="this.form.submit()">
                  <option value="">All Statuses</option>
                  @foreach ($statuses as $statusCode => $statusLabel)
                    <option value="{{ $statusCode }}" {{ $selectedStatus === $statusCode ? 'selected' : '' }}>
                      {{ $statusLabel }}
                    </option>
                  @endforeach
                </select>

                <button class="btn btn-outline-secondary btn-sm" type="submit">Filter</button>

                @if ($search !== '' || $selectedRole !== '' || $selectedStatus !== '')
                  <a href="{{ route('users.index') }}" class="btn btn-outline-danger btn-sm" title="Clear Filters">
                    <i class="bi bi-x-circle"></i> Clear
                  </a>
                @endif

                <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
                  <i class="bi bi-person-plus-fill me-1"></i> Add User
                </a>
              </form>
            </div>
          </div>
        </div>

        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th>User Details</th>
                  <th>Assigned Role</th>
                  <th>Account Status</th>
                  <th>Authored Activities</th>
                  <th>Joined Date</th>
                  <th class="text-end" style="min-width: 120px;">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($users as $userItem)
                  <tr>
                    <td>
                      <div class="d-flex align-items-center">
                        <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center me-3" style="width: 38px; height: 38px;">
                          {{ strtoupper(substr($userItem->name, 0, 2)) }}
                        </div>
                        <div>
                          <div class="fw-semibold text-body">{{ $userItem->name }}</div>
                          <div class="text-secondary small">{{ $userItem->email }}</div>
                        </div>
                      </div>
                    </td>
                    <td>
                      @foreach ($userItem->roles as $role)
                        <span class="badge {{ $role->name === 'admin' ? 'text-bg-danger' : ($role->name === 'moderator' ? 'text-bg-info' : 'text-bg-secondary') }} text-uppercase fw-semibold px-2 py-1">
                          {{ $role->name }}
                        </span>
                      @endforeach
                    </td>
                    <td>
                      @if ($userItem->status === 'active')
                        <span class="badge text-bg-success"><i class="bi bi-check-circle-fill me-1"></i> Active</span>
                      @elseif ($userItem->status === 'pending')
                        <span class="badge text-bg-warning text-body-emphasis"><i class="bi bi-hourglass-split me-1"></i> Pending Approval</span>
                      @else
                        <span class="badge text-bg-secondary"><i class="bi bi-slash-circle me-1"></i> Suspended</span>
                      @endif
                    </td>
                    <td>
                      <span class="badge bg-body-tertiary text-body-emphasis border">
                        <i class="bi bi-calendar-check me-1 text-primary"></i> {{ $userItem->activities_count }} activities
                      </span>
                    </td>
                    <td class="small text-secondary text-nowrap">
                      {{ $userItem->created_at->format('M d, Y') }}
                    </td>
                    <td class="text-end text-nowrap">
                      <div class="btn-group btn-group-sm">
                        <a href="{{ route('users.edit', $userItem) }}" class="btn btn-outline-primary" title="Edit User">
                          <i class="bi bi-pencil"></i>
                        </a>

                        @if (auth()->id() !== $userItem->id)
                          <button
                            type="button"
                            class="btn btn-outline-danger"
                            title="Delete User"
                            data-bs-toggle="modal"
                            data-bs-target="#deleteUserModal{{ $userItem->id }}"
                          >
                            <i class="bi bi-trash"></i>
                          </button>
                        @endif
                      </div>

                      @if (auth()->id() !== $userItem->id)
                        <!-- Delete User Modal -->
                        <div class="modal fade" id="deleteUserModal{{ $userItem->id }}" tabindex="-1" aria-hidden="true">
                          <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content text-start">
                              <div class="modal-header">
                                <h5 class="modal-title text-danger">
                                  <i class="bi bi-exclamation-triangle-fill me-2"></i>Confirm Delete User
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                              </div>
                              <div class="modal-body">
                                <p>Are you sure you want to permanently delete user <strong>"{{ $userItem->name }}"</strong> ({{ $userItem->email }})?</p>
                                <p class="text-secondary small mb-0">This will remove their permissions and system access.</p>
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                <form action="{{ route('users.destroy', $userItem) }}" method="POST" class="d-inline">
                                  @csrf
                                  @method('DELETE')
                                  <button type="submit" class="btn btn-danger btn-sm">Yes, Delete</button>
                                </form>
                              </div>
                            </div>
                          </div>
                        </div>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" class="text-center py-5 text-secondary">
                      <i class="bi bi-person-x fs-1 d-block mb-2 text-muted"></i>
                      <h5>No users found</h5>
                      <p class="small mb-3">Try adjusting your filters or search terms.</p>
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        @if ($users->hasPages())
          <div class="card-footer bg-body d-flex justify-content-between align-items-center py-3">
            <small class="text-secondary">
              Showing {{ $users->firstItem() }} to {{ $users->lastItem() }} of {{ $users->total() }} users
            </small>
            <div>
              {{ $users->links('pagination::bootstrap-5') }}
            </div>
          </div>
        @endif
      </div>

    </div>
  </div>
  <!--end::App Content-->
</main>
@endsection
