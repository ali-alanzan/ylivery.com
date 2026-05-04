@extends('layouts.dashboard')

@section('title', __('Edit Branch'))

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
@endpush

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Edit Branch') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Update branch information for') }} {{ $branch->name }}
            </p>
        </div>
        <a href="{{ route('restaurant.branches.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> {{ __('Back') }}
        </a>
    </div>

    <form action="{{ route('restaurant.branches.update', $branch->id) }}" method="POST">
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

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0">
                <h5 class="card-title mb-1">{{ __('Branch Information') }}</h5>
                <p class="text-muted small mb-0">
                    {{ __('Enter branch details and location coordinates.') }}
                </p>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Branch Name (Arabic)') }}</label>
                        <input type="text" name="name[ar]" class="form-control"
                            value="{{ old('name.ar', $branch->getTranslation('name', 'ar')) }}" required
                            placeholder="{{ __('e.g. فرع الرياض') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Branch Name (English)') }}</label>
                        <input type="text" name="name[en]" class="form-control"
                            value="{{ old('name.en', $branch->getTranslation('name', 'en')) }}" required
                            placeholder="{{ __('e.g. Riyadh Branch') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Phone') }}</label>
                        <input type="text" name="phone" class="form-control"
                            value="{{ old('phone', $branch->phone) }}"
                            placeholder="{{ __('Optional') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Address') }}</label>
                        <input type="text" name="address" class="form-control"
                            value="{{ old('address', $branch->address) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Latitude') }}</label>
                        <input type="text" name="latitude" id="latitude-input" class="form-control"
                            value="{{ old('latitude', $branch->latitude) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Longitude') }}</label>
                        <input type="text" name="longitude" id="longitude-input" class="form-control"
                            value="{{ old('longitude', $branch->longitude) }}" required>
                    </div>
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                    value="1" {{ old('is_active', $branch->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">
                                    {{ __('Active branch') }}
                                </label>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                data-bs-target="#branchLocationModal">
                                <i class="bi bi-geo-alt me-1"></i>{{ __('Pick from map') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-4">
            <a href="{{ route('restaurant.branches.index') }}" class="btn btn-outline-secondary me-2">
                {{ __('Cancel') }}
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i> {{ __('Update') }}
            </button>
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
            let mapInstance = null;
            let mapMarker = null;
            let selectedLatLng = null;
            const mapModalEl = document.getElementById('branchLocationModal');
            const searchInput = document.getElementById('branch-location-search');
            const searchBtn = document.getElementById('branch-location-search-btn');
            const searchResultsEl = document.getElementById('branch-location-results');
            const useLocationBtn = document.getElementById('use-location-btn');
            const latInput = document.getElementById('latitude-input');
            const lngInput = document.getElementById('longitude-input');
            const addressInput = document.querySelector('input[name="address"]');

            // Initialize map with current branch location
            const currentLat = parseFloat(latInput.value) || 24.7136;
            const currentLng = parseFloat(lngInput.value) || 46.6753;

            function initMap() {
                if (!mapInstance) {
                    mapInstance = L.map('branch-map').setView([currentLat, currentLng], 13);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap'
                    }).addTo(mapInstance);

                    // Add marker for current location
                    if (latInput.value && lngInput.value) {
                        mapMarker = L.marker([currentLat, currentLng]).addTo(mapInstance);
                        selectedLatLng = L.latLng(currentLat, currentLng);
                    }

                    mapInstance.on('click', function(e) {
                        selectedLatLng = e.latlng;

                        if (!mapMarker) {
                            mapMarker = L.marker(e.latlng).addTo(mapInstance);
                        } else {
                            mapMarker.setLatLng(e.latlng);
                        }
                    });
                }

                setTimeout(() => {
                    mapInstance.invalidateSize();
                }, 150);
            }

            if (mapModalEl) {
                mapModalEl.addEventListener('shown.bs.modal', function() {
                    initMap();
                });
            }

            if (useLocationBtn) {
                useLocationBtn.addEventListener('click', function() {
                    if (!selectedLatLng) {
                        return;
                    }

                    const lat = selectedLatLng.lat.toFixed(6);
                    const lng = selectedLatLng.lng.toFixed(6);

                    if (latInput && lngInput) {
                        latInput.value = lat;
                        lngInput.value = lng;
                    }

                    if (addressInput) {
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
                                if (formatted) {
                                    addressInput.value = formatted;
                                }
                            })
                            .catch(() => {});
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
                            const itemsHtml = results.map((place) => {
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
                    .catch(() => {});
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

                    searchResultsEl.style.display = 'none';
                });
            }
        });
    </script>
@endpush
