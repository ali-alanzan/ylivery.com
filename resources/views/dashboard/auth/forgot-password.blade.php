@extends('layouts.auth')

@section('title', 'Forgot Password')
@section('page-title', 'Forgot Password')
@section('page-description', 'Enter your email address and we\'ll send you a verification code to reset your password.')

@section('content')
    <form method="POST" action="{{ route('dashboard.password.email') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input 
                type="email" 
                id="email" 
                name="email" 
                value="{{ old('email') }}"
                required 
                autofocus
                class="form-control @error('email') is-invalid @enderror"
                placeholder="admin@example.com"
            >
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-primary">
                Send Verification Code
            </button>
        </div>

        <div class="text-center">
            <a href="{{ route('dashboard.login') }}" class="link-primary text-decoration-none">
                ← Back to login
            </a>
        </div>
    </form>
@endsection
