<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <h2 class="h4 mb-0">{{ __('Branches') }}</h2>
            @can('create', \App\Domains\Branch\Models\Branch::class)
                <a href="{{ route('branches.create') }}" class="btn btn-dark btn-sm">{{ __('New Branch') }}</a>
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
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Employees') }}</th>
                        <th>{{ __('Customers') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($branches as $branch)
                        <tr>
                            <td>{{ $branch->name }}</td>
                            <td>{{ $branch->employees_count }}</td>
                            <td>{{ $branch->customers_count }}</td>
                            <td><span class="badge text-bg-secondary">{{ $branch->status->value }}</span></td>
                            <td class="text-end">
                                @can('update', $branch)
                                    <a href="{{ route('branches.edit', $branch) }}" class="btn btn-outline-secondary btn-sm">
                                        {{ __('Edit') }}
                                    </a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">{{ __('No branches yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $branches->links() }}
    </div>
</x-app-layout>
