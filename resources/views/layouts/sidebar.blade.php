<!-- Sidebar -->
<aside class="admin-sidebar w-64 bg-white h-screen shadow-md flex flex-col justify-between">
    <div class="p-6">
        <div class="flex items-center gap-3 mb-4">
            <img src="https://www.unib.ac.id/wp-content/uploads/2021/08/Logo-UNIB-HD-580x580.png" alt="Logo Universitas Bengkulu" class="w-10 h-10 object-contain">
            <div>
                <h1 class="text-lg font-bold leading-tight">SIELFA</h1>
                <small class="text-gray-500 leading-tight">Sistem Evaluasi Fakultas</small>
            </div>
        </div>

        <div>
            <hr class="my-2 border-t-2 border-gray-400">
        </div>

        <nav class="space-y-1">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center p-2 rounded {{ request()->routeIs('admin.dashboard') ? 'bg-gray-100 text-gray-900' : 'text-gray-700 hover:bg-gray-100' }}">
                <span class="mr-3">
                    <i data-lucide="gauge" class="h-5 w-5"></i>
                </span>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('admin.questionnaires.index') }}" class="flex items-center p-2 rounded {{ request()->routeIs('admin.questionnaires.*') ? 'bg-gray-100 text-gray-900' : 'text-gray-700 hover:bg-gray-100' }}">
                <span class="mr-3">
                    <i data-lucide="clipboard-list" class="h-5 w-5"></i>
                </span>
                <span>Kuesioner</span>
            </a>

            <a href="{{ route('admin.reports.index') }}" class="flex items-center p-2 rounded {{ request()->routeIs('admin.reports.*') ? 'bg-gray-100 text-gray-900' : 'text-gray-700 hover:bg-gray-100' }}">
                <span class="mr-3">
                    <i data-lucide="bar-chart-3" class="h-5 w-5"></i>
                </span>
                <span>Laporan</span>
            </a>

            <a href="{{ route('admin.admins.index') }}" class="flex items-center p-2 rounded {{ request()->routeIs('admin.admins.*') ? 'bg-gray-100 text-gray-900' : 'text-gray-700 hover:bg-gray-100' }}">
                <span class="mr-3">
                    <i data-lucide="shield" class="h-5 w-5"></i>
                </span>
                <span>Admin</span>
            </a>


        </nav>
    </div>

    <div class="p-4 space-y-2">
        <a href="{{ route('profile.edit') }}" class="w-full flex items-center p-2 rounded {{ request()->routeIs('profile.edit') ? 'bg-gray-100 text-gray-900' : 'text-gray-700 hover:bg-gray-100' }}">
            <span class="mr-3">
                <i data-lucide="user" class="h-5 w-5"></i>
            </span>
            <span>Profil</span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center p-2 rounded text-left text-gray-700 hover:bg-gray-100">
                <span class="mr-3">
                    <i data-lucide="log-out" class="h-5 w-5"></i>
                </span>
                <span>Keluar</span>
            </button>
        </form>
        <div class="text-center text-gray-400 text-sm">
            <p>&copy; {{ date('Y') }} SIELFA</p>
        </div>
    </div>
</aside>
