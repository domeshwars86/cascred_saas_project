{{--
    The primary staff navigation - replaces the old top navbar. Two
    renderings share the same nav markup via the @once'd
    'cc-sidebar-nav-items' section-like partial below: the persistent
    desktop sidebar (.cc-sidebar) and the mobile off-canvas drawer
    (#mobileSidebar, Bootstrap's own Offcanvas component - no extra JS
    dependency, bootstrap.bundle.min.js already ships it).
--}}
@php
    $ccNavItems = function () {
        ?>
        <a href="{{ route('dashboard') }}" class="cc-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i><span class="cc-sidebar-label">{{ __('Dashboard') }}</span>
        </a>

        <a href="{{ route('loans.index') }}" class="cc-nav-link {{ request()->routeIs('loans.*') ? 'active' : '' }}">
            <i class="bi bi-cash-coin"></i><span class="cc-sidebar-label">{{ __('Loans') }}</span>
        </a>
        <ul class="cc-nav-sublist">
            <li><a href="{{ route('loans.index', ['status' => 'pending']) }}" class="cc-nav-link {{ request()->routeIs('loans.index') && request('status') === 'pending' ? 'active' : '' }}">{{ __('Pending Approval') }}</a></li>
            <li><a href="{{ route('loans.index', ['status' => 'disbursed']) }}" class="cc-nav-link {{ request()->routeIs('loans.index') && request('status') === 'disbursed' ? 'active' : '' }}">{{ __('Active Loans') }}</a></li>
            <li><a href="{{ route('loans.index', ['status' => 'overdue']) }}" class="cc-nav-link {{ request()->routeIs('loans.index') && request('status') === 'overdue' ? 'active' : '' }}">{{ __('Overdue') }}</a></li>
            <li><a href="{{ route('loans.index', ['status' => 'closed']) }}" class="cc-nav-link {{ request()->routeIs('loans.index') && request('status') === 'closed' ? 'active' : '' }}">{{ __('Closed') }}</a></li>
        </ul>

        <a href="{{ route('customers.index') }}" class="cc-nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i><span class="cc-sidebar-label">{{ __('Customers') }}</span>
        </a>
        <a href="{{ route('branches.index') }}" class="cc-nav-link {{ request()->routeIs('branches.*') ? 'active' : '' }}">
            <i class="bi bi-diagram-3"></i><span class="cc-sidebar-label">{{ __('Branches') }}</span>
        </a>
        <a href="{{ route('employees.index') }}" class="cc-nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">
            <i class="bi bi-person-badge"></i><span class="cc-sidebar-label">{{ __('Employees') }}</span>
        </a>

        @can('report.view')
            <div class="cc-sidebar-section-label">{{ __('Insights') }}</div>
            <a href="{{ route('reports.loans') }}" class="cc-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line"></i><span class="cc-sidebar-label">{{ __('Reports') }}</span>
            </a>
        @endcan

        @can('settings.update')
            <div class="cc-sidebar-section-label">{{ __('Administration') }}</div>
            <a href="{{ route('settings.edit') }}" class="cc-nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                <i class="bi bi-gear"></i><span class="cc-sidebar-label">{{ __('Settings') }}</span>
            </a>
        @endcan
        <?php
    };
@endphp

<aside class="cc-sidebar d-none d-lg-flex">
    <a href="{{ route('dashboard') }}" class="cc-sidebar-brand">
        <x-application-logo style="width: 1.75rem; height: 1.75rem; flex-shrink: 0;" class="text-primary" />
        <span class="cc-sidebar-brand-text">{{ config('app.name', 'CasCred') }}</span>
    </a>

    <nav class="cc-sidebar-nav">
        {{ $ccNavItems() }}
    </nav>

    <div class="cc-sidebar-footer">
        <a href="{{ route('profile.edit') }}" class="cc-nav-link">
            <i class="bi bi-question-circle"></i><span class="cc-sidebar-label">{{ __('Help & Support') }}</span>
        </a>
    </div>
</aside>

{{-- Mobile drawer (< lg): same nav, Bootstrap Offcanvas --}}
<div class="offcanvas offcanvas-start cc-mobile-drawer" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
    <div class="offcanvas-header">
        <a href="{{ route('dashboard') }}" class="cc-sidebar-brand p-0" id="mobileSidebarLabel">
            <x-application-logo style="width: 1.75rem; height: 1.75rem;" class="text-primary" />
            <span>{{ config('app.name', 'CasCred') }}</span>
        </a>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
    </div>
    <div class="offcanvas-body p-0">
        <nav class="cc-sidebar-nav">
            {{ $ccNavItems() }}
        </nav>
    </div>
</div>
