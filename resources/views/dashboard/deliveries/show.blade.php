@extends('layouts.dashboard')

@section('title', __('Delivery Driver Details'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Delivery Driver Details') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Overview of driver account, vehicle information and status.') }}
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.deliveries.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right"></i> {{ __('Back') }}
            </a>
            <a href="{{ route('admin.deliveries.edit', $delivery->id) }}" class="btn btn-primary">
                <i class="bi bi-pencil-square me-1"></i>{{ __('Edit') }}
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm ">
                <div class="card-body d-flex flex-column align-items-center text-center">
                    <div class="ratio ratio-1x1 rounded-circle overflow-hidden mb-3" style="max-width: 160px;">
                        <img src="{{ $delivery->user?->image }}"
                            alt="{{ $delivery->user?->name }}"
                            class="w-100 h-100 object-fit-cover">
                    </div>
                    <h4 class="mb-1">
                        {{ $delivery->user?->name }}
                        @if($delivery->serial)
                            <span class="text-muted fs-6 d-block mt-1">#{{ $delivery->serial }}</span>
                        @endif
                    </h4>
                    <p class="mb-2 text-muted small">
                        {{ __('Created at') }}: {{ $delivery->created_at?->format('Y-m-d H:i') }}
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        {{-- Online / Offline --}}
                        @if ($delivery->is_online)
                            <span class="badge rounded-pill bg-success-subtle text-success">
                                <span class="d-inline-block rounded-circle bg-success me-1"
                                    style="width:6px;height:6px;"></span>
                                {{ __('Online') }}
                            </span>
                        @else
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary">
                                {{ __('Offline') }}
                            </span>
                        @endif

                        {{-- Availability Status --}}
                        @php
                            $status = $delivery->status ?? 'available';
                            $statusLabel = [
                                'available' => __('Available') . ' (' . __('متاح') . ')',
                                'busy' => __('Busy') . ' (' . __('مشغول') . ')',
                                'on_break' => __('On break') . ' (' . __('في استراحة') . ')',
                            ][$status] ?? ucfirst($status);

                            $statusBadgeClass = match ($status) {
                                'available' => 'bg-success-subtle text-success',
                                'busy' => 'bg-warning-subtle text-warning',
                                'on_break' => 'bg-info-subtle text-info',
                                default => 'bg-secondary-subtle text-secondary',
                            };
                        @endphp
                        <span class="badge rounded-pill {{ $statusBadgeClass }}">
                            {{ $statusLabel }}
                        </span>

                        {{-- Active / Inactive --}}
                        @if ($delivery->is_active)
                            <span class="badge rounded-pill bg-primary-subtle text-primary">
                                {{ __('Active') }}
                            </span>
                        @else
                            <span class="badge rounded-pill bg-secondary-subtle text-secondary">
                                {{ __('Inactive') }}
                            </span>
                        @endif

                        {{-- Verified --}}
                        @if ($delivery->user?->is_verified)
                            <span class="badge rounded-pill bg-success-subtle text-success">
                                <i class="bi bi-patch-check-fill me-1"></i>{{ __('Verified') }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">{{ __('Account Info') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Contact details and account information.') }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Name') }}</div>
                            <div class="fw-semibold">{{ $delivery->user?->name }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Phone') }}</div>
                            <div class="fw-semibold">{{ $delivery->user?->phone }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Email') }}</div>
                            <div class="fw-semibold">{{ $delivery->user?->email }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Role') }}</div>
                            <div class="fw-semibold">{{ $delivery->user?->role }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">{{ __('Vehicle & Wallet') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Vehicle details and current wallet balance.') }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Vehicle Type') }}</div>
                            <div class="fw-semibold">{{ $delivery->vehicle_type }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Vehicle Number') }}</div>
                            <div class="fw-semibold">{{ $delivery->vehicle_number }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Wallet Balance') }}</div>
                            <div class="fw-semibold">{{ number_format($delivery->wallet_balance, 2) }} ⃁</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">{{ __('Branch & Identity') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Branch assignment, national ID and sponsorship details.') }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Branch') }}</div>
                            <div class="fw-semibold">
                                {{ $delivery->restaurantBranch ? $delivery->restaurantBranch->name .'('.$delivery->restaurantBranch->restaurant?->name.')' : __('Any branch') }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Type') }}</div>
                            <div class="fw-semibold">
                                @if ($delivery->type === 'sponsor')
                                    {{ __('Sponsor') }}
                                @elseif ($delivery->type === 'freelancer')
                                    {{ __('Freelancer') }}
                                @else
                                    {{ __('Not set') }}
                                @endif
                            </div>
                        </div>
                        @if($delivery->type === 'sponsor' && $delivery->sponsor_name)
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">{{ __('Sponsor Name') }}</div>
                                <div class="fw-semibold">{{ $delivery->sponsor_name }}</div>
                            </div>
                        @endif
                        @if($delivery->national_id)
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">{{ __('National ID') }}</div>
                                <div class="fw-semibold">{{ $delivery->national_id }}</div>
                            </div>
                        @endif
                        @if($delivery->national_exp_date)
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">{{ __('National ID Expiry Date') }}</div>
                                <div class="fw-semibold">{{ $delivery->national_exp_date?->format('Y-m-d') }}</div>
                            </div>
                        @endif
                        @if($delivery->nationality)
                            <div class="col-md-6">
                                <div class="small text-muted text-uppercase mb-1">{{ __('Nationality') }}</div>
                                <div class="fw-semibold">{{ $delivery->nationality }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Driver Orders --}}
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0 pb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-1">{{ __('Driver Orders') }}</h5>
                            <p class="text-muted small mb-0">
                                {{ __('Filter and review orders assigned to this driver.') }}
                            </p>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="offcanvas"
                                data-bs-target="#driverOrdersFilters" aria-controls="driverOrdersFilters">
                                <i class="bi bi-funnel me-1"></i>{{ __('Filters') }}
                            </button>
                            @if (request()->hasAny(['status','restaurant_id','restaurant_branch_id','date_from','date_to','time_from','time_to']))
                                <a href="{{ route('admin.deliveries.show', $delivery->id) }}"
                                    class="btn btn-sm btn-outline-secondary">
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
                                        <th>{{ __('Restaurant') }}</th>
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
                                                <div class="fw-semibold small">{{ $order->client?->name }}</div>
                                                <div class="text-muted extra-small">
                                                    <i class="bi bi-telephone me-1"></i>{{ $order->client?->phone }}
                                                </div>
                                            </td>
                                            <td class="small">
                                                {{ $order->restaurant?->name }}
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
                                                    class="btn btn-sm btn-outline-secondary"
                                                    title="{{ __('View') }}">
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
                            <div>{{ __('No orders assigned to this driver yet.') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Driver Orders Filters Offcanvas --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="driverOrdersFilters"
        aria-labelledby="driverOrdersFiltersLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="driverOrdersFiltersLabel">
                <i class="bi bi-funnel me-1"></i>{{ __('Filter Orders') }}
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
        </div>
        <div class="offcanvas-body">
            <form method="GET" action="{{ route('admin.deliveries.show', $delivery->id) }}">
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
                <div class="mb-4">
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
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-funnel me-1"></i>{{ __('Apply Filters') }}
                    </button>

                </div>
            </form>
        </div>
    </div>
@endsection

