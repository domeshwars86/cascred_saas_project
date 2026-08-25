<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('New Branch') }}</h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('branches.store') }}">
                @csrf

                <div class="mb-3">
                    <x-input-label for="name" :value="__('Branch Name')" />
                    <x-text-input id="name" name="name" type="text" :value="old('name')" required autofocus />
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('branches.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Create Branch') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
