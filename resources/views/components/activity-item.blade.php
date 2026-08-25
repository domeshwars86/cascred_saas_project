{{--
    One row in the Dashboard's Recent Activity timeline, rendering a real
    App\Domains\Audit\Models\AuditLog row (see
    Domains/Audit/Actions/RecordAuditLogAction and CLAUDE.md #35). The
    action->icon/label map only covers actions the app actually records
    today (grep for `action: '...'` under app/Domains) - an action string
    that doesn't match falls through to a generic entry rather than being
    silently mislabeled.
--}}
@props(['log'])

@php
    [$icon, $label] = match ($log->action) {
        'loan.approve' => ['bi-check-circle', __('Loan approved')],
        'loan.reject' => ['bi-x-circle', __('Loan rejected')],
        'loan.disburse' => ['bi-cash-coin', __('Loan disbursed')],
        'payment.create' => ['bi-wallet2', __('Payment recorded')],
        default => ['bi-clock-history', ucfirst(str_replace('.', ' ', $log->action))],
    };

    $link = $log->auditable_type === \App\Domains\Loan\Models\Loan::class
        ? route('loans.show', $log->auditable_id)
        : null;
@endphp

<div class="cc-activity-item">
    <div class="cc-activity-icon"><i class="bi {{ $icon }}"></i></div>
    <div class="flex-grow-1">
        <div class="cc-text-sm">
            <span class="fw-semibold">{{ $log->user?->name ?? __('System') }}</span>
            {{ ' ' }}{{ strtolower($label) }}
            @if ($link)
                &middot; <a href="{{ $link }}">{{ __('View') }}</a>
            @endif
        </div>
        <div class="cc-text-sm text-muted">{{ $log->created_at?->diffForHumans() }}</div>
    </div>
</div>
