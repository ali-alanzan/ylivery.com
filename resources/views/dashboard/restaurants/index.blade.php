@extends('layouts.dashboard')

@section('title', __('Restaurants'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Restaurants') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Manage all restaurants and their branches in your delivery network.') }}
            </p>
        </div>
        <div class="d-flex gap-2 w-100 w-md-auto">
            <form class="flex-grow-1 d-none d-md-block" role="search">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input type="search" class="form-control border-start-0" placeholder="{{ __('Search by name') }}"
                        aria-label="{{ __('Search') }}">
                </div>
            </form>
            <a href="{{ route('admin.restaurants.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>{{ __('Add Restaurant') }}
            </a>
        </div>
    </div>

    @if ($restaurants->count())
        <div class="row g-3">
            @foreach ($restaurants as $restaurant)
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="card shadow-sm h-100 border-0">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-center mb-3">
                                <div class="flex-shrink-0 me-3" style="min-width: 50px;">
                                    <div class="ratio ratio-1x1 rounded-3 overflow-hidden bg-light">
                                        <img src="{{ $restaurant->image }}" alt="{{ $restaurant->name }}"
                                            class="w-100 h-100 object-fit-cover">
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h5 class="card-title mb-1">{{ $restaurant->name }}</h5>
                                    <div class="d-flex align-items-center gap-2 small text-muted">
                                        <span>
                                            <i class="bi bi-shop me-1"></i>
                                            {{ trans_choice('{0} No branches|{1} :count branch|[2,*] :count branches', $restaurant->branches->count(), ['count' => $restaurant->branches->count()]) }}
                                        </span>
                                    </div>
                                </div>
                                <div class="ms-2">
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
                                </div>
                            </div>

                            <div class="mt-auto pt-2 d-flex justify-content-between align-items-center border-top pt-3">
                                <div class="text-muted small">
                                    <i class="bi bi-clock me-1"></i>
                                    {{ __('Updated') }} {{ $restaurant->updated_at?->diffForHumans() }}
                                </div>
                                <div class="btn-group">
                                    <a href="{{ route('admin.restaurants.show', $restaurant->id) }}"
                                        class="btn btn-sm btn-outline-secondary" title="{{ __('View') }}">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('admin.restaurants.edit', $restaurant->id) }}"
                                        class="btn btn-sm btn-outline-primary" title="{{ __('Edit') }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('admin.restaurants.destroy', $restaurant->id) }}"
                                        method="POST" class="d-inline restaurant-delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                            class="btn btn-sm btn-outline-danger border-start-0 restaurant-delete-btn"
                                            data-name="{{ $restaurant->name }}"
                                            title="{{ __('Delete') }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <div class="mb-3">
                    <i class="bi bi-shop-window fs-1 text-muted"></i>
                </div>
                <h5 class="mb-2">{{ __('No restaurants yet') }}</h5>
                <p class="text-muted mb-3">
                    {{ __('Start by adding your first restaurant to manage branches and orders.') }}
                </p>
                <a href="{{ route('admin.restaurants.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('Add Restaurant') }}
                </a>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const deleteButtons = document.querySelectorAll('.restaurant-delete-btn');

            deleteButtons.forEach((button) => {
                button.addEventListener('click', function(e) {
                    const form = this.closest('form');
                    const name = this.dataset.name || '';

                    Swal.fire({
                        title: '{{ __('Are you sure?') }}',
                        text: name ? '{{ __('You are about to delete restaurant:') }} ' + name : '{{ __('This action cannot be undone.') }}',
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

