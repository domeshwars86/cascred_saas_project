{{--
    Shared nav markup for the desktop sidebar and the mobile off-canvas
    drawer (layouts/sidebar.blade.php includes this partial twice).

    This used to live inline as a PHP closure wrapped in raw ?>...<?php
    tags so both call sites could reuse it without duplicating markup.
    That broke Blade's {{ }} compilation: Blade only rewrites {{ }} into
    `echo e(...)` OUTSIDE @php blocks, and this markup sat inside one -
    so every {{ route(...) }}/{{ __(...) }} was left as literal text and
    printed as-is (the "{{ data }}" bug). A plain @include, which gets
    full Blade compilation, is the correct way to share this markup.
--}}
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
