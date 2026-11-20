@extends('admin.layout')

@section('title', 'Proveedores dados de baja')

@section('header-title', 'Proveedores dados de baja')

@section('content')
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden fade-in">
    <div class="px-6 py-4">
        <a href="{{ route(auth()->user()->isSistemas() ? 'admin.sistemas' : 'admin.proveedores.index') }}" title="Volver" aria-label="Volver"
           class="w-10 h-10 rounded-xl bg-gray-100 hover:bg-gray-200 inline-flex items-center justify-center transition">
            <i class="fas fa-arrow-left text-gray-600"></i>
        </a>
    </div>
    <div class="overflow-x-auto">
        <div class="table-scroll" role="region" aria-label="Tabla de datos, desliza para ver más columnas" tabindex="0"><table class="w-full min-w-[640px] admin-table">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Proveedor</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Contacto</th>
                    <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Baja</th>
                    <th class="px-6 py-4 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider" sticky-col">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($proveedores as $p)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 font-medium text-gray-800">{{ $p->nombre }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600">{{ $p->telefono ?? $p->email ?? '—' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ \App\Models\Ajuste::fecha($p->deleted_at) }}</td>
                        <td class="px-6 py-4 text-center sticky-col">
                            <div class="flex items-center justify-center gap-2">
                                <form action="{{ route('admin.proveedores.restore', $p->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="btn-primary text-sm px-3 py-1.5"
                                        onclick="return confirm('¿Restaurar {{ $p->nombre }}?')">
                                        <i class="fas fa-undo mr-1"></i> Restaurar
                                    </button>
                                </form>
                                <form action="{{ route('admin.proveedores.forceDestroy', $p->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger text-sm px-3 py-1.5"
                                        onclick="return confirm('¿Eliminar DEFINITIVAMENTE {{ $p->nombre }}?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-16 text-center text-gray-500">No hay proveedores dados de baja</td>
                    </tr>
                @endforelse
            </tbody>
        </table></div>
    </div>
    <div class="px-6 py-4 border-t border-gray-100 flex items-center justify-end gap-4">
        <div class="text-sm text-gray-500">
            Mostrando {{ $proveedores->firstItem() ?? 0 }} a {{ $proveedores->lastItem() ?? 0 }} de {{ $proveedores->total() }} proveedores
        </div>
        <div class="ml-auto">{{ $proveedores->links() }}</div>
    </div>
</div>
@endsection
