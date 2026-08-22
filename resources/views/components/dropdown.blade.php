@props(['align' => 'end'])

@php
$alignmentClass = match ($align) {
    'left', 'start' => 'dropdown-menu-start',
    'top' => '',
    default => 'dropdown-menu-end',
};
@endphp

<div class="dropdown">
    <div data-bs-toggle="dropdown" aria-expanded="false" role="button">
        {{ $trigger }}
    </div>

    <div class="dropdown-menu {{ $alignmentClass }} shadow-sm">
        {{ $content }}
    </div>
</div>
