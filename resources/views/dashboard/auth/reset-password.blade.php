@extends('layouts.auth')

@section('title', 'Reset Password')
@section('page-title', 'Reset Password')
@section('page-description', 'Enter your new password for ' . $email)

@section('content')
    <form method="POST" action="{{ route('dashboard.password.update') }}">
        @csrf

        <input type="hidden" name="reset_token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">

        <div class="mb-3">
            <label for="password" class="form-label">New Password</label>
            <input 
                type="password" 
                id="password" 
                name="password" 
                required
                minlength="8"
                class="form-control @error('password') is-invalid @enderror"
                placeholder="Enter new password"
            >
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">
                Must be at least 8 characters
            </div>
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Confirm Password</label>
            <input 
                type="password" 
                id="password_confirmation" 
                name="password_confirmation" 
                required
                minlength="8"
                class="form-control @error('password_confirmation') is-invalid @enderror"
                placeholder="Confirm new password"
            >
            @error('password_confirmation')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-primary">
                Reset Password
            </button>
        </div>

        <div class="text-center">
            <a href="{{ route('dashboard.login') }}" class="link-primary text-decoration-none">
                ← Back to login
            </a>
        </div>
    </form>
@endsection
