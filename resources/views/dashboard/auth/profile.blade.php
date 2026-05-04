@extends('layouts.dashboard')

@section('title', __('My Profile'))

@section('content')
    <div
        class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 mb-1">{{ __('My Profile') }}</h1>
            <p class="text-muted mb-0">
                {{ __('Update your personal information and change your password.') }}
            </p>
        </div>
    </div>

    <div class="row g-3">
        {{-- Profile info --}}
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1">{{ __('Account Information') }}</h5>
                        <p class="text-muted small mb-0">
                            {{ __('These details are used across the dashboard.') }}
                        </p>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ route('dashboard.profile.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        @if ($errors->hasBag('profile'))
                            <div class="alert alert-danger small mb-3">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->profile->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Full Name') }}</label>
                                <input type="text" name="name" class="form-control"
                                    value="{{ old('name', $user->name) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Email') }}</label>
                                <input type="email" name="email" class="form-control"
                                    value="{{ old('email', $user->email) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Phone') }}</label>
                                <input type="text" name="phone" class="form-control"
                                    value="{{ old('phone', $user->phone) }}">
                            </div>
                            <div class="col-md-6 d-flex align-items-center gap-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                        value="1" {{ old('is_active', $user->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_active">
                                        {{ __('Active account') }}
                                    </label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_verified" name="is_verified"
                                        value="1" {{ old('is_verified', $user->is_verified) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_verified">
                                        {{ __('Verified') }}
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">{{ __('Profile Image') }}</label>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="flex-shrink-0">
                                        <div class="ratio ratio-1x1 rounded-circle overflow-hidden bg-light"
                                            style="width: 80px; height: 80px;">
                                            <img id="profile-avatar-preview"
                                                src="{{ $user->image  }}"
                                                alt="{{ __('Preview') }}"
                                                class="w-100 h-100 object-fit-cover">
                                        </div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <button type="button" class="btn btn-outline-primary btn-sm"
                                            id="profile-avatar-picker">
                                            <i class="bi bi-camera me-1"></i>{{ __('Choose Image') }}
                                        </button>
                                        <p class="text-muted extra-small mb-0 mt-1">
                                            {{ __('PNG, JPG up to 2MB.') }}
                                        </p>
                                        <input type="file" name="image" id="profile-avatar-input" class="d-none"
                                            accept="image/*">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-1"></i>{{ __('Save Changes') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Password --}}
        <div class="col-12 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent border-0 pb-0">
                    <h5 class="card-title mb-1">{{ __('Change Password') }}</h5>
                    <p class="text-muted small mb-0">
                        {{ __('Use a strong password that you do not use elsewhere.') }}
                    </p>
                </div>
                <div class="card-body">
                    <form action="{{ route('dashboard.profile.password.update') }}" method="POST">
                        @csrf
                        @method('PUT')

                        @if ($errors->hasBag('password'))
                            <div class="alert alert-danger small mb-3">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->password->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label class="form-label">{{ __('Current Password') }}</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('New Password') }}</label>
                            <input type="password" name="password" class="form-control" required
                                placeholder="{{ __('Minimum 8 characters') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Confirm New Password') }}</label>
                            <input type="password" name="password_confirmation" class="form-control" required>
                        </div>

                        <div class="d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-outline-primary px-4">
                                <i class="bi bi-shield-lock me-1"></i>{{ __('Update Password') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById('profile-avatar-input');
            const trigger = document.getElementById('profile-avatar-picker');
            const preview = document.getElementById('profile-avatar-preview');

            if (trigger && input) {
                trigger.addEventListener('click', function() {
                    input.click();
                });

                input.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    if (file && file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(event) {
                            preview.src = event.target.result;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }
        });
    </script>
@endpush

