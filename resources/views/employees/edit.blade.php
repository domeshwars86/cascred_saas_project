<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Edit Employee') }}</h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <p class="text-muted small">
                {{ $employee->user->name }} ({{ $employee->user->email }}) &middot; {{ $employee->employee_code }}
            </p>

            <form method="POST" action="{{ route('employees.update', $employee) }}">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <x-input-label for="designation" :value="__('Designation')" />
                        <x-text-input id="designation" name="designation" type="text" :value="old('designation', $employee->designation)" required autofocus />
                        <x-input-error :messages="$errors->get('designation')" />
                    </div>

                    <div class="col-md-4 mb-3">
                        <x-input-label for="branch_id" :value="__('Branch')" />
                        <select id="branch_id" name="branch_id" class="form-select">
                            <option value="">{{ __('— (HQ / no branch)') }}</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id', $employee->branch_id) == $branch->id)>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('branch_id')" />
                    </div>

                    <div class="col-md-4 mb-3">
                        <x-input-label for="status" :value="__('Status')" />
                        <select id="status" name="status" class="form-select">
                            @foreach (\App\Enums\EmployeeStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $employee->status->value) === $status->value)>
                                    {{ ucfirst($status->value) }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" />
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Save Changes') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
