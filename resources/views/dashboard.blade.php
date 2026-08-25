<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="__('Dashboard')" :description="__('A live snapshot of your portfolio.')" />
    </x-slot>

    {{-- Real data only: everything below is a direct query result from
         DashboardController - no client-side placeholder/mock values. --}}
    <script id="cc-dashboard-data" type="application/json">@json([
        'loanStatusBreakdown' => $loanStatusBreakdown,
        'collectionsTrend' => $collectionsTrend,
    ])</script>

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

        <a href="{{ route('loans.index', ['status' => 'pending']) }}" class="col-sm-6 col-lg-4 text-decoration-none">
            <div class="card h-100 stat-card" style="--stat-accent: #f59e0b;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
                    <div>
                        <div class="text-muted small">{{ __('Pending Approvals') }}</div>
                        <div class="h3 mb-0 text-body">{{ number_format($pendingApprovals) }}</div>
                    </div>
                </div>
            </div>
        </a>

        <a href="{{ route('loans.index', ['status' => 'overdue']) }}" class="col-sm-6 col-lg-4 text-decoration-none">
            <div class="card h-100 stat-card" style="--stat-accent: #ef4444;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-exclamation-triangle"></i></div>
                    <div>
                        <div class="text-muted small">{{ __('Overdue Loans') }}</div>
                        <div class="h3 mb-0 {{ $overdueLoanCount > 0 ? 'text-danger' : 'text-body' }}">
                            {{ number_format($overdueLoanCount) }}
                        </div>
                    </div>
                </div>
            </div>
        </a>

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
                    <div class="flex-grow-1">
                        <div class="text-muted small">{{ __("Today's Collection") }}</div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="h3 mb-0">{{ number_format((float) $todaysCollection, 2) }}</div>
                            <x-trend-badge :value="$todaysCollectionChange" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-lg-4">
            <div class="card h-100 stat-card" style="--stat-accent: #8b5cf6;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon"><i class="bi bi-calendar3"></i></div>
                    <div class="flex-grow-1">
                        <div class="text-muted small">{{ __('Monthly Collection') }}</div>
                        <div class="d-flex align-items-center gap-2">
                            <div class="h3 mb-0">{{ number_format((float) $monthlyCollection, 2) }}</div>
                            <x-trend-badge :value="$monthlyCollectionChange" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">{{ __('Loan Mix') }}</div>
                <div class="card-body">
                    <div class="cc-chart-wrap">
                        <canvas id="ccLoanStatusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header">{{ __('Collections - Last 6 Months') }}</div>
                <div class="card-body">
                    <div class="cc-chart-wrap">
                        <canvas id="ccCollectionsTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-12">
            <div class="card">
                <div class="card-header">{{ __('Recent Activity') }}</div>
                <div class="card-body">
                    @forelse ($recentActivity as $log)
                        <x-activity-item :log="$log" />
                    @empty
                        <x-empty-state icon="bi-clock-history" :title="__('No activity yet')"
                            :description="__('Approvals, disbursements and payments will show up here as they happen.')" />
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @vite('resources/js/dashboard.js')
</x-app-layout>
