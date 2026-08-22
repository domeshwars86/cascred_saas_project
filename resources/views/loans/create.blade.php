<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('New Loan') }}</h2>
    </x-slot>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('loans.store') }}">
                @csrf

                <div class="mb-3">
                    <x-input-label for="customer_id" :value="__('Customer')" />
                    <select id="customer_id" name="customer_id" class="form-select" required>
                        <option value="">{{ __('Select a customer') }}</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                {{ $customer->name }} ({{ $customer->customer_code }})
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('customer_id')" />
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

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <x-input-label for="principal_amount" :value="__('Principal Amount')" />
                        <x-text-input id="principal_amount" name="principal_amount" type="number" step="0.01"
                                      min="{{ $setting?->min_loan_amount ?? 1 }}"
                                      @if ($setting?->max_loan_amount) max="{{ $setting->max_loan_amount }}" @endif
                                      :value="old('principal_amount')" required />
                        <x-input-error :messages="$errors->get('principal_amount')" />
                        @if ($setting?->min_loan_amount || $setting?->max_loan_amount)
                            <div class="form-text">
                                {{ __('Allowed range: :min – :max', ['min' => $setting->min_loan_amount ?? '0', 'max' => $setting->max_loan_amount ?? __('no maximum')]) }}
                            </div>
                        @endif
                    </div>

                    <div class="col-md-4 mb-3">
                        <x-input-label for="interest_rate" :value="__('Interest Rate (% p.a.)')" />
                        <x-text-input id="interest_rate" name="interest_rate" type="number" step="0.01" min="0" max="100"
                                      :value="old('interest_rate', $setting?->default_interest_rate)" required />
                        <x-input-error :messages="$errors->get('interest_rate')" />
                    </div>

                    <div class="col-md-4 mb-3">
                        <x-input-label for="tenure_months" :value="__('Tenure (months)')" />
                        <x-text-input id="tenure_months" name="tenure_months" type="number" step="1" min="1" max="360"
                                      :value="old('tenure_months', $setting?->default_tenure_months)" required />
                        <x-input-error :messages="$errors->get('tenure_months')" />
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('loans.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Submit Application') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
