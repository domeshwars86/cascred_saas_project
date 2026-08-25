<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Add Employee') }}</h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <p class="text-muted small">
                {{ __('This creates a login account for them and emails a password-reset link so they can set their own password.') }}
            </p>

            <form method="POST" action="{{ route('employees.store') }}">
                @csrf

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <x-input-label for="name" :value="__('Full Name')" />
                        <x-text-input id="name" name="name" type="text" :value="old('name')" required autofocus />
                        <x-input-error :messages="$errors->get('name')" />
                    </div>

                    <div class="col-md-6 mb-3">
                        <x-input-label for="email" :value="__('Email')" />
                        <x-text-input id="email" name="email" type="email" :value="old('email')" required />
                        <x-input-error :messages="$errors->get('email')" />
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <x-input-label for="designation" :value="__('Designation')" />
                        <x-text-input id="designation" name="designation" type="text" :value="old('designation')" required placeholder="e.g. Loan Officer" />
                        <x-input-error :messages="$errors->get('designation')" />
                    </div>

                    <div class="col-md-4 mb-3">
                        <x-input-label for="branch_id" :value="__('Branch')" />
                        <select id="branch_id" name="branch_id" class="form-select">
                            <option value="">{{ __('— (HQ / no branch)') }}</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('branch_id')" />
                    </div>

                    <div class="col-md-4 mb-3">
                        <x-input-label for="role_id" :value="__('Role')" />
                        <select id="role_id" name="role_id" class="form-select">
                            <option value="">{{ __('No system access') }}</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>
                                    {{ $role->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('role_id')" />
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Add Employee') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
