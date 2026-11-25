<div class="sidebar-section px-3 py-2"><h3 class="sidebar-text text-xs font-semibold text-gray-400 uppercase">Áreas del restaurante</h3><ul class="space-y-1 mt-2">
@foreach(config('restaurante.areas') as $area)
@if(!in_array(auth()->user()->role, $area['ocultar_menu'] ?? [], true) && \Illuminate\Support\Facades\Route::has($area['ruta']) && (auth()->user()->isPrivileged() || in_array(auth()->user()->role,$area['roles'],true)))
<li><a href="{{ route($area['ruta']) }}" class="sidebar-link flex items-center gap-3 px-4 py-3 text-gray-600 rounded-xl hover:bg-gray-50" data-tooltip="{{ $area['titulo'] }}"><i class="fas fa-layer-group sidebar-icon w-6 text-center"></i><span class="sidebar-text">{{ $area['titulo'] }}</span></a></li>
@endif
@endforeach</ul></div>
