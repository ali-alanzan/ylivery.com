@extends('layouts.auth')

@section('title', 'Verify OTP')
@section('page-title', 'Verify Code')
@section('page-description', 'We\'ve sent a 6-digit verification code to ' . $email . '. Please enter it below.')

@section('content')
    <form method="POST" action="{{ route('dashboard.password.verify.post') }}">
        @csrf

        <input type="hidden" name="email" value="{{ $email }}">

        <div class="mb-3">
            <label for="code" class="form-label">Verification Code</label>
            <input 
                type="text" 
                id="code" 
                name="code" 
                value="{{ old('code') }}"
                required 
                autofocus
                maxlength="6"
                pattern="[0-9]{6}"
                class="form-control text-center @error('code') is-invalid @enderror"
                placeholder="000000"
                style="font-size: 1.5rem; letter-spacing: 0.5rem; font-weight: 600;"
            >
            @error('code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">
                Enter the 6-digit code sent to your email
            </div>
        </div>

        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-primary">
                Verify Code
            </button>
        </div>

        <div class="text-center">
            <a href="{{ route('dashboard.password.request') }}" class="link-primary text-decoration-none d-block mb-2">
                ← Back to forgot password
            </a>
            <a href="{{ route('dashboard.login') }}" class="link-primary text-decoration-none">
                Back to login
            </a>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        // Auto-format code input (numbers only)
        document.getElementById('code').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    </script>
@endpush
