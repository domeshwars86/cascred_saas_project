{{--
    Sticky topbar living inside .cc-main, to the right of the sidebar.
    Carries: mobile drawer toggle, desktop sidebar collapse toggle, a
    (currently non-functional placeholder) global search input, and the
    notifications + user menu migrated from the old top navbar.
--}}
@php($unreadNotifications = Auth::user()->unreadNotifications)

<header class="cc-topbar">
    <button type="button" class="btn cc-sidebar-toggle cc-sidebar-toggle-mobile d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="{{ __('Open navigation') }}">
        <i class="bi bi-list"></i>
    </button>

    <button type="button" class="btn cc-sidebar-toggle cc-sidebar-toggle-desktop d-none d-lg-inline-flex" id="ccSidebarCollapseToggle" aria-label="{{ __('Collapse sidebar') }}">
        <i class="bi bi-layout-sidebar-inset"></i>
    </button>

    <div class="cc-topbar-search-wrap flex-grow-1">
        <div class="cc-topbar-search">
            <i class="bi bi-search"></i>
            <input type="search" class="form-control" placeholder="{{ __('Search loans, customers...') }}" aria-label="{{ __('Search') }}" disabled>
            <kbd class="cc-topbar-search-kbd">Ctrl K</kbd>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        <div class="dropdown">
            <button class="btn cc-sidebar-toggle position-relative" type="button" id="notificationsMenu" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Notifications') }}">
                <i class="bi bi-bell"></i>
                @if ($unreadNotifications->isNotEmpty())
                    <span class="badge rounded-pill text-bg-danger position-absolute top-0 end-0" style="font-size: 0.6rem;">{{ $unreadNotifications->count() }}</span>
                @endif
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationsMenu" style="min-width: 20rem;">
                @forelse ($unreadNotifications->take(5) as $notification)
                    <li>
                        <a class="dropdown-item small text-wrap"
                           href="{{ isset($notification->data['loan_id']) ? route('loans.show', $notification->data['loan_id']) : route('notifications.index') }}">
                            {{ $notification->data['message'] ?? __('Notification') }}
                        </a>
                    </li>
                @empty
                    <li><span class="dropdown-item-text small text-muted">{{ __('No new notifications.') }}</span></li>
                @endforelse
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item small" href="{{ route('notifications.index') }}">{{ __('View all') }}</a></li>
            </ul>
        </div>

        <div class="dropdown">
            <button class="btn cc-sidebar-toggle d-flex align-items-center gap-2" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                <x-avatar :name="Auth::user()->name" :size="1.75" />
                <span class="d-none d-md-inline cc-text-sm">{{ Auth::user()->name }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                <li>
                    <a class="dropdown-item" href="{{ route('profile.edit') }}">
                        <i class="bi bi-person-circle me-2"></i>{{ __('Profile') }}
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item">
                            <i class="bi bi-box-arrow-right me-2"></i>{{ __('Log Out') }}
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
