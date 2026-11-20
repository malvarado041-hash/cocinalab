<?php

namespace App\Http\Middleware;

use App\Models\EventoOperacion;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuditarArea
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (! $request->isMethodSafe() && $response->getStatusCode() < 400 && auth()->check()) {
            EventoOperacion::create(['user_id' => auth()->id(), 'accion' => 'area:'.$request->route()->getName(), 'detalle' => json_encode(['metodo' => $request->method(), 'ids' => collect($request->route()->parameters())->map(fn ($v) => $v instanceof Model ? $v->getKey() : $v)->all()])]);
        }

        return $response;
    }
}
