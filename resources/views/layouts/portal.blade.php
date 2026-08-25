<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'CasCred') }} — {{ __('My Account') }}</title>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-light">
        {{--
            Deliberately not layouts.navigation / x-app-layout - that partial
            calls Auth::user() with no guard, which resolves against the
            default 'web' guard and would be null for a customer-guard
            session (see EnsurePortalCompanyContext's docblock for the same
            "customer sessions and staff sessions are never the same
            authentication context" reasoning applied to the UI layer).
        --}}
        <nav class="navbar navbar-expand-sm navbar-light bg-white border-bottom">
            <div class="container">
                <a class="navbar-brand" href="{{ route('portal.dashboard') }}">
                    {{ config('app.name', 'CasCred') }}
                </a>

                @auth('customer')
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('portal.documents.index') }}">{{ __('My Documents') }}</a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="portalUserMenu" role="button"
                               data-bs-toggle="dropdown" aria-expanded="false">
                                {{ Auth::guard('customer')->user()->email }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="portalUserMenu">
                                <li>
                                    <form method="POST" action="{{ route('portal.logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item">{{ __('Log Out') }}</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    </ul>
                @endauth
            </div>
        </nav>

        @isset($header)
            <header class="bg-white border-bottom">
                <div class="container py-3">
                    {{ $header }}
                </div>
            </header>
        @endisset

        <main class="py-4">
            <div class="container">
                {{ $slot }}
            </div>
        </main>
    </body>
</html>
