@extends('layouts.dashboard')

@section('title', __('Order Details'))

@section('content')
    @php
        $routePrefix = request()->routeIs('restaurant.*') ? 'restaurant' : (request()->routeIs('branch.*') ? 'branch' : 'admin');
    @endphp
    <div
        class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Order Details') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Overview of order, client, restaurant and driver assignment.') }}
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route($routePrefix . '.orders.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right"></i> {{ __('Back') }}
            </a>
            <a href="{{ route($routePrefix . '.orders.edit', $order->id) }}" class="btn btn-primary">
                <i class="bi bi-pencil-square me-1"></i>{{ __('Edit') }}
            </a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        {{-- Left column: Client, restaurant, driver --}}
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title mb-3">{{ __('Client & Restaurant') }}</h5>

                    <div class="mb-3">
                        <div class="small text-muted text-uppercase mb-1">{{ __('Client') }}</div>
                        <div class="fw-semibold">
                            {{ $order->client_name ?: __('Not Provided') }}
                        </div>
                        <div class="text-muted small d-flex align-items-center gap-1">
                            <i class="bi bi-telephone"></i>
                            <span>{{ $order->client_phone }}</span>
                        </div>
                    </div>

                    @if ($order->delivery_address || ($order->delivery_latitude && $order->delivery_longitude))
                        <hr class="my-3">

                        <div class="mb-3">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Delivery Location') }}</div>
                            @if ($order->delivery_address)
                                <div class="fw-semibold">{{ $order->delivery_address }}</div>
                            @endif
                            @if ($order->delivery_latitude && $order->delivery_longitude)
                                <div class="text-muted small d-flex align-items-center gap-1 mt-1">
                                    <i class="bi bi-geo-alt"></i>
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ $order->delivery_latitude }},{{ $order->delivery_longitude }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="text-decoration-none">
                                        {{ $order->delivery_latitude }}, {{ $order->delivery_longitude }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif

                    <hr class="my-3">

                    <div class="mb-3">
                        <div class="small text-muted text-uppercase mb-1">{{ __('Restaurant') }}</div>
                        <div class="fw-semibold">
                            {{ $order->restaurant?->name ?? __('Unknown') }}
                        </div>
                        @if($order->restaurantBranch)
                            <div class="text-muted small d-flex align-items-center gap-1 mt-1">
                                <i class="bi bi-shop"></i>
                                <span>{{ $order->restaurantBranch->name }}</span>
                            </div>
                        @endif
                    </div>

                    <hr class="my-3">

                    <div>
                        <div class="small text-muted text-uppercase mb-1">{{ __('Driver') }}</div>
                        @if ($order->delivery && $order->delivery->user)
                            <div class="fw-semibold">{{ $order->delivery->user->name }}</div>
                            <div class="text-muted small d-flex align-items-center gap-1 mt-1">
                                <i class="bi bi-truck"></i>
                                <span>{{ $order->delivery->vehicle_type }} - {{ $order->delivery->vehicle_number }}</span>
                            </div>
                        @else
                            <div class="text-muted small">{{ __('Not assigned') }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Right column: Order info --}}
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between h-100">
                    <div>
                        <h5 class="card-title mb-3">{{ __('Order Info') }}</h5>

                        <div class="mb-3">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Order ID') }}</div>
                            <div class="fw-semibold">#{{ $order->id }}</div>
                        </div>

                        @if($order->order_serial_number)
                            <div class="mb-3">
                                <div class="small text-muted text-uppercase mb-1">{{ __('Serial Number') }}</div>
                                <div class="fw-semibold">{{ $order->order_serial_number }}</div>
                            </div>
                        @endif

                        <div class="mb-3">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Status') }}</div>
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
                        </div>

                        <div class="mb-3">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Payment Type') }}</div>
                            <div class="fw-semibold">{{ ucfirst($order->payment_type) }}</div>
                        </div>

                        <div class="mb-3">
                            <div class="small text-muted text-uppercase mb-1">{{ __('Order Amount') }}</div>
                            <div class="fw-semibold">{{ number_format($order->order_amount, 2) }} ⃁</div>
                        </div>
                    </div>

                    <div class="pt-2 border-top mt-3">
                        <div class="small text-muted text-uppercase mb-1">{{ __('Created At') }}</div>
                        <div class="fw-semibold">{{ $order->created_at?->format('Y-m-d H:i') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($order->problemReports->isNotEmpty())
        <div class="row g-4 mt-1">
            <div class="col-12">
                <div class="card border-0 shadow-sm border-start border-4 border-warning">
                    <div class="card-body">
                        <h5 class="card-title mb-3">
                            <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>{{ __('Customer-reported problems') }}
                        </h5>
                        <ul class="list-group list-group-flush">
                            @foreach ($order->problemReports as $report)
                                <li class="list-group-item px-0">
                                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-1">
                                        <span class="fw-semibold">{{ $report->user?->name ?? __('Customer') }}</span>
                                        <span class="text-muted small text-nowrap">{{ $report->created_at?->format('Y-m-d H:i') }}</span>
                                    </div>
                                    @if ($report->user?->phone)
                                        <div class="text-muted small mb-2">
                                            <i class="bi bi-telephone me-1"></i>{{ $report->user->phone }}
                                        </div>
                                    @endif
                                    <div class="text-body text-break">{{ $report->description }}</div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
