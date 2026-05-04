@extends('layouts.dashboard')

@section('title', __('Edit Delivery Driver'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Edit Delivery Driver') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Update driver account details, vehicle information and availability.') }}
            </p>
        </div>
        <a href="{{ route('admin.deliveries.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> {{ __('Back') }}
        </a>
    </div>

    <form action="{{ route('admin.deliveries.update', $delivery->id) }}" method="POST" enctype="multipart/form-data">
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

        <div class="row g-3">
            {{-- User Info --}}
            <div class="col-12 col-lg-7">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-1">{{ __('Driver Info') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Basic information and account status for this driver.') }}
                        </p>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Full Name') }}</label>
                                <input type="text" name="name" class="form-control" required
                                    value="{{ old('name', $delivery->user?->name) }}"
                                    placeholder="{{ __('e.g. Ahmed Ali') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Phone') }}</label>
                                @php
                                    $editPhoneValue = old('phone');

                                    if ($editPhoneValue === null && $delivery->user?->phone) {
                                        // Strip 05 from stored phone to show only the remaining digits
                                        $storedPhone = $delivery->user->phone;
                                        $storedPhone = preg_replace('/^05/', '', $storedPhone);
                                        $editPhoneValue = $storedPhone;
                                    }
                                @endphp
                                <div class="input-group">
                                    <span class="input-group-text">05</span>
                                    <input type="text" name="phone" class="form-control" required
                                        value="{{ $editPhoneValue }}"
                                        placeholder="{{ __('e.g. xxxxxxxx') }}" pattern="^[0-9]+$"
                                        inputmode="numeric">
                                </div>
                                <small class="text-muted extra-small">
                                    {{ __('Enter the number without 05.') }}
                                </small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Email') }}</label>
                                <input type="email" name="email" class="form-control" required
                                    value="{{ old('email', $delivery->user?->email) }}"
                                    placeholder="{{ __('e.g. driver@example.com') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('New Password') }}</label>
                                <input type="password" name="password" class="form-control"
                                    placeholder="{{ __('Leave blank to keep current password') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Confirm Password') }}</label>
                                <input type="password" name="password_confirmation" class="form-control"
                                    placeholder="{{ __('Repeat password') }}">
                            </div>
                            <div class="col-md-6 d-flex align-items-center">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                        value="1" {{ old('is_active', $delivery->user?->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_active">
                                        {{ __('Active account') }}
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                {{-- Identity & Sponsorship --}}
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-1">{{ __('Identity & Sponsorship') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Branch assignment and national ID information for this driver.') }}
                        </p>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Restaurant') }}</label>
                                @php
                                    $selectedRestaurantId = old('restaurant_id', $delivery->restaurantBranch?->restaurant_id);
                                @endphp
                                <select name="restaurant_id" id="restaurant-id" class="form-select"
                                    data-selected="{{ $selectedRestaurantId }}">
                                    <option value="">{{ __('Select restaurant (optional)') }}</option>
                                    @foreach ($restaurants as $restaurant)
                                        <option value="{{ $restaurant->id }}"
                                            {{ (string) $selectedRestaurantId === (string) $restaurant->id ? 'selected' : '' }}>
                                            {{ $restaurant->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted extra-small">
                                    {{ __('Select a restaurant first, then choose a branch (optional).') }}
                                </small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Branch') }}</label>
                                @php
                                    $selectedBranchId = old('branch_id', $delivery->restaurant_branch_id);
                                @endphp
                                <select name="branch_id" id="branch-id" class="form-select"
                                    data-selected="{{ $selectedBranchId }}" disabled>
                                </select>
                                <small class="text-muted extra-small">
                                    {{ __('If set, driver will only be assigned to this branch orders.') }}
                                </small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('National ID') }}</label>
                                <input type="text" name="national_id" class="form-control"
                                    value="{{ old('national_id', $delivery->national_id) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('National ID Expiry Date') }}</label>
                                <input type="date" name="national_exp_date" class="form-control"
                                    value="{{ old('national_exp_date', optional($delivery->national_exp_date)->format('Y-m-d')) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Nationality') }}</label>
                                <input type="text" name="nationality" class="form-control"
                                    value="{{ old('nationality', $delivery->nationality) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Type') }}</label>
                                @php
                                    $type = old('type', $delivery->type);
                                @endphp
                                <select name="type" id="delivery-type" class="form-select">
                                    <option value="">{{ __('Select type') }}</option>
                                    <option value="sponsor" {{ $type === 'sponsor' ? 'selected' : '' }}>
                                        {{ __('Sponsor') }}
                                    </option>
                                    <option value="freelancer" {{ $type === 'freelancer' ? 'selected' : '' }}>
                                        {{ __('Freelancer') }}
                                    </option>
                                    <option value="3pl" {{ $type === '3pl' ? 'selected' : '' }}>
                                        {{ __('3PL') }}
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-6" id="sponsor-name-group">
                                <label class="form-label">{{ __('Sponsor Name') }}</label>
                                <input type="text" name="sponsor_name" class="form-control"
                                    value="{{ old('sponsor_name', $delivery->sponsor_name) }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Avatar & Vehicle --}}
            <div class="col-12 col-lg-5">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-1">{{ __('Profile Image') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Upload or change the avatar for this driver.') }}
                        </p>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3">
                            <div class="flex-shrink-0">
                                <div class="ratio ratio-1x1 rounded-circle overflow-hidden bg-light"
                                    style="width: 80px; height: 80px;">
                                    <img id="avatar-preview"
                                        src="{{ $delivery->user->image }}"
                                        alt="{{ __('Preview') }}"
                                        class="w-100 h-100 object-fit-cover">
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="avatar-picker-trigger">
                                    <i class="bi bi-camera me-1"></i>{{ __('Change Image') }}
                                </button>
                                <p class="text-muted extra-small mb-0 mt-1">
                                    {{ __('PNG, JPG up to 2MB.') }}
                                </p>
                                <input type="file" name="image" id="avatar-input" class="d-none" accept="image/*">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-1">{{ __('Vehicle Info') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Vehicle type, plate number, wallet and availability.') }}
                        </p>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Vehicle Type') }}</label>
                            {{-- select from car , motorcycle , bicycle --}}
                            <select name="vehicle_type" class="form-select">
                                <option value="car" {{ $delivery->vehicle_type === 'car' ? 'selected' : '' }}>{{ __('Car') }}</option>
                                <option value="bike" {{ $delivery->vehicle_type === 'bike' ? 'selected' : '' }}>{{ __('Bike') }}</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Vehicle Number') }}</label>
                            <input type="text" name="vehicle_number" class="form-control" required
                                value="{{ old('vehicle_number', $delivery->vehicle_number) }}"
                                placeholder="{{ __('e.g. ABC-1234') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Wallet Balance') }}</label>
                            <div class="input-group">
                                <span class="input-group-text fs-6">
                                    ⃁
                                </span>
                                <input type="number" step="0.01" name="wallet_balance" class="form-control"
                                    value="{{ old('wallet_balance', $delivery->wallet_balance) }}" min="0">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Delivery fee per order') }}</label>
                            <div class="input-group">
                                <span class="input-group-text fs-6">
                                    ⃁
                                </span>
                                <input type="number" step="0.01" name="delivery_fee_per_order" class="form-control"
                                       value="{{ old('delivery_fee_per_order', $delivery->delivery_fee_per_order) }}" min="0">
                            </div>
                            <p class="text-muted extra-small mt-1 mb-0">
                                {{ __('Amount to add to driver wallet for each delivered order.') }}
                            </p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Status') }}</label>
                            @php
                                $status = old('status', $delivery->status ?? 'available');
                            @endphp
                            <select name="status" class="form-select">
                                <option value="available" {{ $status === 'available' ? 'selected' : '' }}>
                                    {{ __('Available') }} ({{ __('متاح') }})
                                </option>
                                <option value="busy" {{ $status === 'busy' ? 'selected' : '' }}>
                                    {{ __('Busy') }} ({{ __('مشغول') }})
                                </option>
                                <option value="on_break" {{ $status === 'on_break' ? 'selected' : '' }}>
                                    {{ __('On break') }} ({{ __('في استراحة') }})
                                </option>
                            </select>
                            <p class="text-muted extra-small mt-1 mb-0">
                                {{ __('Use this to mark if the driver is available, busy on an order, or on break.') }}
                            </p>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_online" name="is_online"
                                    value="1" {{ old('is_online', $delivery->is_online) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_online">
                                    {{ __('Set as online') }}
                                </label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_verified" name="is_verified"
                                    value="1" {{ old('is_verified', $delivery->user?->is_verified) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_verified">
                                    {{ __('Verified driver') }}
                                </label>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="wallet_visible" name="wallet_visible"
                                       value="1" {{ old('wallet_visible', $delivery->wallet_visible) ? 'checked' : '' }}>
                                <label class="form-check-label" for="wallet_visible">
                                    {{ __('Show wallet to driver') }}
                                </label>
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

@php
    $branchesByRestaurant = $restaurants->mapWithKeys(function ($restaurant) {
        return [
            $restaurant->id => $restaurant->branches->map(function ($branch) {
                return [
                    'id' => $branch->id,
                    'name' => $branch->name,
                ];
            }),
        ];
    });
@endphp

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const avatarInput = document.getElementById('avatar-input');
            const avatarTrigger = document.getElementById('avatar-picker-trigger');
            const avatarPreview = document.getElementById('avatar-preview');
            const restaurantSelect = document.getElementById('restaurant-id');
            const branchSelect = document.getElementById('branch-id');
            const branchesByRestaurant = @json($branchesByRestaurant);

            if (avatarTrigger && avatarInput) {
                avatarTrigger.addEventListener('click', function() {
                    avatarInput.click();
                });

                avatarInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file && file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(event) {
                            avatarPreview.src = event.target.result;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }

            if (restaurantSelect && branchSelect) {
                const populateBranches = () => {
                    const restaurantId = restaurantSelect.value;
                    const selectedBranchId = branchSelect.dataset.selected || '';

                    branchSelect.innerHTML = '';

                    const placeholder = document.createElement('option');
                    placeholder.value = '';
                    placeholder.textContent = '{{ __('Select branch (optional)') }}';
                    branchSelect.appendChild(placeholder);

                    if (!restaurantId || !branchesByRestaurant[restaurantId]) {
                        branchSelect.disabled = true;
                        return;
                    }

                    branchesByRestaurant[restaurantId].forEach(function(branch) {
                        const option = document.createElement('option');
                        option.value = branch.id;
                        option.textContent = branch.name;
                        if (String(branch.id) === String(selectedBranchId)) {
                            option.selected = true;
                        }
                        branchSelect.appendChild(option);
                    });

                    branchSelect.disabled = false;
                };

                // Initial population based on current / old values
                populateBranches();

                restaurantSelect.addEventListener('change', function() {
                    // Reset selected branch when restaurant changes
                    branchSelect.dataset.selected = '';
                    populateBranches();
                });
            }
        });
    </script>
@endpush

