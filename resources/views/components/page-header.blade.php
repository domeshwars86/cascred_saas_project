@props(['title', 'description' => null])

<div class="d-flex align-items-start justify-content-between flex-wrap gap-2">
    <div>
        <h1 class="cc-title-page mb-0">{{ $title }}</h1>
        @if ($description)
            <p class="cc-text-sm text-muted mb-0 mt-1">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="d-flex align-items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
