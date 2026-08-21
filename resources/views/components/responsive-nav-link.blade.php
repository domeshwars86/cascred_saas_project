{{-- Bootstrap's navbar-collapse unifies desktop and mobile nav, so this currently renders
     identically to <x-nav-link>. Kept as a distinct component in case a visually distinct
     mobile-only style is needed later. --}}
@props(['active'])

@php
$classes = ($active ?? false) ? 'nav-link active' : 'nav-link';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
