<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <h2 class="h4 mb-0">{{ __('Loan') }} {{ $loan->loan_number }}</h2>
            <span class="badge text-bg-secondary fs-6">{{ $loan->status->value }}</span>
        </div>
    </x-slot>

    @if ($errors->any())
        <div class="alert alert-danger py-2 small">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if (session('status'))
        <div class="alert alert-success py-2 small">{{ __(str_replace('-', ' ', session('status'))) }}</div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('Customer') }}</div>
                    <div>{{ $loan->customer->name }}</div>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small">{{ __('Branch') }}</div>
                    <div>{{ $loan->branch->name }}</div>
                </div>
                <div class="col-md-2">
                    <div class="text-muted small">{{ __('Principal') }}</div>
                    <div>{{ number_format((float) $loan->principal_amount, 2) }}</div>
                </div>
                <div class="col-md-2">
                    <div class="text-muted small">{{ __('Interest Rate') }}</div>
                    <div>{{ number_format((float) $loan->interest_rate, 2) }}%</div>
                </div>
                <div class="col-md-2">
                    <div class="text-muted small">{{ __('Tenure') }}</div>
                    <div>{{ $loan->tenure_months }} {{ __('months') }}</div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                @can('approve', $loan)
                    <form method="POST" action="{{ route('loans.approve', $loan) }}">
                        @csrf
                        <button type="submit" class="btn btn-dark btn-sm">{{ __('Approve') }}</button>
                    </form>
                @endcan

                @can('reject', $loan)
                    <form method="POST" action="{{ route('loans.reject', $loan) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">{{ __('Reject') }}</button>
                    </form>
                @endcan

                @can('disburse', $loan)
                    <form method="POST" action="{{ route('loans.disburse', $loan) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Disburse') }}</button>
                    </form>
                @endcan
            </div>
        </div>
    </div>

    @if ($loan->installments->isNotEmpty())
        <div class="card">
            <div class="card-header bg-white">{{ __('EMI Schedule') }}</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('Due Date') }}</th>
                            <th class="text-end">{{ __('EMI') }}</th>
                            <th class="text-end">{{ __('Principal') }}</th>
                            <th class="text-end">{{ __('Interest') }}</th>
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
                                <td class="text-end">{{ number_format((float) $installment->principal_component, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $installment->interest_component, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $installment->outstanding_principal_after, 2) }}</td>
                                <td><span class="badge text-bg-light border">{{ $installment->status->value }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-app-layout>
