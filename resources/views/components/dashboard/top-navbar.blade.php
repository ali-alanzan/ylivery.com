<!-- Top Navigation -->
<header class="top-navbar">
    <div class="navbar-left">
        <button class="sidebar-toggle" id="sidebarToggle">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <h1 class="page-title">@yield('page-title', 'Dashboard')</h1>
    </div>

    <div class="navbar-right">
        <div class="notifications-toggle me-2">
            @php
                $unreadCount = auth()->user()->unreadNotifications()->count();
            @endphp
            <div class="dropdown">
                <button class="btn btn-link text-decoration-none position-relative" type="button"
                    id="notificationsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-bell fs-5"></i>
                    @if ($unreadCount > 0)
                        <span
                            class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                        </span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end p-0 shadow-sm notifications-dropdown"
                    aria-labelledby="notificationsDropdown" style="min-width: 320px; max-height: 360px; overflow: auto;">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                        <span class="fw-semibold small">{{ __('Notifications') }}</span>
                        @if ($unreadCount > 0)
                            <form method="POST" action="{{ route('dashboard.notifications.read-all') }}">
                                @csrf
                                <button type="submit" class="btn btn-link btn-sm p-0 small">
                                    {{ __('Mark all as read') }}
                                </button>
                            </form>
                        @endif
                    </div>
                    @php
                        $latestNotifications = auth()
                            ->user()
                            ->notifications()
                            ->latest()
                            ->limit(10)
                            ->get();
                    @endphp
                    @if ($latestNotifications->isEmpty())
                        <div class="px-3 py-3 text-center text-muted small">
                            <i class="bi bi-bell-slash mb-2 d-block fs-4"></i>
                            {{ __('No notifications yet') }}
                        </div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach ($latestNotifications as $notification)
                                @php
                                    $data = $notification->data ?? [];
                                    $isUnread = is_null($notification->read_at);
                                @endphp
                                <div
                                    class="list-group-item border-0 border-bottom small {{ $isUnread ? 'bg-light' : '' }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="fw-semibold">
                                                {{ $data['message'] ?? __('New notification') }}
                                            </div>
                                            @if (!empty($data['order_id']))
                                                <div class="text-muted">
                                                    #{{ $data['order_id'] }}
                                                    @if (!empty($data['status']))
                                                        - {{ ucfirst($data['status']) }}
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                        <div class="text-muted text-end" style="white-space: nowrap;">
                                            {{ $notification->created_at?->diffForHumans() }}
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <div class="px-3 py-2 border-top text-center">
                        <a href="{{ route('dashboard.notifications.index') }}" class="btn btn-link btn-sm p-0 small text-decoration-none">
                            {{ __('View all notifications') }}
                        </a>
                    </div>
                    <div class="px-3 py-2 border-top">
                        <button type="button"
                            class="btn btn-link btn-sm p-0 small text-decoration-none w-100 text-start d-none"
                            data-request-notification-permission>
                            <i class="bi bi-display me-1"></i>{{ __('Enable desktop notifications') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="theme-toggle">
            <button type="button" class="theme-btn" id="themeToggleBtn" aria-label="Toggle theme">
                <i class="bi bi-moon-fill theme-icon-dark"></i>
                <i class="bi bi-sun-fill theme-icon-light"></i>
            </button>
        </div>
        <div class="language-toggle">
            <a href="{{ request()->fullUrlWithQuery(['lang' => app()->getLocale() === 'ar' ? 'en' : 'ar']) }}"
               class="lang-btn"
               title="{{ app()->getLocale() === 'ar' ? __('Switch to English') : __('Switch to Arabic') }}">
                <i class="bi bi-globe"></i>
                <span class="lang-code">{{ strtoupper(app()->getLocale()) }}</span>
            </a>
        </div>
        <div class="user-menu">
            <div class="user-info">
                <span class="user-name">{{ Auth::user()->name }}</span>
                <span class="user-role">{{ ucfirst(Auth::user()->role) }}</span>
            </div>
            <div class="user-avatar">
                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
            </div>
            <div class="dropdown-menu">
                <a href="{{ route('dashboard.profile') }}" class="dropdown-item">
                    <i class="bi bi-person"></i> {{ __('Profile') }}
                </a>
                <form method="POST" action="{{ route('dashboard.logout') }}" class="dropdown-item-form">
                    @csrf
                    <button type="submit" class="dropdown-item">
                        <i class="bi bi-box-arrow-right"></i> {{ __('Logout') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
