<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        
        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        
        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        
        <!-- Custom Admin CSS -->
        <link rel="stylesheet" href="{{ asset('css/admin.css') }}">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        
        @stack('styles')
    </head>
    <body class="font-sans antialiased">
        <div class="admin-container">
            @include('layouts.sidebar')
            <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

            <!-- Main Content Area -->
            <div class="main-content">
                <button id="sidebarToggle" class="sidebar-toggle" aria-label="Toggle sidebar">
                    <i data-lucide="menu"></i>
                </button>
                <!-- Page Content -->
                <main class="admin-main">
                    @yield('content')
                </main>
            </div>
        </div>
        
        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        
        <!-- Custom Admin JS -->
        <script src="{{ asset('js/admin.js') }}"></script>
        
        <!-- Lucide Icons -->
        <script src="https://unpkg.com/lucide@latest"></script>
        <script>
            window.addEventListener('load', function() {
                if (window.lucide && typeof lucide.createIcons === 'function') {
                    lucide.createIcons();
                }
            });
            // Mobile sidebar toggle
            document.addEventListener('DOMContentLoaded', function() {
                var toggle = document.getElementById('sidebarToggle');
                var sidebar = document.querySelector('.admin-sidebar');
                var backdrop = document.getElementById('sidebarBackdrop');
                function toggleSidebar(forceShow) {
                    var willShow = typeof forceShow === 'boolean' ? forceShow : !sidebar.classList.contains('show');
                    if (willShow) {
                        sidebar.classList.add('show');
                        if (backdrop) backdrop.classList.add('show');
                        document.body.style.overflow = 'hidden';
                    } else {
                        sidebar.classList.remove('show');
                        if (backdrop) backdrop.classList.remove('show');
                        document.body.style.overflow = '';
                    }
                }
                if (toggle && sidebar) {
                    toggle.addEventListener('click', function() { toggleSidebar(); });
                }
                if (backdrop) {
                    backdrop.addEventListener('click', function() { toggleSidebar(false); });
                }
            });
        </script>
        
        @stack('scripts')
    </body>
</html>
