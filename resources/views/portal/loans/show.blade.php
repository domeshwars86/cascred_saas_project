<x-portal-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <h2 class="h4 mb-0">{{ __('Loan') }} {{ $loan->loan_number }}</h2>
            <a href="{{ route('portal.dashboard') }}" class="btn btn-outline-secondary btn-sm">{{ __('Back to My Loans') }}</a>
        </div>
    </x-slot>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('Principal') }}</div>
                    <div>{{ number_format((float) $loan->principal_amount, 2) }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('Interest Rate') }}</div>
                    <div>{{ number_format((float) $loan->interest_rate, 2) }}%</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('Tenure') }}</div>
                    <div>{{ $loan->tenure_months }} {{ __('months') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('Status') }}</div>
                    <div><span class="badge text-bg-secondary">{{ $loan->status->value }}</span></div>
                </div>
            </div>
        </div>
    </div>

    @if ($loan->installments->isNotEmpty())
        <div class="card mb-3">
            <div class="card-header bg-white">{{ __('EMI Schedule') }}</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('Due Date') }}</th>
                            <th class="text-end">{{ __('EMI') }}</th>
                            <th class="text-end">{{ __('Outstanding After') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($loan->installments as $installment)
                            <tr>
                                <td>{{ $installment->installment_number }}</td>
                                <td>{{ $installment->due_date->format('Y-m-d') }}</td>
                                <td class="text-end">{{ number_format((float) $installment->emi_amount, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $installment->outstanding_principal_after, 2) }}</td>
                                <td><span class="badge text-bg-light border">{{ $installment->status->value }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($loan->payments->isNotEmpty())
        <div class="card">
            <div class="card-header bg-white">{{ __('Payment History') }}</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Date') }}</th>
                            <th class="text-end">{{ __('Amount') }}</th>
                            <th>{{ __('Method') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($loan->payments as $payment)
                            <tr>
                                <td>{{ $payment->paid_at->format('Y-m-d') }}</td>
                                <td class="text-end">{{ number_format((float) $payment->amount, 2) }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $payment->method->value)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-portal-layout>
