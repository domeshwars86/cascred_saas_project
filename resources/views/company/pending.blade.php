<x-guest-layout>
    <div class="text-center">
        <h1 class="h4 mb-3">{{ __('Almost there!') }}</h1>
        <p class="text-muted">
            {{ __('Your account has been created, but it is not yet linked to a company. Please contact your administrator to be added to your organization.') }}
        </p>

        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
