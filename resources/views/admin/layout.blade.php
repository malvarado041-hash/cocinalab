<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - Panel Admin CocinaLab</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#fef7ee',
                            100: '#fdedd6',
                            200: '#fad9ad',
                            300: '#f6bd7a',
                            400: '#f19945',
                            500: '#ed7d1e',
                            600: '#de6319',
                            700: '#b84a14',
                            800: '#933c15',
                            900: '#773215',
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/admin-dark.css') }}?v=3">
    <script>
        // Pre-pintado: aplica 'dark' antes del primer render para evitar parpadeo.
        (function() {
            try {
                var theme = localStorage.getItem('theme');
                if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
                if (localStorage.getItem('sidebarCollapsed') === 'true') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (error) {
                // Ignore storage access errors.
            }
        })();
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        * { font-family: 'Inter', sans-serif; }
        .fade-in { animation: fadeIn 0.3s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v=1">
</head>
<body class="admin-shell bg-gray-50 h-screen overflow-hidden">
    <div class="flex h-full">
        @include('admin.partials.sidebar')

        <div id="main-content" class="flex-1 flex flex-col min-w-0 ml-64 h-full">
            @include('admin.partials.header')

            <main class="flex-1 p-4 sm:p-6 lg:p-8 min-w-0 overflow-y-auto overflow-x-hidden">
                @if (session('success'))
                    <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg flex items-center gap-3 fade-in" role="alert">
                        <i class="fas fa-check-circle text-green-500 text-xl"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg flex items-center gap-3 fade-in" role="alert">
                        <i class="fas fa-exclamation-circle text-red-500 text-xl"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->any())
                <div role="alert" class="bg-red-50 border border-red-200 text-red-800 rounded-xl p-4 mb-4"><strong>No se pudo guardar:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                @if(\App\Models\Ajuste::valor('demo_activo') === '1')
                    <div class="mb-4 p-3 border border-amber-500 rounded-lg font-semibold" role="note">ENTORNO DEMO · Datos ficticios de prueba. Los precios, cantidades y rangos de ejemplo no deben usarse para operar un restaurante real.</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <script src="{{ asset('js/theme.js') }}?v=2"></script>
    <script src="{{ asset('js/password-toggle.js') }}?v=1"></script>
    @stack('scripts')
<script src="{{ asset('js/mobile-navigation.js') }}?v=1"></script>
</body>
</html>