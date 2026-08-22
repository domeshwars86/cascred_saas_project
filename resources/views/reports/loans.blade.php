<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <h2 class="h4 mb-0">{{ __('Loan Report') }}</h2>
            @can('report.export')
                <a href="{{ route('reports.loans.export', request()->query()) }}" class="btn btn-dark btn-sm">
                    {{ __('Export CSV') }}
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('reports.loans') }}" class="row g-3 align-items-end">
                <div class="col-sm-3">
                    <label for="status" class="form-label">{{ __('Status') }}</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                                {{ ucfirst($status->value) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-3">
                    <label for="branch_id" class="form-label">{{ __('Branch') }}</label>
                    <select name="branch_id" id="branch_id" class="form-select">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-3">
                    <label for="date_from" class="form-label">{{ __('From') }}</label>
                    <input type="date" name="date_from" id="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-sm-3">
                    <label for="date_to" class="form-label">{{ __('To') }}</label>
                    <input type="date" name="date_to" id="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-outline-dark btn-sm">{{ __('Filter') }}</button>
                    <a href="{{ route('reports.loans') }}" class="btn btn-outline-secondary btn-sm">{{ __('Reset') }}</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Loan Number') }}</th>
                        <th>{{ __('Customer') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th>{{ __('Principal') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Applied On') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($loans as $loan)
                        <tr>
                            <td>{{ $loan->loan_number }}</td>
                            <td>{{ $loan->customer->name }}</td>
                            <td>{{ $loan->branch->name }}</td>
                            <td>{{ number_format((float) $loan->principal_amount, 2) }}</td>
                            <td><span class="badge text-bg-secondary">{{ $loan->status->value }}</span></td>
                            <td>{{ $loan->created_at->format('Y-m-d') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">{{ __('No loans match these filters.') }}</td>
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
