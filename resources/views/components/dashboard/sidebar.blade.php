<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo-wrapper">
            <div class="logo d-flex justify-content-center align-items-center">
                <img src="{{ asset('dashboard/images/icon.png') }}" alt="{{ config('app.name') }}" class="logo-img" width="80" height="80">
            </div>
            <button class="sidebar-collapse-btn" id="sidebarCollapseBtn" title="Collapse Sidebar">
                <i class="bi bi-chevron-left"></i>
            </button>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul class="nav-menu">
            @php
                $user = auth()->user();
                $userRole = $user->role ?? 'admin';
            @endphp

            {{-- Dashboard Link (All Roles) --}}
            <li class="nav-item">
                @if ($userRole === 'admin')
                    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-speedometer2 nav-icon"></i>
                        <span class="nav-text">{{ __('Dashboard') }}</span>
                    </a>
                @elseif ($userRole === 'restaurant_manager')
                    <a href="{{ route('restaurant.dashboard') }}" class="nav-link {{ request()->routeIs('restaurant.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-speedometer2 nav-icon"></i>
                        <span class="nav-text">{{ __('Dashboard') }}</span>
                    </a>
                @elseif ($userRole === 'branch_employee')
                    <a href="{{ route('branch.dashboard') }}" class="nav-link {{ request()->routeIs('branch.dashboard') ? 'active' : '' }}">
                        <i class="bi bi-speedometer2 nav-icon"></i>
                        <span class="nav-text">{{ __('Dashboard') }}</span>
                    </a>
                @endif
            </li>

            {{-- Admin Only Menu Items --}}
            @if ($userRole === 'admin')
                <li class="nav-item">
                    <a href="{{ route('admin.restaurants.index') }}" class="nav-link {{ request()->routeIs('admin.restaurants.*') ? 'active' : '' }}">
                        <i class="bi bi-shop nav-icon"></i>
                        <span class="nav-text">{{ __('Restaurants') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.orders.index') }}" class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                        <i class="bi bi-box-seam nav-icon"></i>
                        <span class="nav-text">{{ __('Orders') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.support-tickets.index') }}" class="nav-link {{ request()->routeIs('admin.support-tickets.*') ? 'active' : '' }}">
                        <i class="bi bi-headset nav-icon"></i>
                        <span class="nav-text">{{ __('Support') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.deliveries.index') }}" class="nav-link {{ request()->routeIs('admin.deliveries.*') ? 'active' : '' }}">
                        <i class="bi bi-truck nav-icon"></i>
                        <span class="nav-text">{{ __('Deliveries') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.admins.index') }}" class="nav-link {{ request()->routeIs('admin.admins.*') ? 'active' : '' }}">
                        <i class="bi bi-people nav-icon"></i>
                        <span class="nav-text">{{ __('Admins') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.reports.index') }}" class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-text nav-icon"></i>
                        <span class="nav-text">{{ __('Reports') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.static-pages.index') }}" class="nav-link {{ request()->routeIs('admin.static-pages.*') ? 'active' : '' }}">
                        <i class="bi bi-file-text nav-icon"></i>
                        <span class="nav-text">{{ __('Static Pages') }}</span>
                    </a>
                </li>
            @endif

            {{-- Restaurant Manager Menu Items --}}
            @if ($userRole === 'restaurant_manager')
                <li class="nav-item">
                    <a href="{{ route('restaurant.orders.index') }}" class="nav-link {{ request()->routeIs('restaurant.orders.*') ? 'active' : '' }}">
                        <i class="bi bi-box-seam nav-icon"></i>
                        <span class="nav-text">{{ __('Orders') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('restaurant.branches.index') }}" class="nav-link {{ request()->routeIs('restaurant.branches.*') ? 'active' : '' }}">
                        <i class="bi bi-shop nav-icon"></i>
                        <span class="nav-text">{{ __('Branches') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('restaurant.employees.index') }}" class="nav-link {{ request()->routeIs('restaurant.employees.*') ? 'active' : '' }}">
                        <i class="bi bi-people nav-icon"></i>
                        <span class="nav-text">{{ __('Branch Employees') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('restaurant.reports.index') }}" class="nav-link {{ request()->routeIs('restaurant.reports.*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-text nav-icon"></i>
                        <span class="nav-text">{{ __('Reports') }}</span>
                    </a>
                </li>
            @endif

            {{-- Branch Employee Menu Items --}}
            @if ($userRole === 'branch_employee')
                <li class="nav-item">
                    <a href="{{ route('branch.orders.index') }}" class="nav-link {{ request()->routeIs('branch.orders.*') ? 'active' : '' }}">
                        <i class="bi bi-box-seam nav-icon"></i>
                        <span class="nav-text">{{ __('Orders') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('branch.reports.index') }}" class="nav-link {{ request()->routeIs('branch.reports.*') ? 'active' : '' }}">
                        <i class="bi bi-file-earmark-text nav-icon"></i>
                        <span class="nav-text">{{ __('Reports') }}</span>
                    </a>
                </li>
            @endif

            {{-- Profile Link (All Roles) --}}
            <li class="nav-item">
                <a href="{{ route('dashboard.profile') }}" class="nav-link {{ request()->routeIs('dashboard.profile') ? 'active' : '' }}">
                    <i class="bi bi-person-circle nav-icon"></i>
                    <span class="nav-text">{{ __('Profile') }}</span>
                </a>
            </li>
        </ul>
    </nav>

    {{-- Sidebar Footer with User Type --}}
    <div class="sidebar-footer">
        <div class="sidebar-user-info">
            <div class="sidebar-user-avatar">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <div class="sidebar-user-details">
                <div class="sidebar-user-name">{{ $user->name }}</div>
                <div class="sidebar-user-email fs-6">
                    <small class="text-muted">
                        {{ $user->restaurant?->name  }}
                        {{ $user->branch? $user->branch->restaurant->name . ' - ' . $user->branch->name : '' }}
                    </small>
                </div>
                <div class="sidebar-user-type">
                    @php
                        $roleLabels = [
                            'admin' => __('Admin'),
                            'restaurant_manager' => __('Restaurant Manager'),
                            'branch_employee' => __('Branch Employee'),
                            'delivery' => __('Delivery Driver'),
                        ];
                        $roleLabel = $roleLabels[$userRole] ?? ucfirst($userRole);
                    @endphp
                    <i class="bi bi-person-badge me-1"></i>
                    <span>{{ $roleLabel }}</span>
                </div>
            </div>
        </div>
    </div>
</aside>
