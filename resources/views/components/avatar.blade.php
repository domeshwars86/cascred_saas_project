@props(['name', 'size' => 2])

@php
    $initial = strtoupper(substr(trim((string) $name) ?: '?', 0, 1));
    $px = $size . 'rem';
@endphp

<span {{ $attributes->merge(['class' => 'cc-avatar']) }}
      style="width: {{ $px }}; height: {{ $px }}; font-size: {{ $size * 0.42 }}rem;">
    {{ $initial }}
</span>
