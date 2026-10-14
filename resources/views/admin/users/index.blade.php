@extends('admin.master')

@section('title', 'Users')

@php
  $roleTone = ['admin' => 'danger', 'moderator' => 'info', 'user' => 'secondary'];
  $hasFilters = $search !== '' || $selectedRole !== '' || $selectedStatus !== '';
@endphp

@section('main')
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row align-items-center g-2">
        <div class="col-sm-7">
          <h1 class="mb-0 fs-3">User Management</h1>
          <p class="page-subtitle">Approve registrations, assign roles and manage access.</p>
        </div>
        <div class="col-sm-5 text-sm-end">
          <a href="{{ route('users.create') }}" class="btn btn-primary shadow-sm"><i class="bi bi-person-plus me-1"></i> Add User</a>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">

      @foreach (['success' => 'check-circle-fill', 'error' => 'exclamation-triangle-fill'] as $flash => $icon)
        @if (session($flash))
          <div class="alert alert-{{ $flash === 'error' ? 'danger' : 'success' }} alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-{{ $icon }} me-2"></i>{{ session($flash) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        @endif
      @endforeach

      {{-- KPIs --}}
      <div class="row g-3 mb-4">
        @foreach ([
          ['Total users', $summary['total'], 'people', 'primary', route('users.index')],
          ['Awaiting approval', $summary['pending'], 'hourglass-split', 'warning', route('users.index', ['status' => 'pending'])],
          ['Active', $summary['active'], 'person-check', 'success', route('users.index', ['status' => 'active'])],
          ['Admins / Moderators', $summary['admins'].' / '.$summary['moderators'], 'shield-lock', 'info', route('users.index', ['role' => 'admin'])],
        ] as [$label, $value, $icon, $tone, $link])
          <div class="col-xl-3 col-sm-6">
            <a href="{{ $link }}" class="stat-card">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="stat-label">{{ $label }}</div>
                  <div class="stat-value">{{ $value }}</div>
                </div>
                <span class="stat-icon bg-{{ $tone }}-subtle text-{{ $tone }}-emphasis"><i class="bi bi-{{ $icon }}"></i></span>
              </div>
            </a>
          </div>
        @endforeach
      </div>

      {{-- Filters --}}
      <form method="GET" action="{{ route('users.index') }}" class="filter-bar mb-4">
        <div class="row g-2 align-items-center">
          <div class="col-lg-5">
            <div class="input-group">
              <span class="input-group-text bg-transparent"><i class="bi bi-search"></i></span>
              <input type="search" name="search" class="form-control" placeholder="Search name or email…" value="{{ $search }}" aria-label="Search users">
            </div>
          </div>
          <div class="col-sm-6 col-lg-2">
            <select name="role" class="form-select" onchange="this.form.submit()" aria-label="Filter by role">
              <option value="">All roles</option>
              @foreach ($roles as $roleName)
                <option value="{{ $roleName }}" @selected($selectedRole === $roleName)>{{ ucfirst($roleName) }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-sm-6 col-lg-3">
            <select name="status" class="form-select" onchange="this.form.submit()" aria-label="Filter by status">
              <option value="">All statuses</option>
              @foreach ($statuses as $statusCode => $statusLabel)
                <option value="{{ $statusCode }}" @selected($selectedStatus === $statusCode)>{{ $statusLabel }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-lg-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Apply</button>
            @if ($hasFilters)
              <a href="{{ route('users.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
            @endif
          </div>
        </div>
      </form>

      {{-- Users table --}}
      <div class="card card-soft">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th class="ps-4">User</th>
                <th>Role</th>
                <th>Status</th>
                <th class="text-center">Activities</th>
                <th>Joined</th>
                <th class="text-end pe-4">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($users as $userItem)
                @php($role = $userItem->roles->first()?->name ?? 'user')
                <tr @class(['table-warning' => $userItem->isPending()])>
                  <td class="ps-4">
                    <div class="d-flex align-items-center gap-3">
                      <span class="avatar-initials avatar-lg">{{ $userItem->initials() }}</span>
                      <div style="min-width: 0;">
                        <div class="fw-semibold text-body-emphasis">
                          {{ $userItem->name }}
                          @if (auth()->user()->is($userItem))
                            <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis ms-1">You</span>
                          @endif
                        </div>
                        <div class="media-meta text-truncate">{{ $userItem->email }}</div>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span class="badge rounded-pill bg-{{ $roleTone[$role] ?? 'secondary' }}-subtle text-{{ $roleTone[$role] ?? 'secondary' }}-emphasis text-capitalize px-3 py-2">{{ $role }}</span>
                  </td>
                  <td>
                    <span class="status-pill {{ $userItem->statusPillClass() }}">{{ $statuses[$userItem->status] ?? ucfirst($userItem->status) }}</span>
                  </td>
                  <td class="text-center">
                    @if ($userItem->activities_count > 0)
                      <a href="{{ route('activities.index', ['search' => $userItem->name]) }}" class="fw-semibold text-decoration-none">{{ $userItem->activities_count }}</a>
                    @else
                      <span class="text-secondary">0</span>
                    @endif
                  </td>
                  <td class="media-meta text-nowrap">{{ $userItem->created_at->format('M d, Y') }}<br>{{ $userItem->created_at->diffForHumans() }}</td>
                  <td class="text-end pe-4 text-nowrap">
                    @if ($userItem->isPending())
                      <form action="{{ route('users.approve', $userItem) }}" method="POST" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3"><i class="bi bi-check2 me-1"></i>Approve</button>
                      </form>
                    @endif
                    <a href="{{ route('users.edit', $userItem) }}" class="btn btn-sm btn-outline-primary" title="Edit user"><i class="bi bi-pencil"></i></a>
                    @unless (auth()->user()->is($userItem))
                      <button type="button" class="btn btn-sm btn-outline-danger" title="Delete user" data-bs-toggle="modal" data-bs-target="#deleteUserModal{{ $userItem->id }}">
                        <i class="bi bi-trash"></i>
                      </button>
                    @endunless
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6">
                    <div class="empty-state">
                      <i class="bi bi-people d-block mb-2"></i>
                      {{ $hasFilters ? 'No users match these filters.' : 'No users yet.' }}
                    </div>
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($users->hasPages())
          <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-secondary">Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }}</small>
            {{ $users->links('pagination::bootstrap-5') }}
          </div>
        @endif
      </div>

      @foreach ($users as $userItem)
        @unless (auth()->user()->is($userItem))
          <div class="modal fade" id="deleteUserModal{{ $userItem->id }}" tabindex="-1" aria-labelledby="deleteUserLabel{{ $userItem->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content border-0 shadow">
                <div class="modal-body p-4 text-center">
                  <span class="stat-icon bg-danger-subtle text-danger mx-auto mb-3" style="width: 56px; height: 56px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 1.5rem;"><i class="bi bi-person-x"></i></span>
                  <h5 class="fw-bold mb-2" id="deleteUserLabel{{ $userItem->id }}">Delete {{ $userItem->name }}?</h5>
                  <p class="text-secondary mb-0">
                    {{ $userItem->email }} will lose access immediately.
                    @if ($userItem->activities_count > 0)
                      Their {{ $userItem->activities_count }} {{ Str::plural('activity', $userItem->activities_count) }} will be kept without an author.
                    @endif
                    Consider <strong>suspending</strong> instead if they may return.
                  </p>
                </div>
                <div class="modal-footer border-0 justify-content-center pb-4">
                  <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                  <form action="{{ route('users.destroy', $userItem) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger px-4">Delete user</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        @endunless
      @endforeach

    </div>
  </div>
</main>
@endsection
