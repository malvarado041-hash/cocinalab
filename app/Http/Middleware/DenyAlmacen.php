<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloquea al rol almacen fuera de sus pantallas.
 * Las áreas autorizadas se definen en sus propias rutas. Este middleware
 * protege las pantallas generales y de servicio que excluyen almacén.
 */
class DenyAlmacen
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->isAlmacen()) {
            // Si es petición AJAX/fetch, responde 403 en vez de redirect HTML.
            if ($request->ajax() || $request->wantsJson()) {
                abort(403, 'Esta sección no está disponible para tu rol. Consulta tus áreas en el menú.');
            }

            return redirect()->route('admin.almacen.index')
                ->with('error', 'Esta sección no está disponible para tu rol. Consulta tus áreas en el menú.');
        }

        return $next($request);
    }
}
