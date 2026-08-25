<x-app-layout>
    <x-slot name="header">
        <h2 class="h4 mb-0">{{ __('Dashboard') }}</h2>
    </x-slot>

    <div class="row g-3">
        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 stat-card" style="--stat-accent: #6366f1;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-folder2-open"></i></div>
                    <div>
                        <div class="text-muted small">{{ __('Total Loans') }}</div>
                        <div class="h3 mb-0">{{ number_format($totalLoans) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 stat-card" style="--stat-accent: #f59e0b;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                    <div>
                        <div class="text-muted small">{{ __('Pending Approvals') }}</div>
                        <div class="h3 mb-0">{{ number_format($pendingApprovals) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 stat-card" style="--stat-accent: #ef4444;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div>
                    <div>
                        <div class="text-muted small">{{ __('Overdue Loans') }}</div>
                        <div class="h3 mb-0 {{ $overdueLoanCount > 0 ? 'text-danger' : '' }}">
                            {{ number_format($overdueLoanCount) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 stat-card" style="--stat-accent: #06b6d4;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-graph-up-arrow"></i></div>
                    <div>
                        <div class="text-muted small">{{ __('Outstanding Principal') }}</div>
                        <div class="h3 mb-0">{{ number_format((float) $outstandingPrincipal, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 stat-card" style="--stat-accent: #22c55e;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                    <div>
                        <div class="text-muted small">{{ __("Today's Collection") }}</div>
                        <div class="h3 mb-0">{{ number_format((float) $todaysCollection, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 stat-card" style="--stat-accent: #8b5cf6;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-calendar3"></i></div>
                    <div>
                        <div class="text-muted small">{{ __('Monthly Collection') }}</div>
                        <div class="h3 mb-0">{{ number_format((float) $monthlyCollection, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
