@extends('layouts.dashboard')

@section('title', __('Dashboard'))
@section('page-title', __('Dashboard'))

@section('content')
    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{{ __('Total Users') }}</div>
                <div class="stat-icon">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
            <div class="stat-value">{{ number_format($totalUsers) }}</div>
            <div class="stat-change">
                {{ __('Admins, deliveries and clients combined.') }}
            </div>
        </div>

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
                <div class="stat-title">{{ __('Active Deliveries') }}</div>
                <div class="stat-icon">
                    <i class="bi bi-truck"></i>
                </div>
            </div>
            <div class="stat-value">{{ number_format($activeDeliveries) }}</div>
            <div class="stat-change">
                {{ __('Total restaurants: :count, clients: :clients', ['count' => $totalRestaurants, 'clients' => $totalClients]) }}
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-title">{{ __('Revenue') }}</div>
                <div class="stat-icon">
                    <i class="bi bi-currency-exchange"></i>
                </div>
            </div>
            <div class="stat-value">{{ number_format($totalRevenue, 2) }} <span class="fs-5 fw-semibold text-muted">﷼</span></div>
            <div class="stat-change positive">
                {{ __('Today') }}: {{ number_format($todayRevenue, 2) }}
            </div>
        </div>
    </div>

    <!-- Main Content Cards -->
    <div class="row">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ __('Recent Orders') }}</h5>
                </div>
                <div class="card-body">
                    @if ($recentOrders->count())
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('Client') }}</th>
                                        <th>{{ __('Restaurant') }}</th>
                                        <th>{{ __('Total') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th class="text-end">{{ __('Created At') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentOrders as $order)
                                        <tr>
                                            <td>#{{ $order->id }}</td>
                                            <td class="small">
                                                {{ $order->client_name  }}
                                                <div class="text-muted extra-small">
                                                    <i class="bi bi-telephone me-1"></i>{{ $order->client_phone }}
                                                </div>
                                            </td>
                                            <td class="small">{{ $order->restaurant?->name }}</td>
                                            <td class="small fw-semibold">
                                                <span class="text-nowrap">{{ number_format($order->order_amount, 2) }} ﷼</span>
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
                        <a href="{{ route('admin.orders.create') }}" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-1"></i>{{ __('Add Order') }}
                        </a>
                        <a href="{{ route('admin.deliveries.index') }}" class="btn btn-outline-primary">
                            <i class="bi bi-truck me-1"></i>{{ __('Manage Deliveries') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('dashboard.partials.recent-order-problem-reports', [
        'reports' => $recentOrderProblemReports,
        'orderRouteName' => 'admin.orders.show',
    ])
@endsection

@push('scripts')
    <script>
        // Sidebar toggle for mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });
    </script>
@endpush
