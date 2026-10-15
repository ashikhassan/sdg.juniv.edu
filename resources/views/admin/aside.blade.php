@php
  $authUser = auth()->user();
  $onActivityList = request()->routeIs('activities.index', 'activity');
  $isReviewQueue = $onActivityList && request('status') === 'pending' && ! request()->boolean('mine');
  $isMine = $onActivityList && request()->boolean('mine');
  $isAllActivities = request()->routeIs('activities.show', 'activities.edit') || ($onActivityList && ! $isReviewQueue && ! $isMine);
@endphp

<!--begin::Sidebar-->
<aside class="app-sidebar sdg-sidebar shadow" data-bs-theme="dark">
  <div class="sidebar-brand">
    <a href="{{ route('dashboard') }}" class="brand-link d-flex align-items-center gap-2 text-decoration-none">
      <span class="brand-mark" aria-hidden="true"></span>
      <span class="brand-text lh-sm">
        <span class="d-block fw-bold">SDG Portal</span>
        <small class="d-block text-white-50" style="font-size: 0.7rem;">Jahangirnagar University</small>
      </span>
    </a>
  </div>

  <div class="sidebar-wrapper">
    <nav class="mt-2" aria-label="Main navigation">
      <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false" id="navigation">

        <li class="nav-header">OVERVIEW</li>
        <li class="nav-item">
          <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="nav-icon bi bi-grid-1x2"></i>
            <p>Dashboard</p>
          </a>
        </li>

        <li class="nav-header">ACTIVITIES</li>
        <li class="nav-item">
          <a href="{{ route('activities.index') }}" class="nav-link {{ $isAllActivities ? 'active' : '' }}">
            <i class="nav-icon bi bi-collection"></i>
            <p>All Activities</p>
          </a>
        </li>
        @if ($authUser?->canModerate())
          <li class="nav-item">
            <a href="{{ route('activities.index', ['status' => 'pending']) }}" class="nav-link {{ $isReviewQueue ? 'active' : '' }}">
              <i class="nav-icon bi bi-inbox"></i>
              <p>
                Review Queue
                @if ($sidebarCounts['review'] > 0)
                  <span class="nav-badge badge text-bg-warning">{{ $sidebarCounts['review'] }}</span>
                @endif
              </p>
            </a>
          </li>
        @endif
        <li class="nav-item">
          <a href="{{ route('activities.index', ['mine' => 1]) }}" class="nav-link {{ $isMine ? 'active' : '' }}">
            <i class="nav-icon bi bi-person-workspace"></i>
            <p>
              My Activities
              @if ($sidebarCounts['needsRevision'] > 0)
                <span class="nav-badge badge text-bg-danger" title="Need your revision">{{ $sidebarCounts['needsRevision'] }}</span>
              @endif
            </p>
          </a>
        </li>
        <li class="nav-item">
          <a href="{{ route('activities.create') }}" class="nav-link {{ request()->routeIs('activities.create') ? 'active' : '' }}">
            <i class="nav-icon bi bi-plus-circle"></i>
            <p>Add Activity</p>
          </a>
        </li>

        @if ($authUser?->canModerate())
          <li class="nav-header">PUBLISHING</li>
          @if ($authUser->isAdmin())
            <li class="nav-item">
              <a href="{{ route('newsletters.index') }}" class="nav-link {{ request()->routeIs('newsletters.*') ? 'active' : '' }}">
                <i class="nav-icon bi bi-newspaper"></i>
                <p>Newsletters</p>
              </a>
            </li>
          @endif
          <li class="nav-item">
            <a href="{{ route('subscribers.index') }}" class="nav-link {{ request()->routeIs('subscribers.*') ? 'active' : '' }}">
              <i class="nav-icon bi bi-envelope-heart"></i>
              <p>
                Subscribers
                @if ($sidebarCounts['subscribers'] > 0)
                  <span class="nav-badge badge text-bg-success" title="Active subscribers">{{ $sidebarCounts['subscribers'] }}</span>
                @endif
              </p>
            </a>
          </li>
        @endif

        @if ($authUser?->isAdmin() || $authUser?->canModerate() || $authUser?->can('manage users'))
          <li class="nav-header">ADMINISTRATION</li>
        @endif
        @if ($authUser?->isAdmin() || $authUser?->can('manage users'))
          <li class="nav-item">
            <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
              <i class="nav-icon bi bi-people"></i>
              <p>
                Users
                @if ($sidebarCounts['pendingUsers'] > 0)
                  <span class="nav-badge badge text-bg-info" title="Awaiting approval">{{ $sidebarCounts['pendingUsers'] }}</span>
                @endif
              </p>
            </a>
          </li>
        @endif
        @if ($authUser?->isAdmin() || $authUser?->canModerate() || $authUser?->can('manage users'))
          <li class="nav-item">
            <a href="{{ route('audit-logs.index') }}" class="nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
              <i class="nav-icon bi bi-shield-check"></i>
              <p>Audit Trail</p>
            </a>
          </li>
        @endif
        @if ($authUser?->isAdmin())
          <li class="nav-item">
            <a href="{{ route('settings.index') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
              <i class="nav-icon bi bi-stars"></i>
              <p>AI Settings</p>
            </a>
          </li>
        @endif
      </ul>
    </nav>

    @if ($authUser)
      <div class="sidebar-user">
        <span class="avatar-initials">{{ $authUser->initials() }}</span>
        <div class="flex-grow-1 lh-sm overflow-hidden">
          <div class="fw-semibold text-truncate small">{{ $authUser->name }}</div>
          <small class="text-white-50 text-capitalize">{{ $authUser->getRoleNames()->first() ?? 'user' }}</small>
        </div>
        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn btn-sm btn-link text-white-50 p-1" title="Open public portal">
          <i class="bi bi-box-arrow-up-right"></i>
        </a>
      </div>
    @endif
  </div>
</aside>
<!--end::Sidebar-->
