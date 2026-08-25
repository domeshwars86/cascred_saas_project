{{--
    The primary staff navigation - replaces the old top navbar. Two
    renderings @include the same layouts/partials/sidebar-nav.blade.php
    markup: the persistent desktop sidebar (.cc-sidebar) and the mobile
    off-canvas drawer (#mobileSidebar, Bootstrap's own Offcanvas
    component - no extra JS dependency, bootstrap.bundle.min.js already
    ships it).
--}}
<aside class="cc-sidebar d-none d-lg-flex">
    <a href="{{ route('dashboard') }}" class="cc-sidebar-brand">
        <x-application-logo style="width: 1.75rem; height: 1.75rem; flex-shrink: 0;" class="text-primary" />
        <span class="cc-sidebar-brand-text">{{ config('app.name', 'CasCred') }}</span>
    </a>

    <nav class="cc-sidebar-nav">
        @include('layouts.partials.sidebar-nav')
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
            @include('layouts.partials.sidebar-nav')
        </nav>
    </div>
</div>
