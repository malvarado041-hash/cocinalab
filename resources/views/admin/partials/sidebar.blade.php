<aside id="sidebar" class="w-64 flex flex-col bg-white shadow-lg h-screen fixed inset-y-0 left-0 z-40 sidebar-transition">
    <div class="p-4 flex items-center justify-between">
        <button id="sidebar-toggle" type="button" class="flex items-center gap-3 min-w-0 text-left focus:outline-none" aria-label="Colapsar sidebar">
            <div class="w-10 h-10 bg-primary-500 rounded-xl flex items-center justify-center flex-shrink-0 transition hover:scale-105">
                <i class="fas fa-utensils text-white text-xl"></i>
            </div>
            <div class="sidebar-text truncate">
                <h1 class="text-xl font-bold text-gray-800 truncate">CocinaLab</h1>
                <p class="text-xs text-gray-500 truncate">Admin Panel</p>
            </div>
        </button>
    </div>

<button type="button" id="sidebar-mobile-close" class="min-[1090px]:hidden mx-4 mb-2 btn-secondary" aria-label="Cerrar menú">Cerrar menú</button>
<nav class="p-4 flex-1 min-h-0 overflow-y-auto" id="sidebar-nav">
@if(auth()->user()->isSistemas())
<a class="sidebar-link block px-4 py-3" href="{{ route('admin.sistemas') }}">Sistemas</a>
<a class="sidebar-link block px-4 py-3" href="{{ route('admin.auditoria') }}">Auditoría</a>
@endif
@unless(in_array(auth()->user()->role, ['cocinero', 'almacen', 'mesero', 'cajero', 'capitan'], true))
<a class="sidebar-link block px-4 py-3" href="{{ route('admin.inicio') }}">Mi operación</a>
@endunless
        @php
            $rolActual = auth()->user()->role;
            $esPrivilegiado = auth()->user()->isPrivileged();
            $veComandas = $esPrivilegiado || in_array($rolActual, ['mesero', 'cocinero', 'capitan', 'cajero'], true);
            $veCocina = $esPrivilegiado || in_array($rolActual, ['cocinero', 'capitan'], true);
        @endphp
        <div class="sidebar-section px-3 py-2">
            <h3 class="sidebar-text text-xs font-semibold text-gray-400 uppercase tracking-wider">Navegación</h3>
            <ul class="space-y-1 mt-2" role="navigation" aria-label="Navegación principal">
                @if($esPrivilegiado)
                <li>
                    <a href="{{ route('admin.dashboard') }}" 
                       class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-xl transition-all duration-200 group {{ request()->routeIs('admin.dashboard') ? 'bg-primary-50 text-primary-600' : '' }}"
                       data-tooltip="Dashboard">
                        <i class="fas fa-tachometer-alt sidebar-icon w-6 text-center text-lg"></i>
                        <span class="sidebar-text">Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.users.index') }}" 
                       class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-xl transition-all duration-200 group {{ request()->routeIs('admin.users*') ? 'bg-primary-50 text-primary-600' : '' }}"
                       data-tooltip="Usuarios">
                        <i class="fas fa-users sidebar-icon w-6 text-center text-lg"></i>
                        <span class="sidebar-text">Usuarios</span>
                    </a>
                </li>
                @endif
                @if($esPrivilegiado || $rolActual==='almacen')
                <li>
                    <a href="{{ route('admin.almacen.index') }}"
                        class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-xl transition-all duration-200 group {{ request()->routeIs('admin.almacen*') ? 'bg-primary-50 text-primary-600' : '' }}"
                        data-tooltip="Almacén">
                        <i class="fas fa-boxes sidebar-icon w-6 text-center text-lg"></i>
                        <span class="sidebar-text">Almacén</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.proveedores.index') }}"
                        class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-xl transition-all duration-200 group {{ request()->routeIs('admin.proveedores*') ? 'bg-primary-50 text-primary-600' : '' }}"
                        data-tooltip="Proveedores">
                        <i class="fas fa-truck sidebar-icon w-6 text-center text-lg"></i>
                        <span class="sidebar-text">Proveedores</span>
                    </a>
                </li>
                @endif
                @if($esPrivilegiado)
                <li>
                    <a href="{{ route('admin.recetas.index') }}"
                        class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-xl transition-all duration-200 group {{ request()->routeIs('admin.recetas*') ? 'bg-primary-50 text-primary-600' : '' }}"
                        data-tooltip="Recetas">
                        <i class="fas fa-utensils sidebar-icon w-6 text-center text-lg"></i>
                        <span class="sidebar-text">Recetas</span>
                    </a>
                </li>
                @endif
                @if($esPrivilegiado || in_array($rolActual,['mesero','capitan','cajero']))
                <li><a href="{{ route('admin.mesas.index') }}" class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 rounded-xl hover:bg-gray-50" data-tooltip="Mesas"><i class="fas fa-chair sidebar-icon w-6 text-center"></i><span class="sidebar-text">Mesas</span></a></li>
                @endif
                @if($esPrivilegiado || $rolActual==='cajero')
                <li><a href="{{ route('admin.caja.index') }}" class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 rounded-xl hover:bg-gray-50" data-tooltip="Caja"><i class="fas fa-cash-register sidebar-icon w-6 text-center"></i><span class="sidebar-text">{{ $rolActual === 'cajero' ? 'Caja' : 'Caja y cobros' }}</span></a></li>
                @endif
                @if($veComandas)
                <li>
                    <a href="{{ route('admin.comandas.index') }}"
                        class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-xl transition-all duration-200 group {{ request()->routeIs('admin.comandas*') ? 'bg-primary-50 text-primary-600' : '' }}"
                        data-tooltip="Comandas">
                        <i class="fas fa-receipt sidebar-icon w-6 text-center text-lg"></i>
                        <span class="sidebar-text">Comandas</span>
                    </a>
                </li>
                @endif
                @if($veCocina)
                <li>
                    <a href="{{ route('admin.cocina.index') }}"
                        class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-xl transition-all duration-200 group {{ request()->routeIs('admin.cocina*') ? 'bg-primary-50 text-primary-600' : '' }}"
                        data-tooltip="Cocina">
                        <i class="fas fa-fire-burner sidebar-icon w-6 text-center text-lg"></i>
                        <span class="sidebar-text">Cocina</span>
                    </a>
                </li>
                @endif
                @if(in_array($rolActual, ['cocinero', 'capitan'], true))
                <li>
                    <a href="{{ route('admin.menu.fichas') }}"
                       class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-xl transition-all duration-200 {{ request()->routeIs('admin.menu.fichas') ? 'bg-primary-50 text-primary-600' : '' }}"
                       data-tooltip="{{ $rolActual === 'capitan' ? 'Fichas' : 'Recetario' }}">
                        <i class="fas fa-book-open sidebar-icon w-6 text-center text-lg"></i>
                        <span class="sidebar-text">{{ $rolActual === 'capitan' ? 'Fichas' : 'Recetario' }}</span>
                    </a>
                </li>
                @endif
            </ul>
        </div>

        @if($esPrivilegiado)
        <div class="sidebar-section px-3 py-2">
            <h3 class="sidebar-text text-xs font-semibold text-gray-400 uppercase tracking-wider">Sistema</h3>
            <ul class="space-y-1 mt-2" role="navigation" aria-label="Sistema">
                <li>
                    <a href="{{ route('admin.configuracion.index') }}" class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-xl transition-all duration-200" data-tooltip="Configuración">
                        <i class="fas fa-cog sidebar-icon w-6 text-center text-lg"></i>
                        <span class="sidebar-text">Configuración</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.reportes.inventario') }}"
                       class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 hover:bg-gray-50 hover:text-gray-900 rounded-xl transition-all duration-200 group {{ request()->routeIs('admin.reportes*') ? 'bg-primary-50 text-primary-600' : '' }}"
                       data-tooltip="Reportes">
                        <i class="fas fa-chart-bar sidebar-icon w-6 text-center text-lg"></i>
                        <span class="sidebar-text">Reportes</span>
                    </a>
                </li>
            </ul>
        </div>
        @endif
        @if(in_array($rolActual, ['mesero', 'cajero', 'capitan'], true))
        <div class="sidebar-section px-3 py-2">
            <h3 class="sidebar-text text-xs font-semibold text-gray-400 uppercase">Áreas del restaurante</h3>
            <ul class="space-y-1 mt-2">
                <li><a href="{{ route('admin.salon.index') }}" class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 rounded-xl hover:bg-gray-50" data-tooltip="{{ $rolActual === 'capitan' ? 'Salón' : 'Salón y reservas' }}"><i class="fas fa-layer-group sidebar-icon w-6 text-center"></i><span class="sidebar-text">{{ $rolActual === 'capitan' ? 'Salón' : 'Salón y reservas' }}</span></a></li>
            </ul>
        </div>
        @elseif(!in_array($rolActual, ['cocinero', 'almacen'], true))
        @include('admin.partials.areas')
        @endif
</nav>

    <div class="p-4 border-t sidebar-footer shrink-0">
        <div class="flex items-center gap-3 px-3 py-2">
            <div class="w-9 h-9 bg-gray-100 rounded-full flex items-center justify-center flex-shrink-0">
                <i class="fas fa-user-shield text-gray-600"></i>
            </div>
            <div class="sidebar-user-info flex-1 min-w-0">
                <p class="sidebar-text text-sm font-medium text-gray-800 truncate">{{ Auth::user()->name }}</p>
                <p class="sidebar-text text-xs text-gray-500 capitalize">{{ Auth::user()->role }}</p>
            </div>
        </div>
        <div class="mt-3 space-y-2">
            @if(!in_array(auth()->user()->role, ['almacen', 'cocinero', 'cajero', 'capitan'], true))
            <a href="{{ route('home') }}" class="sidebar-link flex items-center gap-3 px-4 py-2 text-gray-500 hover:text-gray-700 hover:bg-gray-50 rounded-lg transition" data-tooltip="Ver sitio">
                <i class="fas fa-external-link-alt w-5 text-center"></i>
                <span class="sidebar-text">Ver sitio</span>
            </a>
            @endif
            <form action="{{ route('logout') }}" method="POST" class="w-full">
                @csrf
                <button type="submit" class="sidebar-link flex items-center gap-3 px-4 py-2 text-gray-500 hover:text-red-600 hover:bg-red-50 rounded-lg transition w-full" data-tooltip="Cerrar sesión">
                    <i class="fas fa-sign-out-alt w-5 text-center"></i>
                    <span class="sidebar-text">Cerrar sesión</span>
                </button>
            </form>
        </div>
    </div>
</aside>

<!-- Tooltip element for collapsed sidebar -->
<div id="sidebar-tooltip" class="fixed z-50 hidden px-3 py-2 bg-gray-900 text-white text-sm rounded-lg shadow-lg pointer-events-none"></div>

<!-- Overlay solo móvil -->
<div id="sidebar-mobile-overlay" class="fixed inset-0 z-30 hidden bg-gray-900/50 min-[1090px]:hidden"></div>

<style>
    /* ---------- Drawer en móvil (< lg): sidebar fuera de pantalla ---------- */
    @media (max-width: 1089.98px) {
        #sidebar {
            width: 16rem !important;
            transform: translateX(-100%);
            transition: transform 0.3s ease !important;
        }
        html.sidebar-mobile-open #sidebar {
            transform: translateX(0);
        }
        html.sidebar-mobile-open #sidebar-mobile-overlay {
            display: block;
        }
        #main-content,
        #main-content.ml-64,
        #main-content.ml-20 {
            margin-left: 0 !important;
        }
    }


    .sidebar-transition { 
        transition: none; 
    }
    
    #sidebar {
        transition: none;
    }
    
    html.sidebar-collapsed #sidebar,
    #sidebar.w-20 {
        width: 5rem;
    }

    html.sidebar-collapsed #main-content,
    #main-content.ml-20 {
        margin-left: 5rem;
    }

    html.sidebar-collapsed #sidebar .sidebar-text,
    html.sidebar-collapsed #sidebar .sidebar-section h3,
    html.sidebar-collapsed #sidebar .sidebar-user-info,
    html.sidebar-collapsed #sidebar .sidebar-link span,
    #sidebar.w-20 .sidebar-text,
    #sidebar.w-20 .sidebar-section h3,
    #sidebar.w-20 .sidebar-user-info,
    #sidebar.w-20 .sidebar-link span,
    #sidebar.w-20 .sidebar-link::after,
    #sidebar.w-20 .sidebar-link {
        justify-content: center;
        padding-left: 0.75rem;
        padding-right: 0.75rem;
    }

    html.sidebar-collapsed #sidebar .sidebar-text,
    html.sidebar-collapsed #sidebar .sidebar-section h3,
    html.sidebar-collapsed #sidebar .sidebar-user-info,
    html.sidebar-collapsed #sidebar .sidebar-link span,
    #sidebar.w-20 .sidebar-text,
    #sidebar.w-20 .sidebar-section h3,
    #sidebar.w-20 .sidebar-user-info,
    #sidebar.w-20 .sidebar-link span {
        display: none !important;
    }
    
    #sidebar.w-20 .sidebar-icon {
        margin: 0 auto;
    }
    
    #sidebar.w-20 .sidebar-footer > div:first-child {
        justify-content: center;
    }
    
    #sidebar.w-20 .w-9 {
        margin: 0 auto;
    }
    
    .sidebar-link {
        position: relative;
        white-space: nowrap;
    }
    
    .sidebar-icon {
        flex-shrink: 0;
        width: 1.5rem;
    }
    
    .fade-in { 
        animation: fadeIn 0.3s ease-out; 
    }
    
    @keyframes fadeIn { 
        from { opacity: 0; transform: translateY(10px); } 
        to { opacity: 1; transform: translateY(0); } 
    }
    
    /* Tooltip for collapsed sidebar */
    #sidebar-tooltip {
        opacity: 0;
        transform: translateX(-10px);
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    
    #sidebar-tooltip.show {
        opacity: 1;
        transform: translateX(0);
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebar-toggle');
    const mainContent = document.getElementById('main-content');
    const tooltip = document.getElementById('sidebar-tooltip');
    const sidebarLinks = document.querySelectorAll('.sidebar-link');
    const isInitiallyCollapsed = document.documentElement.classList.contains('sidebar-collapsed');
    
    let isCollapsed = isInitiallyCollapsed;
    
    // Toggle sidebar
    if (sidebarToggle && sidebar && mainContent) {
        const applySidebarState = function(collapsed, savePreference) {
            isCollapsed = collapsed;

            sidebar.classList.toggle('w-20', collapsed);
            sidebar.classList.toggle('w-64', !collapsed);
            mainContent.classList.toggle('ml-20', collapsed);
            mainContent.classList.toggle('ml-64', !collapsed);
            document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
            sidebarToggle.setAttribute('aria-label', collapsed ? 'Expandir sidebar' : 'Colapsar sidebar');

            if (savePreference) {
                localStorage.setItem('sidebarCollapsed', collapsed);
            }
        };

        const toggleSidebar = function() {
            applySidebarState(!isCollapsed, true);
        };

        sidebarToggle.addEventListener('click', toggleSidebar);

        applySidebarState(isInitiallyCollapsed, false);
    }
    
    // Tooltip on hover for collapsed sidebar
    sidebarLinks.forEach(function(link) {
        const tooltipText = link.getAttribute('data-tooltip');
        
        link.addEventListener('mouseenter', function(e) {
            if (isCollapsed && tooltipText && tooltip) {
                tooltip.textContent = tooltipText;
                tooltip.classList.add('show');
                
                const rect = link.getBoundingClientRect();
                tooltip.style.left = (rect.right + 8) + 'px';
                tooltip.style.top = (rect.top + rect.height / 2 - tooltip.offsetHeight / 2) + 'px';
            }
        });
        
        link.addEventListener('mouseleave', function() {
            if (tooltip) {
                tooltip.classList.remove('show');
            }
        });
        
        // Handle click on collapsed sidebar - temporarily expand
        link.addEventListener('click', function(e) {
            if (isCollapsed && link.href && !link.href.startsWith('#')) {
                // Allow normal navigation
            }
        });
    });
    
    // Drawer móvil: hamburguesa del header abre/cierra el sidebar.
    const mobileToggle = document.getElementById('sidebar-mobile-toggle');
    const mobileOverlay = document.getElementById('sidebar-mobile-overlay');
    const mqMobile = window.matchMedia('(max-width: 1089.98px)');

    const isMobileOpen = () => document.documentElement.classList.contains('sidebar-mobile-open');
    const openMobile = () => {
        document.documentElement.classList.add('sidebar-mobile-open');
        if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    };
    const closeMobile = () => {
        if (!isMobileOpen()) return;
        document.documentElement.classList.remove('sidebar-mobile-open');
        if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    };

    if (mobileToggle) {
        mobileToggle.addEventListener('click', () => {
            isMobileOpen() ? closeMobile() : openMobile();
        });
    }
    document.getElementById('sidebar-mobile-close')?.addEventListener('click', closeMobile);
    if (mobileOverlay) {
        mobileOverlay.addEventListener('click', closeMobile);
    }

    // Cierra al navegar, con Escape o al pasar a escritorio.
    document.querySelectorAll('#sidebar-nav a[href]:not([href="#"])').forEach(function(link) {
        link.addEventListener('click', () => {
            if (mqMobile.matches) closeMobile();
        });
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeMobile();
    });
    const syncMobile = () => { if (!mqMobile.matches) closeMobile(); };
    if (mqMobile.addEventListener) mqMobile.addEventListener('change', syncMobile);
    else mqMobile.addListener(syncMobile);
});
</script>
