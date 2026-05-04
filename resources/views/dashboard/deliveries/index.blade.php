@extends('layouts.dashboard')

@section('title', __('Deliveries'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Deliveries') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Manage all delivery drivers and their availability.') }}
            </p>
        </div>
        <div class="d-flex gap-2 w-100 w-md-auto">
            <form class="flex-grow-1 d-none d-md-block" role="search">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input type="search" class="form-control border-start-0"
                        placeholder="{{ __('Search by name or phone') }}" aria-label="{{ __('Search') }}">
                </div>
            </form>
            <div class="btn-group">
                <a href="{{ route('admin.deliveries.export') }}" class="btn btn-outline-success">
                    <i class="bi bi-file-earmark-excel me-1"></i>{{ __('Export') }}
                </a>
                <button type="button" class="btn btn-outline-success dropdown-toggle dropdown-toggle-split"
                        data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="visually-hidden">{{ __('Toggle dropdown') }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-header small text-muted px-3">
                        {{ __('Export by type') }}
                    </li>
                    <li>
                        <a class="dropdown-item"
                           href="{{ route('admin.deliveries.export', ['type' => 'sponsor']) }}">
                            {{ __('Sponsor') }}
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item"
                           href="{{ route('admin.deliveries.export', ['type' => 'freelancer']) }}">
                            {{ __('Freelancer') }}
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item"
                           href="{{ route('admin.deliveries.export', ['type' => '3pl']) }}">
                            {{ __('3PL') }}
                        </a>
                    </li>
                </ul>
            </div>
            <a href="{{ route('admin.deliveries.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>{{ __('Add Delivery Driver') }}
            </a>
        </div>
    </div>

    @if ($deliveries->count())
        <div class="card border-0 shadow-sm">
            {{-- <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">{{ __('Delivery Drivers') }}</h5>
                <span class="text-muted extra-small">
                    {{ __('Total: :count drivers', ['count' => $deliveries->count()]) }}
                </span>
            </div> --}}
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Serial') }}</th>
                                <th>{{ __('Driver') }}</th>
                                <th>{{ __('Contact') }}</th>
                                <th>{{ __('Restaurant / Branch') }}</th>
                                <th>{{ __('Vehicle') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Delivery Fee Per Order') }}</th>
                                <th>{{ __('Wallet') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($deliveries as $delivery)
                                <tr>
                                    <td class="text-nowrap">
                                        @if($delivery->serial)
                                            #{{ $delivery->serial }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0 me-2">
                                                <div class="ratio ratio-1x1 rounded-circle overflow-hidden bg-light"
                                                     style="width: 38px; height: 38px;">
                                                    <img src="{{ $delivery->user?->image }}"
                                                         alt="{{ $delivery->user?->name }}"
                                                         class="w-100 h-100 object-fit-cover">
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="fw-semibold small">{{ $delivery->user?->name }}</div>
                                                <div class="text-muted extra-small">
                                                    {{ $delivery->type ?: __('Not set') }}
                                                    @if($delivery->sponsor_name)
                                                        • {{ $delivery->sponsor_name }}
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="small text-muted">
                                        <div>
                                            <i class="bi bi-telephone me-1"></i>{{ $delivery->user?->phone }}
                                        </div>
                                        <div>
                                            <i class="bi bi-envelope me-1"></i>{{ $delivery->user?->email }}
                                        </div>
                                    </td>
                                    <td class="small text-muted">
                                        @if($delivery->restaurantBranch)
                                            <div class="fw-semibold">{{ $delivery->restaurantBranch->restaurant?->name }}</div>
                                            <div class="extra-small">
                                                <i class="bi bi-shop me-1"></i>{{ $delivery->restaurantBranch->name }}
                                            </div>
                                        @else
                                            <span class="text-muted extra-small">{{ __('Any branch') }}</span>
                                        @endif
                                    </td>
                                    <td class="small">
                                        <div class="fw-semibold">{{ $delivery->vehicle_type }}</div>
                                        <div class="text-muted extra-small">{{ $delivery->vehicle_number }}</div>
                                    </td>
                                    <td class="small">
                                        {{ $delivery->type ?: __('Not set') }}
                                    </td>
                                    <td class="small">
                                        {{ number_format($delivery->delivery_fee_per_order, 2) }} ⃁
                                    </td>
                                    <td class="small">
                                        {{ number_format($delivery->wallet_balance, 2) }} ⃁
                                    </td>
                                    <td class="small text-nowrap">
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
                                        <div class="mb-1">
                                            <span class="badge rounded-pill {{ $statusBadgeClass }}">
                                                {{ $statusLabel }}
                                            </span>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1">
                                            <span class="badge rounded-pill {{ $delivery->is_online ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $delivery->is_online ? __('Online') : __('Offline') }}
                                            </span>
                                            <span class="badge rounded-pill {{ $delivery->is_active ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $delivery->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="btn-group">
                                            <a href="{{ route('admin.deliveries.show', $delivery->id) }}"
                                               class="btn btn-sm btn-outline-secondary"
                                               title="{{ __('View') }}">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="{{ route('admin.deliveries.edit', $delivery->id) }}"
                                               class="btn btn-sm btn-outline-primary"
                                               title="{{ __('Edit') }}">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('admin.deliveries.reset-password', $delivery->id) }}"
                                                  method="POST"
                                                  class="d-inline delivery-reset-password-form">
                                                @csrf
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-warning border-start-0 delivery-reset-password-btn"
                                                        data-name="{{ $delivery->user?->name }}"
                                                        title="{{ __('Reset Password & Send Email') }}">
                                                    <i class="bi bi-key"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.deliveries.destroy', $delivery->id) }}"
                                                  method="POST"
                                                  class="d-inline delivery-delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger border-start-0 delivery-delete-btn"
                                                        data-name="{{ $delivery->user?->name }}"
                                                        title="{{ __('Delete') }}">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <div class="mb-3">
                    <i class="bi bi-truck fs-1 text-muted"></i>
                </div>
                <h5 class="mb-2">{{ __('No delivery drivers yet') }}</h5>
                <p class="text-muted mb-3">
                    {{ __('Start by adding your first delivery driver to manage orders and availability.') }}
                </p>
                <a href="{{ route('admin.deliveries.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('Add Delivery Driver') }}
                </a>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const deleteButtons = document.querySelectorAll('.delivery-delete-btn');
            const resetButtons = document.querySelectorAll('.delivery-reset-password-btn');

            deleteButtons.forEach((button) => {
                button.addEventListener('click', function() {
                    const form = this.closest('form');
                    const name = this.dataset.name || '';

                    Swal.fire({
                        title: '{{ __('Are you sure?') }}',
                        text: name ? '{{ __('You are about to delete delivery driver:') }} ' + name : '{{ __('This action cannot be undone.') }}',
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

            resetButtons.forEach((button) => {
                button.addEventListener('click', function() {
                    const form = this.closest('form');
                    const name = this.dataset.name || '';

                    Swal.fire({
                        title: '{{ __('Reset password?') }}',
                        text: name ? '{{ __('A new password will be generated and emailed to:') }} ' + name : '{{ __('A new password will be generated and emailed to this delivery driver.') }}',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#f6c23e',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '{{ __('Yes, reset it!') }}',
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


