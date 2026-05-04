@extends('layouts.auth')

@section('title', 'Login')
@section('page-title', 'Welcome back')
@section('page-description', 'Sign in to continue to your dashboard')
@section('glass-effect', 'glass-effect')

@section('logo')
    <!-- Logo and App Name -->
    <div class="auth-logo">
        {{-- <div class="auth-logo-icon">
            <i class="bi bi-airplane-fill"></i>
        </div> --}}
        <img src="{{ asset('dashboard/images/icon.png') }}" alt="" class="auth-logo-img" width="25" height="25">
        <div class="auth-logo-name">{{ config('app.name', 'Fast Flier') }}</div>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('dashboard.login.post') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                class="form-control @error('email') is-invalid @enderror"
                placeholder="you@example.com"
            >
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                required
                class="form-control @error('password') is-invalid @enderror"
                placeholder="••••••••"
            >
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3 d-flex justify-content-between align-items-center">
            <div class="form-check">
                <input
                    type="checkbox"
                    name="remember"
                    id="remember"
                    class="form-check-input"
                >
                <label class="form-check-label" for="remember">
                    Remember me
                </label>
            </div>
            <a href="{{ route('dashboard.password.request') }}" class="link-primary text-decoration-none">
                Forgot password?
            </a>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary">
                Log in
            </button>
        </div>
    </form>
@endsection
