<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <h2 class="h4 mb-0">{{ __('Employees') }}</h2>
            @can('create', \App\Domains\Employee\Models\Employee::class)
                <a href="{{ route('employees.create') }}" class="btn btn-dark btn-sm">{{ __('Add Employee') }}</a>
            @endcan
        </div>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success py-2 small">{{ session('status') }}</div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Code') }}</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Designation') }}</th>
                        <th>{{ __('Branch') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            <td>{{ $employee->employee_code }}</td>
                            <td>{{ $employee->user->name }}</td>
                            <td>{{ $employee->user->email }}</td>
                            <td>{{ $employee->designation }}</td>
                            <td>{{ $employee->branch->name ?? __('— (HQ)') }}</td>
                            <td><span class="badge text-bg-secondary">{{ $employee->status->value }}</span></td>
                            <td class="text-end">
                                @can('update', $employee)
                                    <a href="{{ route('employees.edit', $employee) }}" class="btn btn-outline-secondary btn-sm">
                                        {{ __('Edit') }}
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">{{ __('No employees yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $employees->links() }}
    </div>
</x-app-layout>
