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
    <x-reverb-client-config />
    @auth
        <meta name="app-user-id" content="{{ auth()->id() }}">
        <meta name="app-name" content="{{ config('app.name') }}">
        <meta name="notification-icon-url" content="{{ asset('dashboard/images/icon.png') }}">
    @endauth
    <title>@yield('title', 'Dashboard') - {{ config('app.name', 'Laravel') }}</title>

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

    <!-- Dashboard Custom CSS -->
    <link href="{{ asset('dashboard/css/dashboard.css') }}" rel="stylesheet">

    <link rel="icon" href="{{ asset('dashboard/images/icon.png') }}" type="image/png">

    @auth
        @vite(['resources/js/dashboard-notifications.js'])
    @endauth

    @stack('styles')
</head>
<body>
    <div class="dashboard-wrapper ">
        @include('components.dashboard.sidebar')

        <!-- Main Content -->
        <div class="main-content">
            @include('components.dashboard.top-navbar')

            <!-- Page Content -->
            <main class="content-area">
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

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="{{ asset('dashboard/js/bootstrap.bundle.js') }}"></script>

    <!-- Layout Scripts: sidebar + theme toggle -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const sidebarCollapseBtn = document.getElementById('sidebarCollapseBtn');
            const dashboardWrapper = document.querySelector('.dashboard-wrapper');
            const sidebarToggle = document.getElementById('sidebarToggle');
            const body = document.body;
            const themeToggleBtn = document.getElementById('themeToggleBtn');

            // Load saved sidebar state from localStorage
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isCollapsed && sidebar && dashboardWrapper) {
                sidebar.classList.add('collapsed');
                dashboardWrapper.classList.add('sidebar-collapsed');
            }

            // Toggle sidebar collapse
            if (sidebarCollapseBtn && sidebar && dashboardWrapper) {
                sidebarCollapseBtn.addEventListener('click', function() {
                    sidebar.classList.toggle('collapsed');
                    dashboardWrapper.classList.toggle('sidebar-collapsed');

                    const isNowCollapsed = sidebar.classList.contains('collapsed');
                    localStorage.setItem('sidebarCollapsed', String(isNowCollapsed));
                });
            }

            // Mobile sidebar toggle
            if (sidebarToggle && sidebar) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                });
            }

            // Theme: load saved preference
            const storedTheme = localStorage.getItem('dashboardTheme');
            if (storedTheme === 'dark') {
                body.classList.add('theme-dark');
            }

            // Theme toggle handler
            if (themeToggleBtn) {
                themeToggleBtn.addEventListener('click', function() {
                    const isDark = body.classList.toggle('theme-dark');
                    localStorage.setItem('dashboardTheme', isDark ? 'dark' : 'light');
                });
            }

            // Initialize Bootstrap dropdowns manually if needed
            const notificationsDropdown = document.getElementById('notificationsDropdown');
            if (notificationsDropdown && typeof bootstrap !== 'undefined') {
                // Ensure Bootstrap dropdown is initialized
                const dropdownElement = notificationsDropdown.closest('.dropdown');
                if (dropdownElement) {
                    new bootstrap.Dropdown(notificationsDropdown);
                }
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
