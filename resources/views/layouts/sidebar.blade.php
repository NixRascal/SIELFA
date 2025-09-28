<!-- Sidebar -->
<aside class="admin-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <img src="https://www.unib.ac.id/wp-content/uploads/2021/08/Logo-UNIB-HD-580x580.png" 
                 alt="Logo Universitas Bengkulu" 
                 class="unib-logo">
        </div>
        <div class="sidebar-title">
            <h4>SIEVAL</h4>
            <small>Sistem Evaluasi Fakultas</small>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul class="nav-list">
            <li class="nav-item">
                <a href="{{ route('admin.dashboard') }}" 
                   class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.questionnaires.index') }}" 
                   class="nav-link {{ request()->routeIs('admin.questionnaires.*') ? 'active' : '' }}">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Kuesioner</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.reports.index') }}" 
                   class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                    <i class="fas fa-chart-bar"></i>
                    <span>Laporan</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.bulk-import.index') }}" 
                   class="nav-link {{ request()->routeIs('admin.bulk-import.*') ? 'active' : '' }}">
                    <i class="fas fa-upload"></i>
                    <span>Import Data</span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="user-details">
                <div class="user-name">{{ Auth::user()->name }}</div>
                <div class="user-role">Administrator</div>
            </div>
        </div>
        
        <div class="sidebar-actions">
            <a href="{{ route('profile.edit') }}" class="action-link" title="Profile">
                <i class="fas fa-user"></i>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                @csrf
                <button type="submit" class="action-link" title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </button>
            </form>
        </div>
    </div>
</aside>
