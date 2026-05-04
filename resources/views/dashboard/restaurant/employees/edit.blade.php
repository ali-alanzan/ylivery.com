@extends('layouts.dashboard')

@section('title', __('Edit Branch Employee'))

@section('content')
    <div
        class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('Edit Branch Employee') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Update employee information and branch assignment.') }}
            </p>
        </div>
        <a href="{{ route('restaurant.employees.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-right"></i> {{ __('Back') }}
        </a>
    </div>

    <form action="{{ route('restaurant.employees.update', $employee->id) }}" method="POST" enctype="multipart/form-data">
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
            <div class="col-12 col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-1">{{ __('Employee Info') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Basic information and branch assignment.') }}
                        </p>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Full Name') }}</label>
                                <input type="text" name="name" class="form-control" required
                                    value="{{ old('name', $employee->name) }}" placeholder="{{ __('e.g. Ahmed Ali') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Phone') }}</label>
                                <input type="text" name="phone" class="form-control" required
                                    value="{{ old('phone', $employee->phone) }}" placeholder="{{ __('e.g. 05xxxxxxxx') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Email') }}</label>
                                <input type="email" name="email" class="form-control" required
                                    value="{{ old('email', $employee->email) }}"
                                    placeholder="{{ __('e.g. employee@example.com') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Password') }}</label>
                                <input type="password" name="password" class="form-control"
                                    placeholder="{{ __('Leave blank to keep current password') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Confirm Password') }}</label>
                                <input type="password" name="password_confirmation" class="form-control"
                                    placeholder="{{ __('Repeat new password') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Branch') }} <span class="text-danger">*</span></label>
                                <select name="restaurant_branch_id" class="form-select" required>
                                    <option value="">{{ __('Choose branch') }}</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}"
                                            {{ old('restaurant_branch_id', $employee->restaurant_branch_id) == $branch->id ? 'selected' : '' }}>
                                            {{ $branch->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="text-muted extra-small mt-1 mb-0">
                                    {{ __('Select the branch this employee will work at.') }}
                                </p>
                            </div>
                            <div class="col-12 d-flex align-items-center gap-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                        value="1" {{ old('is_active', $employee->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_active">
                                        {{ __('Active account') }}
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-transparent border-0 pb-0">
                        <h5 class="card-title mb-1">{{ __('Profile Image') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('Upload a new avatar for this employee (optional).') }}
                        </p>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3">
                            <div class="flex-shrink-0">
                                <div class="ratio ratio-1x1 rounded-circle overflow-hidden bg-light"
                                    style="width: 80px; height: 80px;">
                                    <img id="avatar-preview"
                                        src="{{ $employee->image ? asset('storage/' . $employee->image) : asset('dashboard/images/placeholders/restaurant.jpg') }}"
                                        alt="{{ __('Preview') }}"
                                        class="w-100 h-100 object-fit-cover">
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="avatar-picker-trigger">
                                    <i class="bi bi-camera me-1"></i>{{ __('Choose Image') }}
                                </button>
                                <p class="text-muted extra-small mb-0 mt-1">
                                    {{ __('PNG, JPG up to 2MB.') }}
                                </p>
                                <input type="file" name="image" id="avatar-input" class="d-none" accept="image/*">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-4">
            <a href="{{ route('restaurant.employees.index') }}" class="btn btn-outline-secondary me-2">
                {{ __('Cancel') }}
            </a>
            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-save me-1"></i> {{ __('Save Changes') }}
            </button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const avatarInput = document.getElementById('avatar-input');
            const avatarTrigger = document.getElementById('avatar-picker-trigger');
            const avatarPreview = document.getElementById('avatar-preview');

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
        });
    </script>
@endpush
