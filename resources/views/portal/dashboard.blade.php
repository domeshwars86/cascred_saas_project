<x-portal-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('My Loans') }}</h2>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success py-2 small">{{ session('status') }}</div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Loan #') }}</th>
                        <th class="text-end">{{ __('Principal') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loans as $loan)
                        <tr>
                            <td>{{ $loan->loan_number }}</td>
                            <td class="text-end">{{ number_format((float) $loan->principal_amount, 2) }}</td>
                            <td><span class="badge text-bg-secondary">{{ $loan->status->value }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('portal.loans.show', $loan) }}" class="btn btn-outline-secondary btn-sm">
                                    {{ __('View') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">{{ __('You have no loans yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-portal-layout>
