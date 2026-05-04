@extends('layouts.dashboard')

@section('title', __('Orders'))

@section('content')
    @php
        $routePrefix = request()->routeIs('restaurant.*') ? 'restaurant' : (request()->routeIs('branch.*') ? 'branch' : 'admin');
    @endphp
    <div
        class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Orders') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Manage all orders, track their status and assigned drivers.') }}
            </p>
        </div>
        <div class="d-flex flex-column flex-md-row gap-2 w-100 w-md-auto align-items-stretch align-items-md-center">
            <form class="flex-grow-1" role="search">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input type="search" class="form-control border-start-0"
                        placeholder="{{ __('Search by client, phone or restaurant ') }}"
                        aria-label="{{ __('Search') }}">
                </div>
            </form>
            @if ($routePrefix === 'admin')
                <button class="btn btn-outline-primary" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#ordersFilters" aria-controls="ordersFilters">
                    <i class="bi bi-funnel me-1"></i>{{ __('Filters') }}
                </button>
            @endif
            <a href="{{ route($routePrefix . '.orders.export', request()->query()) }}" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i>{{ __('Export') }}
            </a>
            <a href="{{ route($routePrefix . '.orders.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>{{ __('Add Order') }}
            </a>
        </div>
    </div>

    @if ($orders->count())
        <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-0 pb-0">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                    @php
                        $currentStatus = $status ?? null;
                    @endphp
                    <a href="{{ route($routePrefix . '.orders.index') }}"
                        class="badge rounded-pill text-decoration-none {{ empty($currentStatus) ? 'bg-dark text-white' : 'bg-secondary-subtle text-secondary' }}">
                        <i class="bi bi-list-ul me-1"></i>{{ __('All') }}:
                        {{ $statusCounts['all'] ?? $orders->total() }}
                    </a>
                    <a href="{{ route($routePrefix . '.orders.index', ['status' => 'pending']) }}"
                        class="badge rounded-pill text-decoration-none {{ $currentStatus === 'pending' ? 'bg-warning text-dark' : 'bg-warning-subtle text-warning' }}">
                        <i class="bi bi-hourglass-split me-1"></i>{{ __('Pending') }}:
                        {{ $statusCounts['pending'] ?? 0 }}
                    </a>
                    <a href="{{ route($routePrefix . '.orders.index', ['status' => 'accepted']) }}"
                        class="badge rounded-pill text-decoration-none {{ $currentStatus === 'accepted' ? 'bg-primary text-white' : 'bg-primary-subtle text-primary' }}">
                        <i class="bi bi-check2-circle me-1"></i>{{ __('Accepted') }}:
                        {{ $statusCounts['accepted'] ?? 0 }}
                    </a>
                    <a href="{{ route($routePrefix . '.orders.index', ['status' => 'delivered']) }}"
                        class="badge rounded-pill text-decoration-none {{ $currentStatus === 'delivered' ? 'bg-success text-white' : 'bg-success-subtle text-success' }}">
                        <i class="bi bi-bag-check me-1"></i>{{ __('Delivered') }}:
                        {{ $statusCounts['delivered'] ?? 0 }}
                    </a>
                    <a href="{{ route($routePrefix . '.orders.index', ['status' => 'rejected']) }}"
                        class="badge rounded-pill text-decoration-none {{ $currentStatus === 'rejected' ? 'bg-danger text-white' : 'bg-danger-subtle text-danger' }}">
                        <i class="bi bi-x-circle me-1"></i>{{ __('Rejected') }}:
                        {{ $statusCounts['rejected'] ?? 0 }}
                    </a>
                    <a href="{{ route($routePrefix . '.orders.index', ['status' => 'cancelled']) }}"
                        class="badge rounded-pill text-decoration-none {{ $currentStatus === 'cancelled' ? 'bg-danger text-white' : 'bg-danger-subtle text-danger' }}">
                        <i class="bi bi-slash-circle me-1"></i>{{ __('Cancelled') }}:
                        {{ $statusCounts['cancelled'] ?? 0 }}
                    </a>
                    @if (request()->hasAny(['status','restaurant_id','restaurant_branch_id','delivery_id','date_from','date_to','time_from','time_to']))
                        <a href="{{ route($routePrefix . '.orders.index') }}" class="btn btn-sm btn-outline-secondary ms-2">
                            <i class="bi bi-x-circle me-1"></i>{{ __('Clear Filters') }}
                        </a>
                    @endif
                </div>
                <span class="text-muted extra-small">
                    {{ __('Showing :from-:to of :total orders', ['from' => $orders->firstItem(), 'to' => $orders->lastItem(), 'total' => $orders->total()]) }}
                </span>
            </div>
        </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-nowrap">#</th>
                                <th>{{ __('Client') }}</th>
                                <th>{{ __('Restaurant & Branch') }}</th>
                                <th>{{ __('Driver') }}</th>
                                <th>{{ __('Payment & Total') }}</th>
                                <th class="text-nowrap">{{ __('Status & Time') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">#{{ $order->id }}</div>
                                        @if ($order->total_distance)
                                            <div class="text-muted extra-small">
                                                <i class="bi bi-signpost-split me-1"></i>
                                                {{ number_format($order->total_distance, 2) }} km
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $order->client_name }}</div>
                                        <div class="text-muted extra-small">
                                            <i class="bi bi-telephone me-1"></i>{{ $order->client_phone }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $order->restaurant?->name }}</div>
                                        <div class="text-muted extra-small">
                                            <i class="bi bi-shop me-1"></i>{{ $order->restaurantBranch?->name }}
                                        </div>
                                    </td>
                                    <td>
                                        @if ($order->delivery && $order->delivery->user)
                                            <div class="fw-semibold">{{ $order->delivery->user->name }}</div>
                                        @else
                                            <span class="text-muted extra-small">{{ __('Not assigned') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-semibold mb-1">
                                            {{ number_format($order->order_amount, 2) }} ⃁
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 extra-small">
                                            @php
                                                $payment = strtolower($order->payment_type ?? 'cash');
                                                $paymentBadge = $payment === 'online' ? 'bg-info-subtle text-info' : 'bg-secondary-subtle text-secondary';
                                            @endphp
                                            <span class="badge rounded-pill {{ $paymentBadge }}">
                                                <i
                                                    class="bi {{ $payment === 'online' ? 'bi-credit-card' : 'bi-cash-coin' }} fs-6 me-1"></i>
                                                {{ ucfirst($payment) }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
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
                                        <span class="badge rounded-pill {{ $badgeClass }} mb-1 d-inline-flex align-items-center">
                                            <i class="bi bi-circle-fill me-1"
                                                style="font-size: 0.8rem;"></i>{{ ucfirst($status) }}
                                        </span>
                                        <div class="text-muted extra-small">
                                            <i class="bi bi-clock me-1"></i>{{ $order->created_at?->format('Y-m-d H:i') }}
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group">
                                            <a href="{{ route($routePrefix . '.orders.show', $order->id) }}"
                                                class="btn btn-sm btn-outline-secondary" title="{{ __('View') }}">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="{{ route($routePrefix . '.orders.edit', $order->id) }}"
                                                class="btn btn-sm btn-outline-primary" title="{{ __('Edit') }}">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route($routePrefix . '.orders.destroy', $order->id) }}" method="POST"
                                                class="d-inline order-delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-danger border-start-0 order-delete-btn"
                                                    data-client="{{ $order->client?->name }}"
                                                    title="{{ __('Delete') }}">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-transparent border-0 pt-3">
                <div class="d-flex justify-content-between align-items-center flex-column flex-md-row gap-2">
                    <div class="text-muted extra-small">
                        {{ __('Page :current of :last', ['current' => $orders->currentPage(), 'last' => $orders->lastPage()]) }}
                    </div>
                    <div>
                        {{ $orders->withQueryString()->links() }}
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex flex-wrap gap-2">
                        @php
                            $currentStatus = $status ?? null;
                        @endphp
                        <a href="{{ route($routePrefix . '.orders.index') }}"
                            class="badge rounded-pill text-decoration-none {{ empty($currentStatus) ? 'bg-dark text-white' : 'bg-secondary-subtle text-secondary' }}">
                            <i class="bi bi-list-ul me-1"></i>{{ __('All') }}:
                            {{ $statusCounts['all'] ?? $orders->total() }}
                        </a>
                        <a href="{{ route($routePrefix . '.orders.index', ['status' => 'pending']) }}"
                            class="badge rounded-pill text-decoration-none {{ $currentStatus === 'pending' ? 'bg-warning text-dark' : 'bg-warning-subtle text-warning' }}">
                            <i class="bi bi-hourglass-split me-1"></i>{{ __('Pending') }}:
                            {{ $statusCounts['pending'] ?? 0 }}
                        </a>
                        <a href="{{ route($routePrefix . '.orders.index', ['status' => 'accepted']) }}"
                            class="badge rounded-pill text-decoration-none {{ $currentStatus === 'accepted' ? 'bg-primary text-white' : 'bg-primary-subtle text-primary' }}">
                            <i class="bi bi-check2-circle me-1"></i>{{ __('Accepted') }}:
                            {{ $statusCounts['accepted'] ?? 0 }}
                        </a>
                        <a href="{{ route($routePrefix . '.orders.index', ['status' => 'delivered']) }}"
                            class="badge rounded-pill text-decoration-none {{ $currentStatus === 'delivered' ? 'bg-success text-white' : 'bg-success-subtle text-success' }}">
                            <i class="bi bi-bag-check me-1"></i>{{ __('Delivered') }}:
                            {{ $statusCounts['delivered'] ?? 0 }}
                        </a>
                        <a href="{{ route($routePrefix . '.orders.index', ['status' => 'rejected']) }}"
                            class="badge rounded-pill text-decoration-none {{ $currentStatus === 'rejected' ? 'bg-danger text-white' : 'bg-danger-subtle text-danger' }}">
                            <i class="bi bi-x-circle me-1"></i>{{ __('Rejected') }}:
                            {{ $statusCounts['rejected'] ?? 0 }}
                        </a>
                        <a href="{{ route($routePrefix . '.orders.index', ['status' => 'cancelled']) }}"
                            class="badge rounded-pill text-decoration-none {{ $currentStatus === 'cancelled' ? 'bg-danger text-white' : 'bg-danger-subtle text-danger' }}">
                            <i class="bi bi-slash-circle me-1"></i>{{ __('Cancelled') }}:
                            {{ $statusCounts['cancelled'] ?? 0 }}
                        </a>
                    </div>
                    <span class="text-muted extra-small">
                        {{ __('Showing :from-:to of :total orders', ['from' => $orders->firstItem(), 'to' => $orders->lastItem(), 'total' => $orders->total()]) }}
                    </span>
                </div>
            </div>
            <div class="card-body text-center py-5">
                <div class="mb-3">
                    <i class="bi bi-basket2 fs-1 text-muted"></i>
                </div>
                <h5 class="mb-2">{{ __('No orders yet') }}</h5>
                <p class="text-muted mb-3">
                    {{ __('Start by creating your first order for any client.') }}
                </p>
                <a href="{{ route($routePrefix . '.orders.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('Add Order') }}
                </a>
            </div>
        </div>
    @endif

    @if ($routePrefix === 'admin')
        {{-- Orders Filters Offcanvas (Admin only) --}}
        <div class="offcanvas offcanvas-end" tabindex="-1" id="ordersFilters"
            aria-labelledby="ordersFiltersLabel">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title" id="ordersFiltersLabel">
                    <i class="bi bi-funnel me-1"></i>{{ __('Filter Orders') }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas"
                    aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="offcanvas-body">
                <form method="GET" action="{{ route($routePrefix . '.orders.index') }}">
                    <div class="mb-3">
                        <label class="form-label small mb-1">{{ __('From Date') }}</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small mb-1">{{ __('To Date') }}</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">{{ __('From Time') }}</label>
                            <input type="time" name="time_from" value="{{ request('time_from') }}" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">{{ __('To Time') }}</label>
                            <input type="time" name="time_to" value="{{ request('time_to') }}" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label small mb-1">{{ __('Status') }}</label>
                        @php
                            $currentStatus = request('status');
                        @endphp
                        <select name="status" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @foreach (['pending','accepted','delivered','rejected','cancelled'] as $statusOption)
                                <option value="{{ $statusOption }}" {{ $currentStatus === $statusOption ? 'selected' : '' }}>
                                    {{ ucfirst($statusOption) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small mb-1">{{ __('Restaurant') }}</label>
                        <select name="restaurant_id" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @foreach ($restaurants as $restaurant)
                                <option value="{{ $restaurant->id }}" {{ (string) request('restaurant_id') === (string) $restaurant->id ? 'selected' : '' }}>
                                    {{ $restaurant->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small mb-1">{{ __('Branch') }}</label>
                        <select name="restaurant_branch_id" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ (string) request('restaurant_branch_id') === (string) $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small mb-1">{{ __('Delivery Driver') }}</label>
                        <select name="delivery_id" class="form-select">
                            <option value="">{{ __('All') }}</option>
                            @foreach ($deliveries as $delivery)
                                <option value="{{ $delivery->id }}" {{ (string) request('delivery_id') === (string) $delivery->id ? 'selected' : '' }}>
                                    {{ $delivery->user?->name }} ({{ $delivery->vehicle_type }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel me-1"></i>{{ __('Apply Filters') }}
                        </button>
                        <a href="{{ route($routePrefix . '.orders.index') }}" class="btn btn-outline-secondary">
                            {{ __('Clear Filters') }}
                        </a>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const deleteButtons = document.querySelectorAll('.order-delete-btn');

            deleteButtons.forEach((button) => {
                button.addEventListener('click', function() {
                    const form = this.closest('form');
                    const client = this.dataset.client || '';

                    Swal.fire({
                        title: '{{ __('Are you sure?') }}',
                        text: client ? '{{ __('You are about to delete order for client:') }} ' + client : '{{ __('This action cannot be undone.') }}',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '{{ __('Yes, delete it!') }}',
                        cancelButtonText: '{{ __('Cancel') }}',
                        reverseButtons: true,
                    }).then((result) => {
                        if (result.isConfirmed && form) {
                            form.submit();
                        }
                    });
                });
            });
        });
    </script>
@endpush

