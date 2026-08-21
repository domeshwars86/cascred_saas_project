<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <h2 class="h4 mb-0">{{ __('Loans') }}</h2>
            <a href="{{ route('loans.create') }}" class="btn btn-dark btn-sm">{{ __('New Loan') }}</a>
        </div>
    </x-slot>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Loan #') }}</th>
                        <th>{{ __('Customer') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th class="text-end">{{ __('Principal') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loans as $loan)
                        <tr>
                            <td>{{ $loan->loan_number }}</td>
                            <td>{{ $loan->customer->name }}</td>
                            <td>{{ $loan->branch->name }}</td>
                            <td class="text-end">{{ number_format((float) $loan->principal_amount, 2) }}</td>
                            <td>
                                <span class="badge text-bg-secondary">{{ $loan->status->value }}</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('loans.show', $loan) }}" class="btn btn-outline-secondary btn-sm">
                                    {{ __('View') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">{{ __('No loans yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $loans->links() }}
    </div>
</x-app-layout>
