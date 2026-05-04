@extends('layouts.dashboard')

@section('title', __('Admins'))

@section('content')
    <div
        class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Admins') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Manage admin accounts with access to the dashboard.') }}
            </p>
        </div>
        <a href="{{ route('admin.admins.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>{{ __('Add Admin') }}
        </a>
    </div>

    @if ($admins->count())
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Email') }}</th>
                                <th>{{ __('Phone') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Created At') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($admins as $admin)
                                <tr>
                                    <td>{{ $admin->id }}</td>
                                    <td class="fw-semibold">{{ $admin->name }}</td>
                                    <td>{{ $admin->email }}</td>
                                    <td>{{ $admin->phone }}</td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            @if ($admin->is_active)
                                                <span class="badge rounded-pill bg-success-subtle text-success">
                                                    {{ __('Active') }}
                                                </span>
                                            @else
                                                <span class="badge rounded-pill bg-secondary-subtle text-secondary">
                                                    {{ __('Inactive') }}
                                                </span>
                                            @endif
                                            @if ($admin->is_verified)
                                                <span class="badge rounded-pill bg-primary-subtle text-primary extra-small">
                                                    <i class="bi bi-patch-check-fill me-1"></i>{{ __('Verified') }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-end text-muted extra-small">
                                        {{ $admin->created_at?->format('Y-m-d H:i') }}
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group">
                                            <a href="{{ route('admin.admins.edit', $admin->id) }}"
                                                class="btn btn-sm btn-outline-primary" title="{{ __('Edit') }}">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form action="{{ route('admin.admins.destroy', $admin->id) }}" method="POST"
                                                class="d-inline admin-delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-danger border-start-0 admin-delete-btn"
                                                    data-name="{{ $admin->name }}" title="{{ __('Delete') }}">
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
            <div class="card-footer bg-transparent border-0 pt-3">
                <div class="d-flex justify-content-between align-items-center flex-column flex-md-row gap-2">
                    <div class="text-muted extra-small">
                        {{ __('Showing :from-:to of :total admins', ['from' => $admins->firstItem(), 'to' => $admins->lastItem(), 'total' => $admins->total()]) }}
                    </div>
                    <div>
                        {{ $admins->links() }}
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <div class="mb-3">
                    <i class="bi bi-people fs-1 text-muted"></i>
                </div>
                <h5 class="mb-2">{{ __('No admins yet') }}</h5>
                <p class="text-muted mb-3">
                    {{ __('Add your first admin to start managing the dashboard access.') }}
                </p>
                <a href="{{ route('admin.admins.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>{{ __('Add Admin') }}
                </a>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const deleteButtons = document.querySelectorAll('.admin-delete-btn');

            deleteButtons.forEach((button) => {
                button.addEventListener('click', function() {
                    const form = this.closest('form');
                    const name = this.dataset.name || '';

                    Swal.fire({
                        title: '{{ __('Are you sure?') }}',
                        text: name ? '{{ __('You are about to delete admin:') }} ' + name :
                            '{{ __('This action cannot be undone.') }}',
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

