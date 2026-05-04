@extends('layouts.dashboard')

@section('title', __('Restaurant Dashboard'))
@section('page-title', __('Restaurant Dashboard'))

@section('content')
    <!-- Restaurant Info Header -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-1">{{ $restaurant->name }}</h4>
                    <p class="text-muted mb-0 small">
                        {{ __('Total Branches') }}: {{ $totalBranches }} |
                        {{ __('Active Branches') }}: {{ $activeBranches }} |
                        {{ __('Branch Employees') }}: {{ $totalBranchEmployees }}
                    </p>
                </div>
                <div class="text-end">
                    <span class="badge bg-{{ $restaurant->is_active ? 'success' : 'secondary' }} rounded-pill">
                        {{ $restaurant->is_active ? __('Active') : __('Inactive') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{{ __('Total Orders') }}</div>
                <div class="stat-icon">
                    <i class="bi bi-box-seam-fill"></i>
                </div>
            </div>
            <div class="stat-value">{{ number_format($totalOrders) }}</div>
            <div class="stat-change positive">
                {{ __('Today') }}: {{ number_format($todayOrders) }}
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{{ __('Revenue') }}</div>
                <div class="stat-icon">
                    <i class="bi bi-currency-dollar"></i>
                </div>
            </div>
            <div class="stat-value">{{ number_format($totalRevenue, 2) }} ⃁</div>
            <div class="stat-change positive">
                {{ __('Today') }}: {{ number_format($todayRevenue, 2) }}
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{{ __('Branches') }}</div>
                <div class="stat-icon">
                    <i class="bi bi-shop"></i>
                </div>
            </div>
            <div class="stat-value">{{ number_format($totalBranches) }}</div>
            <div class="stat-change">
                {{ __('Active') }}: {{ number_format($activeBranches) }}
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{{ __('Branch Employees') }}</div>
                <div class="stat-icon">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
            <div class="stat-value">{{ number_format($totalBranchEmployees) }}</div>
            <div class="stat-change">
                {{ __('Total employees in all branches') }}
            </div>
        </div>
    </div>

    <!-- Main Content Cards -->
    <div class="row">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">{{ __('Recent Orders') }}</h5>
                    <a href="{{ route('restaurant.orders.index') }}" class="btn btn-sm btn-outline-primary">
                        {{ __('View All') }}
                    </a>
                </div>
                <div class="card-body">
                    @if ($recentOrders->count())
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('Client') }}</th>
                                        <th>{{ __('Branch') }}</th>
                                        <th>{{ __('Total') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th class="text-end">{{ __('Created At') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentOrders as $order)
                                        <tr>
                                            <td>#{{ $order->id }}</td>
                                            <td class="small">{{ $order->client?->name }}</td>
                                            <td class="small">{{ $order->restaurantBranch?->name }}</td>
                                            <td class="small fw-semibold">
                                                {{ number_format($order->order_amount, 2) }} ⃁
                                            </td>
                                            <td class="small">
                                                @php
                                                    $status = $order->status;
                                                    $badgeClass = match ($status) {
                                                        'pending' => 'bg-warning-subtle text-warning',
                                                        'accepted' => 'bg-primary-subtle text-primary',
                                                        'delivered' => 'bg-success-subtle text-success',
                                                        'rejected', 'cancelled' => 'bg-danger-subtle text-danger',
                                                        default => 'bg-secondary-subtle text-secondary',
                                                    };
                                                @endphp
                                                <span class="badge rounded-pill {{ $badgeClass }}">
                                                    {{ ucfirst($status) }}
                                                </span>
                                            </td>
                                            <td class="text-end text-muted extra-small">
                                                {{ $order->created_at?->format('Y-m-d H:i') }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted mb-0">{{ __('No recent orders to display.') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('Quick Actions') }}</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('restaurant.orders.create') }}" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i>{{ __('Add Order') }}
                        </a>
                        <a href="{{ route('restaurant.branches.index') }}" class="btn btn-outline-primary">
                            <i class="bi bi-shop me-1"></i>{{ __('Manage Branches') }}
                        </a>
                        <a href="{{ route('restaurant.employees.index') }}" class="btn btn-outline-primary">
                            <i class="bi bi-people me-1"></i>{{ __('Manage Employees') }}
                        </a>
                        <a href="{{ route('restaurant.orders.index') }}" class="btn btn-outline-primary">
                            <i class="bi bi-list-ul me-1"></i>{{ __('View Orders') }}
                        </a>
                        <a href="{{ route('restaurant.reports.index') }}" class="btn btn-outline-primary">
                            <i class="bi bi-bar-chart-line me-1"></i>{{ __('View Statistics') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('dashboard.partials.recent-order-problem-reports', [
        'reports' => $recentOrderProblemReports,
        'orderRouteName' => 'restaurant.orders.show',
    ])
@endsection

@push('scripts')
    <script>
        // Sidebar toggle for mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.querySelector('.sidebar')?.classList.toggle('active');
        });
    </script>
@endpush
