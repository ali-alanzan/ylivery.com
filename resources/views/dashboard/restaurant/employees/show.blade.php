@extends('layouts.dashboard')

@section('title', __('Employee Details'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Employee Details') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Overview of employee information and assigned branch.') }}
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('restaurant.employees.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right"></i> {{ __('Back') }}
            </a>
            <a href="{{ route('restaurant.employees.edit', $employee->id) }}" class="btn btn-primary">
                <i class="bi bi-pencil-square me-1"></i>{{ __('Edit') }}
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-0 pb-0">
                    <h5 class="card-title mb-1">{{ __('Employee Information') }}</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="text-muted small">{{ __('Full Name') }}</label>
                        <div class="fw-semibold">{{ $employee->name }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">{{ __('Email') }}</label>
                        <div>{{ $employee->email }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">{{ __('Phone') }}</label>
                        <div>{{ $employee->phone }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted small">{{ __('Status') }}</label>
                        <div>
                            @if ($employee->is_active)
                                <span class="badge bg-success-subtle text-success">{{ __('Active') }}</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">{{ __('Inactive') }}</span>
                            @endif
                            @if ($employee->is_verified)
                                <span class="badge bg-primary-subtle text-primary ms-1">
                                    <i class="bi bi-patch-check-fill me-1"></i>{{ __('Verified') }}
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="text-muted small">{{ __('Created At') }}</label>
                        <div>{{ $employee->created_at?->format('Y-m-d H:i') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-0 pb-0">
                    <h5 class="card-title mb-1">{{ __('Branch Assignment') }}</h5>
                </div>
                <div class="card-body">
                    @if ($employee->branch)
                        <div class="mb-3">
                            <label class="text-muted small">{{ __('Branch Name') }}</label>
                            <div class="fw-semibold">{{ $employee->branch->name }}</div>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small">{{ __('Branch Address') }}</label>
                            <div>{{ $employee->branch->address }}</div>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small">{{ __('Branch Phone') }}</label>
                            <div>{{ $employee->branch->phone ?: '—' }}</div>
                        </div>
                        <div class="mb-0">
                            <label class="text-muted small">{{ __('Restaurant') }}</label>
                            <div class="fw-semibold">{{ $employee->branch->restaurant->name }}</div>
                        </div>
                    @else
                        <div class="text-muted text-center py-3">
                            <i class="bi bi-exclamation-triangle fs-3 mb-2 d-block"></i>
                            <div>{{ __('No branch assigned') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Employee Orders (if any) --}}
    @if ($employee->branch)
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="card-title mb-1">{{ __('Branch Orders') }}</h5>
                    <p class="text-muted small mb-0">
                        {{ __('Recent orders for this branch.') }}
                    </p>
                </div>
                <a href="{{ route('restaurant.orders.index') }}" class="btn btn-sm btn-outline-primary">
                    {{ __('View All Orders') }}
                </a>
            </div>
            <div class="card-body">
                @php
                    $branchOrders = $employee->branch->orders()->with(['client', 'delivery.user'])->latest()->take(10)->get();
                @endphp
                @if ($branchOrders->count())
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('Client') }}</th>
                                    <th>{{ __('Total') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th class="text-nowrap">{{ __('Created At') }}</th>
                                    <th class="text-end">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($branchOrders as $order)
                                    <tr>
                                        <td>#{{ $order->id }}</td>
                                        <td>
                                            <div class="fw-semibold">{{ $order->client?->name }}</div>
                                            <div class="text-muted extra-small">
                                                <i class="bi bi-telephone me-1"></i>{{ $order->client?->phone }}
                                            </div>
                                        </td>
                                        <td class="fw-semibold">
                                            {{ number_format($order->total, 2) }}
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
                                            <a href="{{ route('restaurant.orders.show', $order->id) }}"
                                                class="btn btn-sm btn-outline-secondary" title="{{ __('View') }}">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($employee->branch->orders()->count() > 10)
                        <p class="text-muted extra-small mt-2 mb-0">
                            {{ __('Showing latest :count orders.', ['count' => 10]) }}
                        </p>
                    @endif
                @else
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-basket2 fs-3 mb-2 d-block"></i>
                        <div>{{ __('No orders found for this branch yet.') }}</div>
                    </div>
                @endif
            </div>
        </div>
    @endif
@endsection
