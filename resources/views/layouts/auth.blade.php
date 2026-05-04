<!DOCTYPE html>
@php
    $locale = app()->getLocale();
    $isRtl = \Illuminate\Support\Str::startsWith($locale, 'ar');
    $dir = $isRtl ? 'rtl' : 'ltr';
@endphp
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ config('app.name', 'Laravel') }}</title>

    <link rel="icon" href="{{ asset('dashboard/images/icon.png') }}" type="image/png">

    <!-- Google Fonts - Arabic Modern Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700&family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS -->
    @if ($isRtl)
        <link href="{{ asset('dashboard/css/bootstrap.rtl.css') }}" rel="stylesheet">
    @else
        <link href="{{ asset('dashboard/css/bootstrap.css') }}" rel="stylesheet">
    @endif

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <!-- Auth Custom CSS -->
    <link href="{{ asset('dashboard/css/auth.css') }}" rel="stylesheet">

    @stack('styles')
</head>
<body>
    <div class="auth-container">
        <div class="auth-card @yield('glass-effect', '')">
            <!-- Logo (if provided in content) -->
            @hasSection('logo')
                @yield('logo')
            @endif

            <!-- Header -->
            <div class="auth-header">
                <h1>@yield('page-title', 'Welcome')</h1>
                <p>@yield('page-description', '')</p>
            </div>

            <!-- Messages -->
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <!-- Content -->
            @yield('content')
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="{{ asset('dashboard/js/bootstrap.bundle.js') }}"></script>

    @stack('scripts')
</body>
</html>
