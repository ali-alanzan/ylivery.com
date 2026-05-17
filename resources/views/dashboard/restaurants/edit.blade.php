@extends('layouts.dashboard')

@section('title', __('Edit Restaurant'))

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
@endpush

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Edit Restaurant') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Update restaurant information and manage its branches and locations.') }}
            </p>
        </div>
        <a href="{{ route('admin.restaurants.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> {{ __('Back') }}
        </a>
    </div>

    {{-- Wizard Steps Indicator --}}
    <div class="mb-3">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center">
                <div class="wizard-step-indicator active" data-step="1">
                    <span>1</span>
                </div>
                <div class="ms-2">
                    <div class="fw-semibold small">{{ __('Restaurant Info') }}</div>
                    <div class="text-muted extra-small">{{ __('Basic details & image') }}</div>
                </div>
            </div>
            <div class="flex-grow-1 border-top" style="opacity: 0.3;"></div>
            <div class="d-flex align-items-center">
                <div class="wizard-step-indicator" data-step="2">
                    <span>2</span>
                </div>
                <div class="ms-2">
                    <div class="fw-semibold small">{{ __('Restaurant Admin') }}</div>
                    <div class="text-muted extra-small">{{ __('Owner / main manager account') }}</div>
                </div>
            </div>

            <div class="flex-grow-1 border-top d-none d-md-block" style="opacity: 0.3;"></div>

            <div class="d-flex align-items-center">
                <div class="wizard-step-indicator" data-step="3">
                    <span>3</span>
                </div>
                <div class="ms-2">
                    <div class="fw-semibold small">{{ __('Branches') }}</div>
                    <div class="text-muted extra-small">{{ __('Addresses & coordinates') }}</div>
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('admin.restaurants.update', $restaurant->id) }}" method="POST" enctype="multipart/form-data">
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

        <div class="wizard-step" data-step="1">
            <div class="row g-3 bg-white p-3 rounded-3">
                <div class="col-12 col-lg-6">
                    <div class="card border-0 shadow-none h-100">
                        <div class="card-header bg-transparent border-0 pb-0">
                            <h5 class="card-title mb-1">{{ __('Restaurant Info') }}</h5>
                            <p class="text-muted small mb-0">
                                {{ __('Basic information and status for this restaurant.') }}
                            </p>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Restaurant Name (Arabic)') }}</label>
                                <input type="text" name="name[ar]" class="form-control"
                                    value="{{ old('name.ar', $restaurant->getTranslation('name', 'ar')) }}" required
                                    placeholder="{{ __('e.g. مطعم التوصيل السريع') }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Restaurant Name (English)') }}</label>
                                <input type="text" name="name[en]" class="form-control"
                                    value="{{ old('name.en', $restaurant->getTranslation('name', 'en')) }}" required
                                    placeholder="{{ __('e.g. Fast Flier Restaurant') }}">
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                    value="1" {{ old('is_active', $restaurant->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">
                                    {{ __('Active restaurant') }}
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="card border-0 shadow-none h-100">
                        <div class="card-header bg-transparent border-0 pb-0">
                            <h5 class="card-title mb-1">{{ __('Images') }}</h5>
                            <p class="text-muted small mb-0">
                                {{ __('Recommended resolution: 560px X 609px') }}
                            </p>
                        </div>
                        <div class="card-body">
                            <div class="d-flex flex-column align-items-center gap-3">
                                <div class="image-upload-preview-wrap rounded-3 overflow-hidden bg-light border"
                                    style="width: 100%; max-width: 280px; aspect-ratio: 560/609;">
                                    <img id="image-preview"
                                        src="{{ $restaurant->image }}"
                                        alt="{{ __('Preview') }}"
                                        class="w-100 h-100 object-fit-cover">
                                </div>
                                <div class="text-center w-100">
                                    <button type="button" class="btn btn-outline-primary btn-sm"
                                        id="image-picker-trigger">
                                        <i class="bi bi-camera me-1"></i>{{ __('Change Image') }}
                                    </button>
                                    <p class="text-muted extra-small mb-0 mt-1">
                                        {{ __('PNG, JPG, WEBP up to 2MB. Leave empty to keep current image.') }}
                                    </p>
                                    @error('image')
                                        <div class="text-danger extra-small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                                <input type="file" name="image" id="image-input" class="d-none"
                                    accept="image/jpeg,image/png,image/jpg,image/webp,image/gif">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end mt-4">
                <button type="button" class="btn btn-primary px-4" id="next-step-1">
                    {{ __('Next: Restaurant Admin') }} <i class="bi bi-arrow-left ms-1"></i>
                </button>
            </div>
        </div>

        {{-- Step 2: Restaurant Admin --}}
        <div class="wizard-step d-none" data-step="2">
            <div class="row g-3 bg-white p-3 rounded-3">
                <div class="col-12 col-lg-6">
                    <div class="card border-0 shadow-none h-100">
                        <div class="card-header bg-transparent border-0 pb-0">
                            <h5 class="card-title mb-1">{{ __('Restaurant Admin') }}</h5>
                            <p class="text-muted small mb-0">
                                {{ __('Update the main admin account for this restaurant.') }}
                            </p>
                        </div>
                        <div class="card-body">
                            <input type="hidden" name="admin_id" value="{{ $restaurantAdmin?->id }}">
                            <div class="mb-3">
                                <label class="form-label">{{ __('Admin Name') }}</label>
                                <input type="text" name="admin_name" class="form-control"
                                       value="{{ old('admin_name', $restaurantAdmin?->name) }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Admin Email') }}</label>
                                <input type="email" name="admin_email" class="form-control"
                                       value="{{ old('admin_email', $restaurantAdmin?->email) }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">{{ __('Admin Phone') }}</label>
                                <input type="text" name="admin_phone" class="form-control"
                                       value="{{ old('admin_phone', $restaurantAdmin?->phone) }}">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="alert alert-info small h-100 mb-0 d-flex align-items-center">
                        <div>
                            <div class="fw-semibold mb-1">
                                {{ __('Tip') }}
                            </div>
                            <p class="mb-0">
                                {{ __('This account is used by the restaurant owner / manager to access their own dashboard, manage branches, employees, and orders.') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <button type="button" class="btn btn-outline-secondary px-4" id="prev-step-2">
                    <i class="bi bi-arrow-right me-1"></i>{{ __('Back: Restaurant Info') }}
                </button>
                <button type="button" class="btn btn-primary px-4" id="next-step-2">
                    {{ __('Next: Branches') }} <i class="bi bi-arrow-left ms-1"></i>
                </button>
            </div>
        </div>

        {{-- Step 3: Branches --}}
        <div class="wizard-step d-none" data-step="3">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">{{ __('Branches') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Add one or more branches with their addresses and coordinates.') }}
                        </p>
                    </div>
                    <button type="button" id="add-branch" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-plus-circle me-1"></i> {{ __('Add Branch') }}
                    </button>
                </div>
                <div class="card-body">
                    <div id="branches-wrapper" class="d-flex flex-column gap-3">
                        @forelse ($restaurant->branches as $index => $branch)
                            <div class="branch-item border rounded-3 p-3">
                                <input type="hidden" name="branches[{{ $index }}][id]" value="{{ $branch->id }}">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="mb-0">
                                        <i class="bi bi-signpost-2 me-1"></i>
                                        {{ $index === 0 ? __('Main Branch') : __('Branch') . ' #' . ($index + 1) }}
                                    </h6>
                                    <button type="button" class="btn btn-link text-danger p-0 small remove-branch"
                                        {{ $index === 0 ? 'disabled' : '' }}>
                                        <i class="bi bi-x-circle me-1"></i>{{ __('Remove') }}
                                    </button>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">{{ __('Branch Name (Arabic)') }}</label>
                                        <input type="text" name="branches[{{ $index }}][name][ar]" class="form-control"
                                            value="{{ old('branches.' . $index . '.name.ar', $branch->getTranslation('name', 'ar')) }}"
                                            required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">{{ __('Branch Name (English)') }}</label>
                                        <input type="text" name="branches[{{ $index }}][name][en]" class="form-control"
                                            value="{{ old('branches.' . $index . '.name.en', $branch->getTranslation('name', 'en')) }}"
                                            required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">{{ __('Phone') }}</label>
                                        <input type="text" name="branches[{{ $index }}][phone]" class="form-control"
                                            value="{{ old('branches.' . $index . '.phone', $branch->phone) }}"
                                            placeholder="{{ __('Optional') }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">{{ __('Address') }}</label>
                                        <input type="text" name="branches[{{ $index }}][address]" class="form-control"
                                            value="{{ old('branches.' . $index . '.address', $branch->address) }}"
                                            required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">{{ __('Latitude') }}</label>
                                        <input type="text" name="branches[{{ $index }}][latitude]" class="form-control"
                                            value="{{ old('branches.' . $index . '.latitude', $branch->latitude) }}"
                                            required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">{{ __('Longitude') }}</label>
                                        <input type="text" name="branches[{{ $index }}][longitude]" class="form-control"
                                            value="{{ old('branches.' . $index . '.longitude', $branch->longitude) }}"
                                            required>
                                    </div>
                                    <div class="col-12 mt-2 d-flex justify-content-between align-items-center">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox"
                                                name="branches[{{ $index }}][is_active]" value="1"
                                                {{ old('branches.' . $index . '.is_active', $branch->is_active) ? 'checked' : '' }}>
                                            <label class="form-check-label">{{ __('Active branch') }}</label>
                                        </div>
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary pick-from-map-button"
                                            data-branch-index="{{ $index }}">
                                            <i class="bi bi-geo-alt me-1"></i>{{ __('Pick from map') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="branch-item border rounded-3 p-3">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="mb-0">
                                        <i class="bi bi-signpost-2 me-1"></i>{{ __('Main Branch') }}
                                    </h6>
                                    <button type="button" class="btn btn-link text-danger p-0 small remove-branch"
                                        disabled>
                                        <i class="bi bi-x-circle me-1"></i>{{ __('Remove') }}
                                    </button>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">{{ __('Branch Name (Arabic)') }}</label>
                                        <input type="text" name="branches[0][name][ar]" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">{{ __('Branch Name (English)') }}</label>
                                        <input type="text" name="branches[0][name][en]" class="form-control" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">{{ __('Phone') }}</label>
                                        <input type="text" name="branches[0][phone]" class="form-control"
                                            placeholder="{{ __('Optional') }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">{{ __('Address') }}</label>
                                        <input type="text" name="branches[0][address]" class="form-control" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">{{ __('Latitude') }}</label>
                                        <input type="text" name="branches[0][latitude]" class="form-control" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">{{ __('Longitude') }}</label>
                                        <input type="text" name="branches[0][longitude]" class="form-control" required>
                                    </div>
                                    <div class="col-12 mt-2 d-flex justify-content-between align-items-center">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox"
                                                name="branches[0][is_active]" value="1" checked>
                                            <label class="form-check-label">{{ __('Active branch') }}</label>
                                        </div>
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary pick-from-map-button"
                                            data-branch-index="0">
                                            <i class="bi bi-geo-alt me-1"></i>{{ __('Pick from map') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <button type="button" class="btn btn-outline-secondary px-4" id="prev-step-3">
                    <i class="bi bi-arrow-right me-1"></i>{{ __('Back: Admin') }}
                </button>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i> {{ __('Save') }}
                </button>
            </div>
        </div>
    </form>

    <!-- Branch Location Modal -->
    <div class="modal fade" id="branchLocationModal" tabindex="-1" aria-labelledby="branchLocationModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="branchLocationModalLabel">
                        <i class="bi bi-geo-alt me-1"></i>{{ __('Select Branch Location') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="p-3 border-bottom">
                        <div class="input-group input-group-sm">
                            <input type="text" id="branch-location-search" class="form-control"
                                placeholder="{{ __('Search for a place, street, or city') }}">
                            <button class="btn btn-outline-primary" type="button" id="branch-location-search-btn">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </div>
                    <div id="branch-location-results" class="list-group list-group-flush small"
                        style="max-height: 180px; overflow-y:auto; display:none;"></div>
                    <div id="branch-map" style="height: 400px;"></div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <small class="text-muted">
                        {{ __('Click on the map to choose the branch location (latitude & longitude).') }}
                    </small>
                    <button type="button" class="btn btn-primary" id="use-location-btn" data-bs-dismiss="modal">
                        <i class="bi bi-check-circle me-1"></i>{{ __('Use this location') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let branchIndex = {{ max($restaurant->branches->count(), 1) }};
            const branchesWrapper = document.getElementById('branches-wrapper');
            const addBranchBtn = document.getElementById('add-branch');
            const steps = document.querySelectorAll('.wizard-step');
            const stepIndicators = document.querySelectorAll('.wizard-step-indicator');
            const nextStep1Btn = document.getElementById('next-step-1');
            const nextStep2Btn = document.getElementById('next-step-2');
            const prevStep2Btn = document.getElementById('prev-step-2');
            const prevStep3Btn = document.getElementById('prev-step-3');
            const imageInput = document.getElementById('image-input');
            const imagePickerTrigger = document.getElementById('image-picker-trigger');
            const imagePreview = document.getElementById('image-preview');
            const useLocationBtn = document.getElementById('use-location-btn');
            const mapModalEl = document.getElementById('branchLocationModal');
            const searchInput = document.getElementById('branch-location-search');
            const searchBtn = document.getElementById('branch-location-search-btn');
            const searchResultsEl = document.getElementById('branch-location-results');
            let mapModalInstance = null;
            let mapInstance = null;
            let mapMarker = null;
            let selectedLatLng = null;
            let activeBranchIndex = null;
            let currentStep = 1;

            function setStep(step) {
                currentStep = step;
                steps.forEach((el) => {
                    const stepNumber = parseInt(el.dataset.step);
                    el.classList.toggle('d-none', stepNumber !== currentStep);
                });
                stepIndicators.forEach((el) => {
                    const stepNumber = parseInt(el.dataset.step);
                    el.classList.toggle('active', stepNumber === currentStep);
                    el.classList.toggle('completed', stepNumber < currentStep);
                });
            }

            function initMap() {
                if (!mapInstance) {
                    mapInstance = L.map('branch-map').setView([24.7136, 46.6753], 11);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap'
                    }).addTo(mapInstance);

                    mapInstance.on('click', function(e) {
                        selectedLatLng = e.latlng;

                        if (!mapMarker) {
                            mapMarker = L.marker(e.latlng).addTo(mapInstance);
                        } else {
                            mapMarker.setLatLng(e.latlng);
                        }
                    });
                }

                // Ensure map redraws correctly after modal animation
                setTimeout(() => {
                    mapInstance.invalidateSize();
                }, 150);
            }

            if (mapModalEl) {
                mapModalEl.addEventListener('shown.bs.modal', function() {
                    initMap();
                });
            }

            if (nextStep1Btn) {
                nextStep1Btn.addEventListener('click', function() {
                    setStep(2);
                });
            }

            if (nextStep2Btn) {
                nextStep2Btn.addEventListener('click', function() {
                    setStep(3);
                });
            }

            if (prevStep2Btn) {
                prevStep2Btn.addEventListener('click', function() {
                    setStep(1);
                });
            }

            if (prevStep3Btn) {
                prevStep3Btn.addEventListener('click', function() {
                    setStep(2);
                });
            }

            if (imagePickerTrigger && imageInput) {
                imagePickerTrigger.addEventListener('click', function() {
                    imageInput.click();
                });

                imageInput.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file && file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(event) {
                            imagePreview.src = event.target.result;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }

            if (addBranchBtn && branchesWrapper) {
                addBranchBtn.addEventListener('click', function() {
                    const html = `
                    <div class="branch-item border rounded-3 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">
                                <i class="bi bi-signpost-2 me-1"></i>{{ __('Branch') }} #${branchIndex + 1}
                            </h6>
                            <button type="button" class="btn btn-link text-danger p-0 small remove-branch">
                                <i class="bi bi-x-circle me-1"></i>{{ __('Remove') }}
                            </button>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Branch Name (Arabic)') }}</label>
                                <input type="text" name="branches[${branchIndex}][name][ar]" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Branch Name (English)') }}</label>
                                <input type="text" name="branches[${branchIndex}][name][en]" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">{{ __('Phone') }}</label>
                                <input type="text" name="branches[${branchIndex}][phone]" class="form-control" placeholder="{{ __('Optional') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Address') }}</label>
                                <input type="text" name="branches[${branchIndex}][address]" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">{{ __('Latitude') }}</label>
                                <input type="text" name="branches[${branchIndex}][latitude]" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">{{ __('Longitude') }}</label>
                                <input type="text" name="branches[${branchIndex}][longitude]" class="form-control" required>
                            </div>
                            <div class="col-12 mt-2 d-flex justify-content-between align-items-center">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox"
                                        name="branches[${branchIndex}][is_active]" value="1" checked>
                                    <label class="form-check-label">{{ __('Active branch') }}</label>
                                </div>
                                <button type="button"
                                    class="btn btn-sm btn-outline-primary pick-from-map-button"
                                    data-branch-index="${branchIndex}">
                                    <i class="bi bi-geo-alt me-1"></i>{{ __('Pick from map') }}
                                </button>
                            </div>
                        </div>
                    </div>
                    `;

                    branchesWrapper.insertAdjacentHTML('beforeend', html);
                    branchIndex++;
                });

                branchesWrapper.addEventListener('click', function(e) {
                    const removeBtn = e.target.closest('.remove-branch');
                    const pickFromMapBtn = e.target.closest('.pick-from-map-button');

                    if (removeBtn) {
                        const items = branchesWrapper.querySelectorAll('.branch-item');
                        if (items.length > 1) {
                            removeBtn.closest('.branch-item').remove();
                        }
                    }

                    if (pickFromMapBtn) {
                        activeBranchIndex = pickFromMapBtn.dataset.branchIndex;
                        if (!mapModalInstance) {
                            mapModalInstance = new bootstrap.Modal(mapModalEl);
                        }
                        mapModalInstance.show();
                    }
                });
            }

            if (useLocationBtn) {
                useLocationBtn.addEventListener('click', function() {
                    if (!selectedLatLng || activeBranchIndex === null) {
                        return;
                    }

                    const latInput = document.querySelector(
                        `input[name="branches[${activeBranchIndex}][latitude]"]`
                    );
                    const lngInput = document.querySelector(
                        `input[name="branches[${activeBranchIndex}][longitude]"]`
                    );
                    const addressInput = document.querySelector(
                        `input[name="branches[${activeBranchIndex}][address]"]`
                    );

                    const lat = selectedLatLng.lat.toFixed(6);
                    const lng = selectedLatLng.lng.toFixed(6);

                    if (latInput && lngInput) {
                        latInput.value = lat;
                        lngInput.value = lng;
                    }

                    if (addressInput) {
                        console.log(`${lat}, ${lng}`);
                        // Set temporary value while we fetch a nicer formatted address
                        addressInput.value = `${lat}, ${lng}`;

                        const url =
                            `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&addressdetails=1&accept-language=ar`;

                        fetch(url, {
                            headers: {
                                'Accept': 'application/json',
                            },
                        })
                            .then(response => response.ok ? response.json() : null)
                            .then(data => {
                                console.log("data is",data);
                                if (!data) {
                                    return;
                                }

                                const address = data.address || {};
                                const parts = [
                                    address.house_number,
                                    address.road || address.street,
                                    address.suburb,
                                    address.neighbourhood,
                                    address.city || address.town || address.village,
                                    address.state,
                                    address.country,
                                ].filter(Boolean);

                                const formatted = parts.join(', ') || data.display_name;
                                console.log("formatted is",formatted);
                                if (formatted) {
                                    addressInput.value = formatted;
                                }
                            })
                            .catch(() => {
                                // Keep the "lat, lng" fallback if reverse geocoding fails
                            });
                    }
                });
            }

            function performSearch() {
                if (!searchInput || !searchInput.value.trim()) {
                    return;
                }

                const query = encodeURIComponent(searchInput.value.trim());
                const url =
                    `https://nominatim.openstreetmap.org/search?format=jsonv2&q=${query}&limit=5&addressdetails=1&accept-language=ar`;

                fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                    },
                })
                    .then(response => response.ok ? response.json() : [])
                    .then(results => {
                        if (!Array.isArray(results) || results.length === 0) {
                            if (searchResultsEl) {
                                searchResultsEl.style.display = 'none';
                                searchResultsEl.innerHTML = '';
                            }
                            return;
                        }

                        if (searchResultsEl) {
                            const itemsHtml = results.map((place, idx) => {
                                const label = place.display_name || '';
                                const [title, ...rest] = label.split(',');
                                const subtitle = rest.join(', ').trim();

                                return `
                                    <button type="button"
                                        class="list-group-item list-group-item-action branch-location-result"
                                        data-lat="${place.lat}"
                                        data-lon="${place.lon}"
                                        data-label="${label.replace(/"/g, '&quot;')}">
                                        <div class="fw-semibold">${title}</div>
                                        ${subtitle ? `<div class="text-muted extra-small">${subtitle}</div>` : ''}
                                    </button>
                                `;
                            }).join('');

                            searchResultsEl.innerHTML = itemsHtml;
                            searchResultsEl.style.display = 'block';
                        }
                    })
                    .catch(() => {
                        // ignore errors silently
                    });
            }

            if (searchBtn && searchInput) {
                searchBtn.addEventListener('click', function() {
                    performSearch();
                });

                searchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        performSearch();
                    }
                });
            }

            if (searchResultsEl) {
                searchResultsEl.addEventListener('click', function(e) {
                    const item = e.target.closest('.branch-location-result');
                    if (!item || !mapInstance) {
                        return;
                    }

                    const lat = parseFloat(item.dataset.lat);
                    const lon = parseFloat(item.dataset.lon);

                    if (Number.isNaN(lat) || Number.isNaN(lon)) {
                        return;
                    }

                    const newLatLng = L.latLng(lat, lon);
                    selectedLatLng = newLatLng;

                    mapInstance.setView(newLatLng, 16);

                    if (!mapMarker) {
                        mapMarker = L.marker(newLatLng).addTo(mapInstance);
                    } else {
                        mapMarker.setLatLng(newLatLng);
                    }

                    // hide results after choosing one
                    searchResultsEl.style.display = 'none';
                });
            }

            // Initialize first step
            setStep(1);
        });
    </script>
@endpush

