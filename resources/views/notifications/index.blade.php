<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <h2 class="h4 mb-0">{{ __('Notifications') }}</h2>
            @if ($notifications->contains(fn ($notification) => $notification->read_at === null))
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Mark all as read') }}</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="card">
        <div class="list-group list-group-flush">
            @forelse ($notifications as $notification)
                <div class="list-group-item d-flex justify-content-between align-items-center {{ $notification->read_at === null ? 'bg-light' : '' }}">
                    <div>
                        @if (isset($notification->data['loan_id']))
                            <a href="{{ route('loans.show', $notification->data['loan_id']) }}" class="text-decoration-none">
                                {{ $notification->data['message'] ?? __('Notification') }}
                            </a>
                        @else
                            {{ $notification->data['message'] ?? __('Notification') }}
                        @endif
                        <div class="text-muted small">{{ $notification->created_at->diffForHumans() }}</div>
                    </div>
                    @if ($notification->read_at === null)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Mark read') }}</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="list-group-item text-center text-muted py-4">{{ __('No notifications yet.') }}</div>
            @endforelse
        </div>
    </div>

    <div class="mt-3">
        {{ $notifications->links() }}
    </div>
</x-app-layout>
