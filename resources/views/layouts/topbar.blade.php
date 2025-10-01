<!-- Top Bar -->
<header class="admin-topbar">
    <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle">
            <i data-lucide="menu"></i>
        </button>
        <div class="breadcrumb">
            @yield('breadcrumb', 'Dashboard')
        </div>
    </div>

    <div class="topbar-right">
        <div class="topbar-actions">
            <a href="{{ route('home') }}" target="_blank" class="btn btn-outline-primary btn-sm">
                <i data-lucide="external-link" class="me-1"></i>
                Lihat Publik
            </a>
        </div>
        
        <div class="user-menu">
            <div class="user-info">
                <div class="user-avatar">
                    <i data-lucide="user"></i>
                </div>
                <div class="user-details">
                    <div class="user-name">{{ Auth::user()->name }}</div>
                    <div class="user-role">Administrator</div>
                </div>
            </div>
            
            <div class="dropdown">
                <button class="dropdown-toggle" data-bs-toggle="dropdown">
                    <i data-lucide="chevron-down"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="{{ route('profile.edit') }}">
                            <i data-lucide="user" class="me-2"></i>
                            Profile
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item">
                                <i data-lucide="log-out" class="me-2"></i>
                                Logout
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>
