<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <h2 class="h4 mb-0">{{ __('Edit Customer') }}</h2>
            @can('document.view')
                <a href="{{ route('customers.documents.index', $customer) }}" class="btn btn-outline-dark btn-sm">
                    {{ __('Documents') }}
                </a>
            @endcan
        </div>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success py-2 small">{{ session('status') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('customers.update', $customer) }}">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <x-input-label for="name" :value="__('Full Name')" />
                        <x-text-input id="name" name="name" type="text" :value="old('name', $customer->name)" required autofocus />
                        <x-input-error :messages="$errors->get('name')" />
                    </div>

                    <div class="col-md-6 mb-3">
                        <x-input-label for="phone" :value="__('Phone')" />
                        <x-text-input id="phone" name="phone" type="text" :value="old('phone', $customer->phone)" required />
                        <x-input-error :messages="$errors->get('phone')" />
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <x-input-label for="branch_id" :value="__('Branch')" />
                        <select id="branch_id" name="branch_id" class="form-select" required>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected(old('branch_id', $customer->branch_id) == $branch->id)>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('branch_id')" />
                    </div>

                    <div class="col-md-6 mb-3">
                        <x-input-label for="status" :value="__('Status')" />
                        <select id="status" name="status" class="form-select">
                            @foreach (\App\Enums\CustomerStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $customer->status->value) === $status->value)>
                                    {{ ucfirst($status->value) }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" />
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Save Changes') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>

    @can('customer.portal.manage')
        <div class="card mt-3">
            <div class="card-header bg-white">{{ __('Portal Access') }}</div>
            <div class="card-body">
                @if ($customer->portalAccount)
                    <p class="mb-0">
                        {{ __('Portal access is enabled for :email.', ['email' => $customer->portalAccount->email]) }}
                        @if (! $customer->portalAccount->email_verified_at)
                            <span class="badge text-bg-secondary">{{ __('Password not set yet') }}</span>
                        @endif
                    </p>
                @else
                    <p class="text-muted small">
                        {{ __('This customer cannot currently log in to view their own loan. Enable portal access to send them a password setup link.') }}
                    </p>
                    <form method="POST" action="{{ route('customers.portal-access.store', $customer) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-6">
                            <x-input-label for="email" :value="__('Email')" />
                            <x-text-input id="email" name="email" type="email" :value="old('email')" required />
                            <x-input-error :messages="$errors->get('email')" />
                        </div>
                        <div class="col-md-6">
                            <x-primary-button>{{ __('Enable Portal Access') }}</x-primary-button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endcan
</x-app-layout>
