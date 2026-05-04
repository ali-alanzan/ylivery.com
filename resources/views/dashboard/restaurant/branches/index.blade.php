@extends('layouts.dashboard')

@section('title', __('Branches'))

@section('content')
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Branches') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Manage all branches for') }} {{ $restaurant->name }}
            </p>
        </div>
        <div class="d-flex gap-2 w-100 w-md-auto">
            <a href="{{ route('restaurant.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-right"></i> {{ __('Back') }}
            </a>
            <a href="{{ route('restaurant.branches.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>{{ __('Add Branch') }}
            </a>
        </div>
    </div>

    @if ($branches->count())
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Phone') }}</th>
                                <th>{{ __('Address') }}</th>
                                <th class="text-nowrap">{{ __('Location') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($branches as $branch)
                                <tr>
                                    <td>{{ $branch->id }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $branch->name }}</div>
                                    </td>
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
                                            <span class="badge bg-success-subtle text-success">{{ __('Active') }}</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">{{ __('Inactive') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group">
                                            <a href="{{ route('restaurant.branches.show', $branch->id) }}"
                                                class="btn btn-sm btn-outline-secondary" title="{{ __('View') }}">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="{{ route('restaurant.branches.edit', $branch->id) }}"
                                                class="btn btn-sm btn-outline-primary" title="{{ __('Edit') }}">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('restaurant.branches.destroy', $branch->id) }}"
                                                method="POST" class="d-inline branch-delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-danger border-start-0 branch-delete-btn"
                                                    data-name="{{ $branch->name }}"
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
                    <i class="bi bi-signpost-2 fs-1 text-muted"></i>
                </div>
                <h5 class="mb-2">{{ __('No branches yet') }}</h5>
                <p class="text-muted mb-3">
                    {{ __('Start by adding your first branch for') }} {{ $restaurant->name }}
                </p>
                <a href="{{ route('restaurant.branches.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('Add Branch') }}
                </a>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const deleteButtons = document.querySelectorAll('.branch-delete-btn');

            deleteButtons.forEach((button) => {
                button.addEventListener('click', function() {
                    const form = this.closest('form');
                    const name = this.dataset.name || '';

                    Swal.fire({
                        title: '{{ __('Are you sure?') }}',
                        text: name ? '{{ __('You are about to delete branch:') }} ' + name : '{{ __('This action cannot be undone.') }}',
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
