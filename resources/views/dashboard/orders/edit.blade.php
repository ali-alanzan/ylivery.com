@extends('layouts.dashboard')

@section('title', __('Edit Order'))

@section('content')
    @php
        $routePrefix = request()->routeIs('restaurant.*') ? 'restaurant' : (request()->routeIs('branch.*') ? 'branch' : 'admin');
        $isRestaurantManager = isset($restaurant) && (!isset($branches) || $branches->count() > 1);
        $isBranchEmployee = isset($restaurant) && isset($branches) && $branches->count() === 1;
        $isAdmin = !isset($restaurant);
    @endphp
    <div
        class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Edit Order') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Update order details, assignment and status.') }}
            </p>
        </div>
        <a href="{{ route($routePrefix . '.orders.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> {{ __('Back') }}
        </a>
    </div>

    <form action="{{ route($routePrefix . '.orders.update', $order->id) }}" method="POST">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="alert alert-danger small mb-3">
                <div class="fw-semibold mb-1">{{ __('Please fix the following fields:') }}</div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $isLocked = $order->status !== 'pending';
        @endphp

        <div class="row g-3">
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-1">{{ __('Client & Order Info') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Order Serial') }}</label>
                            <input type="text"
                                   class="form-control"
                                   value="{{ $order->order_serial_number }}"
                                   readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Client Phone') }}</label>
                            <input type="text"
                                   name="client_phone"
                                   class="form-control"
                                   value="{{ old('client_phone', $order->client_phone) }}"
                                   required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Client Name (optional)') }}</label>
                            <input type="text"
                                   name="client_name"
                                   class="form-control"
                                   value="{{ old('client_name', $order->client_name) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Delivery Address') }}</label>
                            <input type="text"
                                   name="delivery_address"
                                   class="form-control"
                                   value="{{ old('delivery_address', $order->delivery_address) }}">
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Latitude') }}</label>
                                <input type="text"
                                       name="delivery_latitude"
                                       class="form-control"
                                       value="{{ old('delivery_latitude', $order->delivery_latitude) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Longitude') }}</label>
                                <input type="text"
                                       name="delivery_longitude"
                                       class="form-control"
                                       value="{{ old('delivery_longitude', $order->delivery_longitude) }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-1">{{ __('Restaurant & Driver') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Update restaurant, branch and driver assignment.') }}
                        </p>
                    </div>
                    <div class="card-body">
                        {{-- Restaurant Field --}}
                        @if ($isAdmin)
                            <div class="mb-3">
                                <label class="form-label">{{ __('Restaurant') }}</label>
                                <select name="restaurant_id" id="restaurant_id" class="form-select"
                                    @disabled($isLocked) required>
                                    <option value="">{{ __('Choose restaurant') }}</option>
                                    @foreach ($restaurants as $restaurantOption)
                                        <option value="{{ $restaurantOption->id }}"
                                            {{ old('restaurant_id', $order->restaurant_id) == $restaurantOption->id ? 'selected' : '' }}>
                                            {{ $restaurantOption->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($isLocked)
                                    <input type="hidden" name="restaurant_id" value="{{ $order->restaurant_id }}">
                                    <p class="text-muted extra-small mt-1 mb-0">
                                        {{ __('Restaurant cannot be changed because the order is not pending.') }}
                                    </p>
                                @endif
                            </div>
                        @else
                            {{-- Hidden restaurant_id for restaurant manager and branch employee --}}
                            <input type="hidden" name="restaurant_id" value="{{ $restaurant->id }}">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Restaurant') }}</label>
                                <input type="text" class="form-control" value="{{ $restaurant->name }}" readonly>
                            </div>
                        @endif

                        {{-- Branch Field --}}
                        @if ($isBranchEmployee)
                            {{-- Branch Employee: Show branch name as readonly, hidden input --}}
                            <input type="hidden" name="restaurant_branch_id" value="{{ $branches->first()->id }}">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Branch') }}</label>
                                <input type="text" class="form-control" value="{{ $branches->first()->name }}" readonly>
                            </div>
                        @else
                            {{-- Admin or Restaurant Manager: Show branch dropdown --}}
                            <div class="mb-3">
                                <label class="form-label">{{ __('Branch') }}</label>
                                <select name="restaurant_branch_id" id="restaurant_branch_id" class="form-select"
                                    @disabled($isLocked) required>
                                    <option value="">{{ __('Choose branch') }}</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}"
                                            data-restaurant="{{ $branch->restaurant_id }}"
                                            {{ old('restaurant_branch_id', $order->restaurant_branch_id) == $branch->id ? 'selected' : '' }}>
                                            {{ $branch->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($isLocked)
                                    <input type="hidden" name="restaurant_branch_id" value="{{ $order->restaurant_branch_id }}">
                                    <p class="text-muted extra-small mt-1 mb-0">
                                        {{ __('Branch cannot be changed because the order is not pending.') }}
                                    </p>
                                @endif
                            </div>
                        @endif
                        <div class="mb-3">
                            <label class="form-label">{{ __('Driver (optional)') }}</label>
                            <select name="delivery_id" id="delivery_id" class="form-select">
                                <option value="">{{ __('Unassigned') }}</option>
                                @foreach ($deliveries as $delivery)
                                    <option value="{{ $delivery->id }}"
                                        {{ old('delivery_id', $order->delivery_id) == $delivery->id ? 'selected' : '' }}>
                                        #{{ $delivery->serial }} - {{ $delivery->user?->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-1">{{ __('Order Details') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Payment, total amount and status.') }}
                        </p>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Payment Type') }}</label>
                                <br>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input"
                                           type="radio"
                                           name="payment_type"
                                           id="payment-type-cash"
                                           value="cash"
                                           {{ old('payment_type', $order->payment_type ?? 'cash') === 'cash' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="payment-type-cash">{{ __('Cash') }}</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input"
                                           type="radio"
                                           name="payment_type"
                                           id="payment-type-online"
                                           value="online"
                                           {{ old('payment_type', $order->payment_type) === 'online' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="payment-type-online">{{ __('Online') }}</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Status') }}</label>
                                <select name="status" class="form-select">
                                    @php
                                        $statuses = ['pending', 'accepted', 'rejected', 'delivered', 'cancelled'];
                                        $currentStatus = old('status', $order->status);
                                    @endphp
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}"
                                            {{ $currentStatus === $status ? 'selected' : '' }}>
                                            {{ ucfirst($status) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6" id="order-amount-wrapper">
                                <label class="form-label">{{ __('Order Amount') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text fs-5">
                                         ⃁
                                    </span>
                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           name="order_amount"
                                           class="form-control"
                                           value="{{ old('order_amount', $order->order_amount) }}"
                                           @readonly($isLocked)>
                                </div>
                                @if ($isLocked)
                                    <p class="text-muted extra-small mt-1 mb-0">
                                        {{ __('Order amount cannot be changed because the order is not pending.') }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-4">
            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-save me-1"></i> {{ __('Save') }}
            </button>
        </div>
    </form>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Filter branches by restaurant (only for admin)
            const restaurantSelect = document.getElementById('restaurant_id');
            const branchSelect = document.getElementById('restaurant_branch_id');

            // Only filter branches if restaurant select exists (admin mode)
            if (restaurantSelect && branchSelect) {
                const allBranchOptions = Array.from(branchSelect.options);
                const initialBranchId = '{{ old('restaurant_branch_id', $order->restaurant_branch_id) }}';

                function filterBranches() {
                    const restaurantId = restaurantSelect.value;
                    branchSelect.innerHTML = '';

                    const placeholder = document.createElement('option');
                    placeholder.value = '';
                    placeholder.textContent = '{{ __('Choose branch') }}';
                    branchSelect.appendChild(placeholder);

                    allBranchOptions.forEach(opt => {
                        const rId = opt.getAttribute('data-restaurant');
                        if (!rId || !restaurantId || rId === restaurantId) {
                            if (opt.value !== '') {
                                const clone = opt.cloneNode(true);
                                if (clone.value === initialBranchId) {
                                    clone.selected = true;
                                }
                                branchSelect.appendChild(clone);
                            }
                        }
                    });
                }

                restaurantSelect.addEventListener('change', filterBranches);
                filterBranches();
            }
            const $deliverySelect = $('#delivery_id');
            if ($deliverySelect.length) {
                $deliverySelect.select2({
                    placeholder: '{{ __('Unassigned') }}',
                    allowClear: true,
                    width: '100%',
                    dir: "{{ \Illuminate\Support\Str::startsWith(app()->getLocale(), 'ar') ? 'rtl' : 'ltr' }}"
                });
            }
        });
    </script>
@endpush


