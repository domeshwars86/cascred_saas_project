<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('New Customer') }}</h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('customers.store') }}">
                @csrf

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <x-input-label for="name" :value="__('Full Name')" />
                        <x-text-input id="name" name="name" type="text" :value="old('name')" required autofocus />
                        <x-input-error :messages="$errors->get('name')" />
                    </div>

                    <div class="col-md-6 mb-3">
                        <x-input-label for="phone" :value="__('Phone')" />
                        <x-text-input id="phone" name="phone" type="text" :value="old('phone')" required />
                        <x-input-error :messages="$errors->get('phone')" />
                    </div>
                </div>

                <div class="mb-3">
                    <x-input-label for="branch_id" :value="__('Branch')" />
                    <select id="branch_id" name="branch_id" class="form-select" required>
                        <option value="">{{ __('Select a branch') }}</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('branch_id')" />
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Create Customer') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
