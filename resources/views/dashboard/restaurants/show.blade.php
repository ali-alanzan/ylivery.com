@extends('layouts.dashboard')

@section('title', __('Restaurant Details'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Restaurant Details') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Overview of restaurant information and its active branches.') }}
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.restaurants.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right"></i> {{ __('Back') }}
            </a>
            <a href="{{ route('admin.restaurants.edit', $restaurant->id) }}" class="btn btn-primary">
                <i class="bi bi-pencil-square me-1"></i>{{ __('Edit') }}
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex flex-column align-items-center text-center">
                    <div class="ratio ratio-1x1 rounded-3 overflow-hidden mb-3" style="max-width: 180px;">
                        <img src="{{ $restaurant->image }}" alt="{{ $restaurant->name }}"
                            class="w-100 h-100 object-fit-cover">
                    </div>
                    <h4 class="mb-1">{{ $restaurant->name }}</h4>
                    <p class="mb-2 text-muted small">
                        {{ __('Created at') }}: {{ $restaurant->created_at?->format('Y-m-d H:i') }}
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        @if ($restaurant->is_active)
                            <span class="badge rounded-pill bg-success-subtle text-success">
                                <span class="d-inline-block rounded-circle bg-success me-1"
                                    style="width:6px;height:6px;"></span>
                                {{ __('Active') }}
                            </span>
                        @else
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary">
                                {{ __('Inactive') }}
                            </span>
                        @endif
                        <span class="badge rounded-pill bg-primary-subtle text-primary">
                            <i class="bi bi-shop me-1"></i>
                            {{ trans_choice('{0} No branches|{1} :count branch|[2,*] :count branches', $restaurant->branches->count(), ['count' => $restaurant->branches->count()]) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">{{ __('Branches') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('List of all branches with their contact details and locations.') }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    @if ($restaurant->branches->count())
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('Name') }}</th>
                                        <th>{{ __('Phone') }}</th>
                                        <th>{{ __('Address') }}</th>
                                        <th class="text-nowrap">{{ __('Location') }}</th>
                                        <th>{{ __('Status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($restaurant->branches as $branch)
                                        <tr>
                                            <td>{{ $branch->id }}</td>
                                            <td>{{ $branch->name }}</td>
                                            <td>{{ $branch->phone ?: '—' }}</td>
                                            <td class="small">{{ $branch->address }}</td>
                                            <td class="small text-muted text-nowrap">
                                                <a href="https://www.google.com/maps/search/?api=1&query={{ $branch->latitude }},{{ $branch->longitude }}" target="_blank" class="text-decoration-none">
                                                    <i class="bi bi-map me-1 text-primary"></i>
                                                    {{ __('View on map') }}
                                                </a>
                                            </td>
                                            <td>
                                                @if ($branch->is_active)
                                                    <span class="badge bg-success">{{ __('Active') }}</span>
                                                @else
                                                    <span class="badge bg-secondary">{{ __('Inactive') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-signpost-2 fs-3 mb-2 d-block"></i>
                            <div>{{ __('No branches found') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Restaurant Managers --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="card-title mb-1">{{ __('Restaurant Managers') }}</h5>
                <p class="text-muted small mb-0">
                    {{ __('Users who manage this restaurant and have access to the restaurant dashboard.') }}
                </p>
            </div>
        </div>
        <div class="card-body">
            @if ($restaurantManagers->count())
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Email') }}</th>
                                <th>{{ __('Phone') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($restaurantManagers as $manager)
                                <tr>
                                    <td>{{ $manager->id }}</td>
                                    <td>{{ $manager->name }}</td>
                                    <td>{{ $manager->email }}</td>
                                    <td>{{ $manager->phone }}</td>
                                    <td>
                                        @if ($manager->is_active)
                                            <span class="badge bg-success">{{ __('Active') }}</span>
                                        @else
                                            <span class="badge bg-secondary">{{ __('Inactive') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center text-muted py-4">
                    <i class="bi bi-person-gear fs-3 mb-2 d-block"></i>
                    <div>{{ __('No restaurant managers found for this restaurant.') }}</div>
                </div>
            @endif
        </div>
    </div>

    {{-- Restaurant Orders --}}
    <div class="card border-0 shadow-sm mt-3">
        <div class="card-header bg-transparent border-0 pb-0">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="card-title mb-1">{{ __('Restaurant Orders') }}</h5>
                    <p class="text-muted small mb-0">
                        {{ __('Filter and review orders that belong to this restaurant.') }}
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#restaurantOrdersFilters" aria-controls="restaurantOrdersFilters">
                        <i class="bi bi-funnel me-1"></i>{{ __('Filters') }}
                    </button>
                    @if (request()->hasAny(['status','restaurant_branch_id','delivery_id','date_from','date_to','time_from','time_to']))
                        <a href="{{ route('admin.restaurants.show', $restaurant->id) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i>{{ __('Clear Filters') }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
        <div class="card-body">
            @if ($orders->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>{{ __('Client') }}</th>
                                <th>{{ __('Branch') }}</th>
                                <th>{{ __('Driver') }}</th>
                                <th>{{ __('Total') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-nowrap">{{ __('Created At') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>#{{ $order->id }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $order->client?->name }}</div>
                                        <div class="text-muted extra-small">
                                            <i class="bi bi-telephone me-1"></i>{{ $order->client?->phone }}
                                        </div>
                                    </td>
                                    <td class="small">
                                        {{ $order->restaurantBranch?->name }}
                                    </td>
                                    <td>
                                        @if ($order->delivery && $order->delivery->user)
                                            <div class="fw-semibold small">{{ $order->delivery->user->name }}</div>
                                        @else
                                            <span class="text-muted extra-small">{{ __('Not assigned') }}</span>
                                        @endif
                                    </td>
                                    <td class="fw-semibold small">
                                        {{ number_format($order->total, 2) }} ⃁
                                    </td>
                                    <td>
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
                                    <td class="text-muted extra-small">
                                        {{ $order->created_at?->format('Y-m-d H:i') }}
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.orders.show', $order->id) }}"
                                            class="btn btn-sm btn-outline-secondary" title="{{ __('View') }}">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    {{ $orders->withQueryString()->links() }}
                </div>
            @else
                <div class="text-center text-muted py-4">
                    <i class="bi bi-basket2 fs-3 mb-2 d-block"></i>
                    <div>{{ __('No orders found for this restaurant yet.') }}</div>
                </div>
            @endif
        </div>
    </div>
    {{-- Orders Filters Offcanvas --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="restaurantOrdersFilters"
        aria-labelledby="restaurantOrdersFiltersLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="restaurantOrdersFiltersLabel">
                <i class="bi bi-funnel me-1"></i>{{ __('Filter Orders') }}
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
        </div>
        <div class="offcanvas-body">
            <form method="GET" action="{{ route('admin.restaurants.show', $restaurant->id) }}">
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
                </div>
            </form>
        </div>
    </div>
@endsection

