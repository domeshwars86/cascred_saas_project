@props(['icon' => 'bi-inbox', 'title' => 'Nothing here yet', 'description' => null])

<div {{ $attributes->merge(['class' => 'cc-empty-state']) }}>
    <i class="bi {{ $icon }}"></i>
    <div class="fw-semibold">{{ $title }}</div>
    @if ($description)
        <div class="cc-text-sm mt-1">{{ $description }}</div>
    @endif
    @isset($actions)
        <div class="mt-3 d-flex justify-content-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
