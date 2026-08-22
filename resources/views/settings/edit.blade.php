<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Loan Settings') }}</h2>
    </x-slot>

    @if (session('status'))
        <div class="alert alert-success py-2 small">{{ session('status') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <p class="text-muted small">
                {{ __('These defaults pre-fill new loan applications and bound the principal amount an application can request. Leave a field blank to impose no default/bound.') }}
            </p>

            <form method="POST" action="{{ route('settings.update') }}">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <x-input-label for="default_interest_rate" :value="__('Default Interest Rate (% p.a.)')" />
                        <x-text-input id="default_interest_rate" name="default_interest_rate" type="number" step="0.01" min="0" max="100"
                                      :value="old('default_interest_rate', $setting?->default_interest_rate)" />
                        <x-input-error :messages="$errors->get('default_interest_rate')" />
                    </div>

                    <div class="col-md-6 mb-3">
                        <x-input-label for="default_tenure_months" :value="__('Default Tenure (months)')" />
                        <x-text-input id="default_tenure_months" name="default_tenure_months" type="number" step="1" min="1" max="360"
                                      :value="old('default_tenure_months', $setting?->default_tenure_months)" />
                        <x-input-error :messages="$errors->get('default_tenure_months')" />
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <x-input-label for="min_loan_amount" :value="__('Minimum Loan Amount')" />
                        <x-text-input id="min_loan_amount" name="min_loan_amount" type="number" step="0.01" min="0"
                                      :value="old('min_loan_amount', $setting?->min_loan_amount)" />
                        <x-input-error :messages="$errors->get('min_loan_amount')" />
                    </div>

                    <div class="col-md-6 mb-3">
                        <x-input-label for="max_loan_amount" :value="__('Maximum Loan Amount')" />
                        <x-text-input id="max_loan_amount" name="max_loan_amount" type="number" step="0.01" min="0"
                                      :value="old('max_loan_amount', $setting?->max_loan_amount)" />
                        <x-input-error :messages="$errors->get('max_loan_amount')" />
                    </div>
                </div>

                <hr>
                <p class="text-muted small">
                    {{ __('These control when a missed EMI is marked overdue and how much penalty is charged, one time, when it happens.') }}
                </p>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <x-input-label for="grace_period_days" :value="__('Grace Period (days after due date)')" />
                        <x-text-input id="grace_period_days" name="grace_period_days" type="number" step="1" min="0" max="30"
                                      :value="old('grace_period_days', $setting?->grace_period_days ?? 3)" required />
                        <x-input-error :messages="$errors->get('grace_period_days')" />
                    </div>

                    <div class="col-md-6 mb-3">
                        <x-input-label for="penalty_rate_percentage" :value="__('Penalty Rate (% of overdue EMI)')" />
                        <x-text-input id="penalty_rate_percentage" name="penalty_rate_percentage" type="number" step="0.01" min="0" max="100"
                                      :value="old('penalty_rate_percentage', $setting?->penalty_rate_percentage)" />
                        <div class="form-text">{{ __('Leave blank to charge no penalty at all.') }}</div>
                        <x-input-error :messages="$errors->get('penalty_rate_percentage')" />
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <x-primary-button>{{ __('Save Settings') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
