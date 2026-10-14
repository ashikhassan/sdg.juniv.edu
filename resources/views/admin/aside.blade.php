<!--begin::Sidebar-->
      <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <!--begin::Sidebar Brand-->
        <div class="sidebar-brand">
          <!--begin::Brand Link-->
          <a href="{{ route('dashboard') }}" class="brand-link">
            <!--begin::Brand Image-->
            <img
              src="{{ asset('admin/assets/img/AdminLTELogo.png') }}"
              alt="AdminLTE Logo"
              class="brand-image opacity-75 shadow"
            />
            <!--end::Brand Image-->
            <!--begin::Brand Text-->
            <span class="brand-text fw-light">{{ config('app.name') }}</span>
            <!--end::Brand Text-->
          </a>
          <!--end::Brand Link-->
        </div>
        <!--end::Sidebar Brand-->
        <!--begin::Sidebar Search-->
        <div class="sidebar-search" role="search">
          <label for="sidebar-search-input" class="visually-hidden">Filter menu</label>
          <input
            type="search"
            id="sidebar-search-input"
            class="form-control form-control-sm"
            placeholder="Filter menu…"
            autocomplete="off"
            data-lte-toggle="sidebar-search"
            data-lte-target="#navigation"
          />
          <p class="fs-7 text-secondary mt-2 mb-0" data-lte-search-empty role="status" hidden>
            No matching pages.
          </p>
        </div>
        <!--end::Sidebar Search-->
        <!--begin::Sidebar Wrapper-->
        <div class="sidebar-wrapper">
          <nav class="mt-2" aria-label="Main navigation">
            <!--begin::Sidebar Menu-->
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false" id="navigation">
              <li class="nav-item">
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-speedometer2"></i>
                  <p>Dashboard</p>
                </a>
              </li>

              <li class="nav-item {{ request()->routeIs('activities.*') || request()->routeIs('activity') || request()->routeIs('events.*') ? 'menu-open' : '' }}">
                <a href="#" class="nav-link {{ request()->routeIs('activities.*') || request()->routeIs('activity') || request()->routeIs('events.*') ? 'active' : '' }}">
                  <i class="nav-icon bi bi-calendar-event"></i>
                  <p>
                    Activities / Programs
                    <i class="nav-arrow bi bi-chevron-right"></i>
                  </p>
                </a>
                <ul class="nav nav-treeview">
                  <li class="nav-item">
                    <a href="{{ route('activities.index') }}" class="nav-link {{ request()->routeIs('activities.index') || request()->routeIs('activity') || request()->routeIs('events.index') ? 'active' : '' }}">
                      <i class="nav-icon bi bi-circle"></i>
                      <p>All Activities / Programs</p>
                    </a>
                  </li>
                  <li class="nav-item">
                    <a href="{{ route('activities.create') }}" class="nav-link {{ request()->routeIs('activities.create') || request()->routeIs('events.create') ? 'active' : '' }}">
                      <i class="nav-icon bi bi-circle"></i>
                      <p>Add Activity / Program</p>
                    </a>
                  </li>
                </ul>
              </li>
              @if (auth()->check() && (auth()->user()->isAdmin() || auth()->user()->can('manage users')))
                <li class="nav-item {{ request()->routeIs('users.*') ? 'menu-open' : '' }}">
                  <a href="#" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <i class="nav-icon bi bi-people-fill"></i>
                    <p>
                      Users
                      <i class="nav-arrow bi bi-chevron-right"></i>
                    </p>
                  </a>
                  <ul class="nav nav-treeview">
                    <li class="nav-item">
                      <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.index') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-circle"></i>
                        <p>All Users</p>
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="{{ route('users.create') }}" class="nav-link {{ request()->routeIs('users.create') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-circle"></i>
                        <p>Add User</p>
                      </a>
                    </li>
                  </ul>
                </li>
              @endif

              @if (auth()->check() && auth()->user()->isAdmin())
                <li class="nav-item">
                  <a href="{{ route('newsletters.index') }}" class="nav-link {{ request()->routeIs('newsletters.*') ? 'active' : '' }}">
                    <i class="nav-icon bi bi-newspaper"></i>
                    <p>Newsletters</p>
                  </a>
                </li>
              @endif

              @if (auth()->check() && (auth()->user()->isAdmin() || auth()->user()->canModerate() || auth()->user()->can('manage users')))
                <li class="nav-item">
                  <a href="{{ route('audit-logs.index') }}" class="nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                    <i class="nav-icon bi bi-clock-history"></i>
                    <p>Audit Trail</p>
                  </a>
                </li>
              @endif

              @if (auth()->check() && auth()->user()->isAdmin())
                <li class="nav-item">
                  <a href="{{ route('settings.index') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <i class="nav-icon bi bi-sliders"></i>
                    <p>AI Settings</p>
                  </a>
                </li>
              @endif
            </ul>
            <!--end::Sidebar Menu-->

            {{-- <!-- Docs CTA (bottom of sidebar) -->
            <div class="p-3 mt-3 border-top border-secondary border-opacity-25">
              <a
                href="./docs/introduction.html"
                class="btn btn-sm btn-outline-light w-100 d-flex align-items-center justify-content-center gap-2"
              >
                <i class="bi bi-book" aria-hidden="true"></i>
                View documentation
              </a>
            </div> --}}
          </nav>
        </div>
        <!--end::Sidebar Wrapper-->
      </aside>
      <!--end::Sidebar-->