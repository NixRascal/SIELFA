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
        
        <!-- Custom Login CSS -->
        <link rel="stylesheet" href="{{ asset('css/login.css') }}">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="login-container">
            <!-- Left Side - Login Form -->
            <div class="login-left">
                <div class="university-logo">
                    <i class="fas fa-star"></i>
                </div>
                <h1 class="university-name">UNIVERSITAS BENGKULU</h1>
                <p class="login-instruction">
                    Perhatian! Login Sistem Evaluasi (SIEVAL) dengan menggunakan username dan password <span class="portal-academic">Portal Akademik</span>
                </p>
                
                <div class="login-form">
                    {{ $slot }}
                </div>
            </div>
            
            <!-- Right Side - Illustration -->
            <div class="login-right">
                <div class="pattern-bg"></div>
                <div class="moon-icon">
                    <i class="fas fa-moon"></i>
                </div>
                
                <div class="illustration-container">
                    <!-- People Illustration -->
                    <div class="people-illustration">
                        <div class="person person-1">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="person person-2">
                            <i class="fas fa-user-female"></i>
                        </div>
                        <div class="person person-3">
                            <i class="fas fa-user-female"></i>
                        </div>
                    </div>
                    
                    <!-- UI Elements -->
                    <div class="ui-elements">
                        <div class="ui-element ui-element-1">
                            <i class="fas fa-globe"></i>
                        </div>
                        <div class="ui-element ui-element-2">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="ui-element ui-element-3">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="ui-element ui-element-4">
                            <i class="fas fa-comment"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        
        <!-- Custom Login JS -->
        <script src="{{ asset('js/login.js') }}"></script>
    </body>
</html>
