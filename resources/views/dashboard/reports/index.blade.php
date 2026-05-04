@extends('layouts.dashboard')

@section('title', __('Reports'))

@section('content')
    <div
        class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Reports & Analytics') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Overview of orders, revenue, restaurants and drivers performance.') }}
            </p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="offcanvas"
                data-bs-target="#reportsFilters" aria-controls="reportsFilters">
                <i class="bi bi-funnel me-1"></i>{{ __('Filters') }}
            </button>
            <a href="{{ route('admin.reports.export', request()->query()) }}" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i>{{ __('Export') }}
            </a>
        </div>
    </div>

    {{-- Filters Offcanvas --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="reportsFilters" aria-labelledby="reportsFiltersLabel">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title" id="reportsFiltersLabel">{{ __('Filters') }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <form method="GET" action="{{ route('admin.reports.index') }}" id="filtersForm">
                {{-- Period --}}
                <div class="mb-3">
                    <label class="form-label">{{ __('Period') }}</label>
                    <select name="period" class="form-select">
                        <option value="all" {{ ($filters['period'] ?? 'all') === 'all' ? 'selected' : '' }}>
                            {{ __('All Time') }}
                        </option>
                        <option value="today" {{ ($filters['period'] ?? '') === 'today' ? 'selected' : '' }}>
                            {{ __('Today') }}
                        </option>
                        <option value="week" {{ ($filters['period'] ?? '') === 'week' ? 'selected' : '' }}>
                            {{ __('This Week') }}
                        </option>
                        <option value="month" {{ ($filters['period'] ?? '') === 'month' ? 'selected' : '' }}>
                            {{ __('This Month') }}
                        </option>
                        <option value="year" {{ ($filters['period'] ?? '') === 'year' ? 'selected' : '' }}>
                            {{ __('This Year') }}
                        </option>
                    </select>
                </div>

                {{-- Date Range --}}
                <div class="mb-3">
                    <label class="form-label">{{ __('Date From') }}</label>
                    <input type="date" name="date_from" class="form-control"
                        value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Date To') }}</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                </div>

                {{-- Restaurant --}}
                <div class="mb-3">
                    <label class="form-label">{{ __('Restaurant') }}</label>
                    <select name="restaurant_id" class="form-select" id="restaurantFilter">
                        <option value="">{{ __('All Restaurants') }}</option>
                        @foreach ($restaurants as $restaurant)
                            <option value="{{ $restaurant->id }}"
                                {{ ($filters['restaurant_id'] ?? '') == $restaurant->id ? 'selected' : '' }}>
                                {{ $restaurant->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Branch --}}
                <div class="mb-3">
                    <label class="form-label">{{ __('Branch') }}</label>
                    <select name="restaurant_branch_id" class="form-select" id="branchFilter">
                        <option value="">{{ __('All Branches') }}</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}"
                                {{ ($filters['restaurant_branch_id'] ?? '') == $branch->id ? 'selected' : '' }}
                                data-restaurant-id="{{ $branch->restaurant_id }}">
                                {{ $branch->name }} ({{ $branch->restaurant->name }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Delivery Driver --}}
                <div class="mb-3">
                    <label class="form-label">{{ __('Delivery Driver') }}</label>
                    <select name="delivery_id" class="form-select">
                        <option value="">{{ __('All Drivers') }}</option>
                        @foreach ($deliveries as $delivery)
                            <option value="{{ $delivery->id }}"
                                {{ ($filters['delivery_id'] ?? '') == $delivery->id ? 'selected' : '' }}>
                                {{ $delivery->user?->name ?? __('Unknown') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Delivery Type --}}
                <div class="mb-3">
                    <label class="form-label">{{ __('Delivery Type') }}</label>
                    <select name="delivery_type" class="form-select">
                        <option value="">{{ __('All Types') }}</option>
                        @foreach ($deliveryTypes as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}"
                                {{ ($filters['delivery_type'] ?? '') === $typeKey ? 'selected' : '' }}>
                                {{ $typeLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Status --}}
                <div class="mb-3">
                    <label class="form-label">{{ __('Status') }}</label>
                    <select name="status" class="form-select">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>
                            {{ __('Pending') }}
                        </option>
                        <option value="accepted" {{ ($filters['status'] ?? '') === 'accepted' ? 'selected' : '' }}>
                            {{ __('Accepted') }}
                        </option>
                        <option value="delivered" {{ ($filters['status'] ?? '') === 'delivered' ? 'selected' : '' }}>
                            {{ __('Delivered') }}
                        </option>
                        <option value="rejected" {{ ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' }}>
                            {{ __('Rejected') }}
                        </option>
                        <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>
                            {{ __('Cancelled') }}
                        </option>
                    </select>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-funnel me-1"></i>{{ __('Apply Filters') }}
                    </button>
                    <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary">
                        {{ __('Clear') }}
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{{ __('Total Orders') }}</div>
                <div class="stat-icon">
                    <i class="bi bi-basket2"></i>
                </div>
            </div>
            <div class="stat-value">{{ number_format($totalOrders) }}</div>
            <div class="stat-change positive">
                {{ __('Orders today') }}: {{ number_format($todayOrders) }}
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{{ __('Total Revenue') }}</div>
                <div class="stat-icon">
                    <i class="bi bi-currency-exchange"></i>
                </div>
            </div>
            <div class="stat-value">{{ number_format($totalRevenue, 2) }} ⃁</div>
            <div class="stat-change">
                {{ __('Revenue today') }}: {{ number_format($todayRevenue, 2) }}
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{{ __('By Status') }}</div>
                <div class="stat-icon">
                    <i class="bi bi-activity"></i>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @php
                    $statuses = ['pending', 'accepted', 'delivered', 'rejected', 'cancelled'];
                @endphp
                @foreach ($statuses as $status)
                    @php
                        $count = $statusCounts[$status] ?? 0;
                    @endphp
                    <span class="badge rounded-pill bg-secondary-subtle text-secondary">
                        {{ ucfirst($status) }}: {{ $count }}
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="row g-3 mb-3">
        {{-- Daily Revenue Chart --}}
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0 pb-0">
                    <h5 class="card-title mb-1">{{ __('Daily Revenue (Last 30 Days)') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Revenue and orders trend over time.') }}</p>
                </div>
                <div class="card-body">
                    <canvas id="dailyRevenueChart" height="100"></canvas>
                </div>
            </div>
        </div>

        {{-- Status Distribution Chart --}}
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0 pb-0">
                    <h5 class="card-title mb-1">{{ __('Status Distribution') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Orders by status.') }}</p>
                </div>
                <div class="card-body">
                    <canvas id="statusChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- Payment Method Chart --}}
    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0 pb-0">
                    <h5 class="card-title mb-1">{{ __('Payment Method Distribution') }}</h5>
                    <p class="text-muted small mb-0">{{ __('Orders by payment method.') }}</p>
                </div>
                <div class="card-body">
                    <canvas id="paymentMethodChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Restaurants Summary --}}
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">{{ __('Restaurants Summary') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Orders and revenue grouped by restaurant.') }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($restaurantsSummary->count())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('Restaurant') }}</th>
                                        <th>{{ __('Orders') }}</th>
                                        <th class="text-end">{{ __('Revenue') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($restaurantsSummary as $index => $row)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $row->restaurant?->name ?? __('Unknown') }}</td>
                                            <td class="small">{{ $row->orders_count }}</td>
                                            <td class="text-end fw-semibold small">
                                                {{ number_format($row->revenue, 2) }} ⃁
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-shop-window fs-3 mb-2 d-block"></i>
                            <div>{{ __('No restaurant data yet.') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Branches Summary --}}
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">{{ __('Branches Summary') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Orders and revenue grouped by restaurant branches.') }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($branchesSummary->count())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('Restaurant') }}</th>
                                        <th>{{ __('Branch') }}</th>
                                        <th>{{ __('Orders') }}</th>
                                        <th class="text-end">{{ __('Revenue') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($branchesSummary as $index => $row)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $row->restaurant?->name ?? __('Unknown') }}</td>
                                            <td>{{ $row->restaurantBranch?->name ?? __('Unknown') }}</td>
                                            <td class="small">{{ $row->orders_count }}</td>
                                            <td class="text-end fw-semibold small">
                                                {{ number_format($row->revenue, 2) }} ⃁
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-signpost-2 fs-3 mb-2 d-block"></i>
                            <div>{{ __('No branch data yet.') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Top Restaurants --}}
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">{{ __('Top Restaurants (by revenue)') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Restaurants with the highest order revenue.') }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($topRestaurants->count())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('Restaurant') }}</th>
                                        <th>{{ __('Orders') }}</th>
                                        <th class="text-end">{{ __('Revenue') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($topRestaurants as $index => $restaurant)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $restaurant->name }}</td>
                                            <td class="small">{{ $restaurant->orders_count }}</td>
                                            <td class="text-end fw-semibold small">
                                                {{ number_format($restaurant->revenue, 2) }} ⃁
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-shop-window fs-3 mb-2 d-block"></i>
                            <div>{{ __('No restaurant data yet.') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Top Drivers --}}
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">{{ __('Top Drivers (by orders)') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Drivers with the highest number of assigned orders.') }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($topDrivers->count())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('Driver') }}</th>
                                        <th>{{ __('Orders') }}</th>
                                        <th class="text-end">{{ __('Revenue') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($topDrivers as $index => $driver)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $driver->user?->name }}</td>
                                            <td class="small">{{ $driver->orders_count }}</td>
                                            <td class="text-end fw-semibold small">
                                                {{ number_format($driver->revenue, 2) }} ⃁
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-person-circle fs-3 mb-2 d-block"></i>
                            <div>{{ __('No driver data yet.') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Drivers by Type --}}
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">{{ __('Drivers by Type') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Number of drivers grouped by type (Sponsor, Freelancer, 3PL).') }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    @if (collect($deliveryTypeSummary)->count())
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($deliveryTypeSummary as $row)
                                <div class="border rounded-3 px-3 py-2 small d-flex flex-column">
                                    <span class="text-muted text-uppercase extra-small mb-1">
                                        {{ strtoupper($row['type'] ?? __('Unknown')) }}
                                    </span>
                                    <span class="fw-semibold">
                                        {{ $row['drivers_count'] }} {{ __('drivers') }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-people fs-3 mb-2 d-block"></i>
                            <div>{{ __('No driver type data yet.') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection


@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        // Daily Revenue Chart
        const dailyRevenueData = @json($dailyRevenue);
        const dailyRevenueCtx = document.getElementById('dailyRevenueChart');
        if (dailyRevenueCtx) {
            new Chart(dailyRevenueCtx, {
                type: 'line',
                data: {
                    labels: dailyRevenueData.map(item => item.date),
                    datasets: [{
                        label: '{{ __('Revenue') }}',
                        data: dailyRevenueData.map(item => item.revenue),
                        borderColor: 'rgb(75, 192, 192)',
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        tension: 0.1,
                        yAxisID: 'y',
                    }, {
                        label: '{{ __('Orders') }}',
                        data: dailyRevenueData.map(item => item.orders),
                        borderColor: 'rgb(255, 99, 132)',
                        backgroundColor: 'rgba(255, 99, 132, 0.2)',
                        tension: 0.1,
                        yAxisID: 'y1',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: '{{ __('Revenue') }}'
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: '{{ __('Orders') }}'
                            },
                            grid: {
                                drawOnChartArea: false,
                            },
                        }
                    }
                }
            });
        }

        // Status Distribution Chart
        const statusData = @json($statusDistribution);
        const statusCtx = document.getElementById('statusChart');
        if (statusCtx) {
            const statusLabels = statusData.map(item => item.status.charAt(0).toUpperCase() + item.status.slice(1));
            const statusCounts = statusData.map(item => item.count);
            const statusColors = {
                'pending': 'rgb(255, 193, 7)',
                'accepted': 'rgb(13, 110, 253)',
                'delivered': 'rgb(25, 135, 84)',
                'rejected': 'rgb(220, 53, 69)',
                'cancelled': 'rgb(108, 117, 125)'
            };

            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusCounts,
                        backgroundColor: statusData.map(item => statusColors[item.status] || 'rgb(108, 117, 125)'),
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                }
            });
        }

        // Payment Method Distribution Chart
        const paymentData = @json($paymentMethodDistribution);
        const paymentCtx = document.getElementById('paymentMethodChart');
        if (paymentCtx) {
            const paymentLabels = paymentData.map(item => item.method.charAt(0).toUpperCase() + item.method.slice(1));
            const paymentCounts = paymentData.map(item => item.count);

            new Chart(paymentCtx, {
                type: 'bar',
                data: {
                    labels: paymentLabels,
                    datasets: [{
                        label: '{{ __('Orders Count') }}',
                        data: paymentCounts,
                        backgroundColor: ['rgb(75, 192, 192)', 'rgb(255, 99, 132)'],
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        // Filter restaurant branches based on selected restaurant
        document.getElementById('restaurantFilter')?.addEventListener('change', function() {
            const restaurantId = this.value;
            const branchSelect = document.getElementById('branchFilter');
            if (branchSelect) {
                Array.from(branchSelect.options).forEach(option => {
                    if (option.value === '') {
                        option.style.display = 'block';
                    } else {
                        const optionRestaurantId = option.getAttribute('data-restaurant-id');
                        if (restaurantId === '' || optionRestaurantId === restaurantId) {
                            option.style.display = 'block';
                        } else {
                            option.style.display = 'none';
                        }
                    }
                });
                if (restaurantId !== '') {
                    branchSelect.value = '';
                }
            }
        });
    </script>
@endpush
