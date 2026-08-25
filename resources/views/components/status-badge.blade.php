@props(['status', 'label' => null])

@php
    // One consistent status language (CasCred design system) - never a
    // random color per status. Accepts either a raw string
    // ('active'/'pending'/...) or a backed enum instance (LoanStatus,
    // CustomerStatus, InstallmentStatus, PaymentStatus, ...), so every
    // domain's status enum can render through the same component
    // instead of each view inventing its own badge classes.
    $value = is_object($status) && method_exists($status, 'value') ? $status->value : (string) $status;

    $tone = match ($value) {
        'active', 'paid', 'completed', 'approved', 'disbursed', 'verified' => 'success',
        'pending', 'due_soon', 'processing', 'partially_paid' => 'warning',
        'overdue', 'failed', 'rejected' => 'danger',
        'draft', 'scheduled' => 'info',
        default => 'neutral',
    };

    $text = $label ?? ucfirst(str_replace('_', ' ', $value));
@endphp

<span {{ $attributes->merge(['class' => "cc-badge cc-badge-{$tone}"]) }}>{{ $text }}</span>
