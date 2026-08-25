<nav class="navbar navbar-expand-sm navbar-dark">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="{{ route('dashboard') }}">
            <x-application-logo style="width: 2rem; height: 2rem;" class="text-primary me-2" />
            {{ config('app.name', 'CasCred') }}
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        <i class="bi bi-speedometer2 me-1"></i> {{ __('Dashboard') }}
                    </x-nav-link>
                </li>
                <li class="nav-item">
                    <x-nav-link :href="route('loans.index')" :active="request()->routeIs('loans.*')">
                        <i class="bi bi-cash-coin me-1"></i> {{ __('Loans') }}
                    </x-nav-link>
                </li>
                <li class="nav-item">
                    <x-nav-link :href="route('branches.index')" :active="request()->routeIs('branches.*')">
                        <i class="bi bi-diagram-3 me-1"></i> {{ __('Branches') }}
                    </x-nav-link>
                </li>
                <li class="nav-item">
                    <x-nav-link :href="route('employees.index')" :active="request()->routeIs('employees.*')">
                        <i class="bi bi-person-badge me-1"></i> {{ __('Employees') }}
                    </x-nav-link>
                </li>
                <li class="nav-item">
                    <x-nav-link :href="route('customers.index')" :active="request()->routeIs('customers.*')">
                        <i class="bi bi-people me-1"></i> {{ __('Customers') }}
                    </x-nav-link>
                </li>
                @can('report.view')
                    <li class="nav-item">
                        <x-nav-link :href="route('reports.loans')" :active="request()->routeIs('reports.*')">
                            <i class="bi bi-bar-chart-line me-1"></i> {{ __('Reports') }}
                        </x-nav-link>
                    </li>
                @endcan
                @can('settings.update')
                    <li class="nav-item">
                        <x-nav-link :href="route('settings.edit')" :active="request()->routeIs('settings.*')">
                            <i class="bi bi-gear me-1"></i> {{ __('Settings') }}
                        </x-nav-link>
                    </li>
                @endcan
            </ul>

            <ul class="navbar-nav">
                @php($unreadNotifications = Auth::user()->unreadNotifications)
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle position-relative" href="#" id="notificationsMenu" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-bell"></i>
                        {{ __('Notifications') }}
                        @if ($unreadNotifications->isNotEmpty())
                            <span class="badge rounded-pill text-bg-danger">{{ $unreadNotifications->count() }}</span>
                        @endif
                    </a>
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
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userMenu" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="rounded-circle bg-primary d-inline-flex align-items-center justify-content-center me-2"
                              style="width: 1.75rem; height: 1.75rem; font-size: 0.75rem; font-weight: 700;">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </span>
                        {{ Auth::user()->name }}
                    </a>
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
                </li>
            </ul>
        </div>
    </div>
</nav>
