<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\Cobro;
use App\Models\Comanda;
use App\Models\ComandaItem;
use App\Models\EventoOperacion;
use App\Models\Mesa;
use App\Models\MovimientoInventario;
use App\Models\Receta;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Cuentas del restaurante (cada cuenta es una "mesa", incluidas las de llevar).
 * Mesero, cajero, capitán, admin y sistemas operan; cocinero solo consulta
 * (cobro en Fase 2, cocina en el KDS). Solo sistemas restaura y elimina.
 */
class ComandaController extends Controller
{
    /** Roles que pueden operar comandas (crear, editar, cambiar estados). */
    private function puedeOperar(): bool
    {
        $u = Auth::user();

        return $u->isPrivileged() || $u->hasRole('mesero') || $u->hasRole('cajero') || $u->hasRole('capitan');
    }

    private function exigirOperar(): void
    {
        if (! $this->puedeOperar()) {
            abort(403, 'No tienes permisos para operar comandas.');
        }
    }

    public function index(Request $request)
    {
        $request->validate([
            'estado' => ['nullable', Rule::in(array_keys(Comanda::ESTADOS))],
            'tipo' => ['nullable', Rule::in(array_keys(Comanda::TIPOS))],
            'q' => ['nullable', 'string', 'max:100'],
            'fecha' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $zona = Ajuste::valor('zona_horaria', 'America/Tijuana');
        $fecha = array_key_exists('fecha', $request->query())
            ? $request->string('fecha')->toString()
            : Ajuste::hoy();

        $query = Comanda::query()
            ->with(['mesero', 'items'])
            ->withCount('items')
            ->porEstado($request->estado);

        if ($fecha !== '') {
            $inicio = Carbon::parse($fecha, $zona)->startOfDay();
            $fin = $inicio->copy()->addDay();
            $query->where('created_at', '>=', $inicio->copy()->utc())
                ->where('created_at', '<', $fin->copy()->utc());
        }

        // El mesero solo ve sus propias cuentas.
        if (Auth::user()->hasRole('mesero')) {
            $query->where('mesero_id', Auth::id());
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        if ($request->filled('q')) {
            $query->where('mesa', 'like', '%'.$request->q.'%');
        }

        $comandas = $query->orderByRaw("FIELD(estado, 'abierta', 'en_cocina', 'lista', 'servida', 'cancelada')")
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->appends(['fecha' => $fecha]);

        return view('admin.comandas.index', [
            'comandas' => $comandas,
            'estados' => Comanda::ESTADOS,
            'tipos' => Comanda::TIPOS,
            'filtros' => $request->only(['estado', 'tipo', 'q']) + ['fecha' => $fecha],
            'zona' => $zona,
            'puedeOperar' => $this->puedeOperar(),
        ]);
    }

    public function show(Comanda $comanda)
    {
        $this->exigirVer($comanda);

        $comanda->load(['mesero', 'items.receta']);

        return view('admin.comandas.show', [
            'comanda' => $comanda,
            'puedeOperar' => $this->puedeOperar(),
        ]);
    }

    public function create()
    {
        $this->exigirOperar();

        return view('admin.comandas.create', [
            'tipos' => Comanda::TIPOS,
            'platillos' => $this->platillos(),
        ]);
    }

    public function store(Request $request)
    {
        $this->exigirOperar();

        $data = $this->validated($request);

        $comanda = DB::transaction(function () use ($data) {
            if (! empty($data['mesa_id'])) {
                $mesa = Mesa::lockForUpdate()->where('activa', true)->findOrFail($data['mesa_id']);
                abort_if(Comanda::where('mesa_id', $mesa->id)->whereNull('cerrada_at')->where('estado', '!=', 'cancelada')->exists(), 422, 'La mesa está ocupada.');
                abort_if(($data['comensales'] ?? 1) > $mesa->capacidad, 422, 'Se excede la capacidad de la mesa.');
                abort_unless($data['tipo'] === 'mesa', 422, 'Una cuenta para llevar no puede ocupar una mesa.');
                abort_if($mesa->servicio === 'limpieza', 422, 'La mesa está pendiente de limpieza.');
                abort_if(DB::table('reservas')->where('mesa_id',$mesa->id)->where('estado','confirmada')->where('inicio','<=',now())->where('fin','>',now())->exists(),422,'La mesa está reservada.');
                $data['mesa'] = $mesa->nombre;
            }
            $comanda = Comanda::create([
                'mesa' => $data['mesa'] ?? 'Cuenta',
                'mesa_id' => $data['mesa_id'] ?? null,
                'comensales' => $data['comensales'] ?? 1,
                'tipo' => $data['tipo'],
                'mesero_id' => Auth::id(),
                'notas' => $data['notas'] ?? null,
            ]);

            $this->sincronizarItems($comanda, $data['items']);

            return $comanda;
        });

        return redirect()->route('admin.comandas.show', $comanda)
            ->with('success', 'Cuenta abierta correctamente.');
    }

    public function edit(Comanda $comanda)
    {
        $this->exigirVer($comanda);
        $this->exigirOperar();
        $this->exigirEditable($comanda);

        return view('admin.comandas.edit', [
            'comanda' => $comanda,
            'tipos' => Comanda::TIPOS,
        ]);
    }

    public function update(Request $request, Comanda $comanda)
    {
        $this->exigirVer($comanda);
        $this->exigirOperar();
        $this->exigirEditable($comanda);

        $data = $request->validate([
            'mesa_id' => ['nullable', 'integer', 'exists:mesas,id'],
            'comensales' => ['required', 'integer', 'min:1', 'max:100'],
            'mesa' => ['required_without:mesa_id', 'nullable', 'string', 'max:100'],
            'tipo' => ['required', Rule::in(array_keys(Comanda::TIPOS))],
            'notas' => ['nullable', 'string', 'max:500'],
        ]);

        $this->conCuentaBloqueada($comanda, function ($cuenta) use ($data) {
            $this->exigirEditable($cuenta);
            unset($data['mesa_id']);
            if ($cuenta->mesa_id) {
                $data['mesa'] = $cuenta->mesa;
                $data['tipo'] = 'mesa';
            }
            $cuenta->update($data);
        });

        return redirect()->route('admin.comandas.show', $comanda)
            ->with('success', 'Cuenta actualizada correctamente.');
    }

    /** Agrega un platillo a una cuenta abierta. */
    public function addItem(Request $request, Comanda $comanda)
    {
        $this->exigirVer($comanda);
        $this->exigirOperar();

        if (! $comanda->admiteCambios()) {
            abort(422, 'La cuenta está cerrada o cancelada.');
        }

        $data = $request->validate([
            'receta_id' => ['required', 'exists:recetas,id'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:99'],
            'notas' => ['nullable', 'string', 'max:255'],
            'comensal' => ['nullable','integer','min:1','max:100'],
            'extra_id'=>['nullable','exists:recetas,id'],
        ]);

        $receta = Receta::findOrFail($data['receta_id']);
        $this->exigirConPrecio($receta);

        $extra=!empty($data['extra_id']) ? Receta::where('es_extra',true)->findOrFail($data['extra_id']) : null;
        if($extra) abort_unless($extra->precio_platillo!==null,422,'Extra sin precio.');
        $this->conCuentaBloqueada($comanda, function ($comanda) use ($receta, $data, $extra) {
            abort_unless($comanda->admiteCambios(), 422, 'La cuenta está cerrada.');
            $comanda->items()->create([
                'receta_id' => $receta->id, 'estacion'=>$receta->estacion,
                'cantidad' => $data['cantidad'],
                'precio_unitario' => $receta->precio_platillo + ($extra?->precio_platillo ?? 0), 'extra_receta_id'=>$extra?->id,'extra_nombre'=>$extra?->Nombre,
                'notas' => $data['notas'] ?? null, 'comensal'=>$data['comensal'] ?? 1,
            ]);
            $comanda->actualizarEstadoDesdeItems();

        });

        return back()->with('success', 'Platillo agregado a la cuenta.');
    }

    /** Quita un platillo pendiente de una cuenta abierta. */
    public function removeItem(Comanda $comanda, ComandaItem $item)
    {
        $this->exigirVer($comanda);
        $this->exigirOperar();

        if ($item->comanda_id !== $comanda->id) {
            abort(404);
        }

        if (! $comanda->esAbierta() || $item->estado !== 'pendiente') {
            abort(422, 'Solo se pueden quitar platillos pendientes de una cuenta abierta.');
        }

        $this->conCuentaBloqueada($comanda, function ($cuenta) use ($item) {
            $item = $cuenta->items()->lockForUpdate()->findOrFail($item->id);
            abort_unless($cuenta->esAbierta() && $item->estado === 'pendiente', 422, 'El platillo ya está en preparación.');
            $item->delete();
            if($cuenta->descuento>0) $cuenta->update(['descuento'=>0,'descuento_motivo'=>'Requiere autorización tras quitar platillos']);
        });

        return back()->with('success', 'Platillo quitado de la cuenta.');
    }

    /** Abierta → en cocina (requiere al menos un platillo). */
    public function enviarCocina(Comanda $comanda)
    {
        $this->exigirVer($comanda);
        $this->exigirOperar();

        DB::transaction(function () use ($comanda) {
            $cuenta = Comanda::lockForUpdate()->findOrFail($comanda->id);
            $this->exigirVer($cuenta);
            abort_unless($cuenta->admiteCambios(),422,'Cuenta cerrada o cancelada.');
            $pendientes = $cuenta->items()->where('estado','pendiente')->whereNull('enviada_at');
            abort_unless((clone $pendientes)->exists(),422,'No hay platillos nuevos para enviar.');
            $pendientes->update(['enviada_at'=>now()]);
            $cuenta->estado='en_cocina'; $cuenta->enviada_at=now(); $cuenta->save();
            EventoOperacion::create(['user_id'=>Auth::id(),'comanda_id'=>$cuenta->id,'accion'=>'enviada_cocina']);
        });

        return back()->with('success', 'Cuenta enviada a cocina.');
    }

    /** Lista → servida (marca sus platillos listos como servidos). */
    public function marcarServida(Comanda $comanda)
    {
        $this->exigirVer($comanda);
        $this->exigirOperar();

        if ($comanda->estado !== 'lista') {
            abort(422, 'Solo se puede servir una cuenta que esté lista.');
        }

        DB::transaction(function () use ($comanda) {
            $comanda = Comanda::lockForUpdate()->findOrFail($comanda->id);
            abort_unless($comanda->estado === 'lista', 422);
            $this->exigirVer($comanda);
            EventoOperacion::create(['user_id' => Auth::id(), 'comanda_id' => $comanda->id, 'accion' => 'servida']);
            $comanda->items()->where('estado', 'listo')->update(['estado' => 'servido']);
            $comanda->estado = 'servida';
            $comanda->save();
        });

        return back()->with('success', 'Cuenta marcada como servida.');
    }

    /** Cancela la cuenta y sus platillos activos. */
    public function cancelar(Comanda $comanda)
    {
        $this->exigirVer($comanda);
        $this->exigirOperar();

        if (in_array($comanda->estado, ['servida', 'cancelada'], true)) {
            abort(422, 'Esta cuenta ya no se puede cancelar.');
        }

        DB::transaction(function () use ($comanda) {
            $comanda = Comanda::lockForUpdate()->findOrFail($comanda->id);
            abort_if(in_array($comanda->estado, ['servida', 'cancelada']), 422);
            $this->exigirVer($comanda);
            foreach ($comanda->items()->whereNotNull('consumido_at')->get() as $item) {
                MovimientoInventario::where('comanda_item_id', $item->id)->update(['tipo' => 'merma', 'motivo' => 'Cancelación de platillo preparado']);
            }
            EventoOperacion::create(['user_id' => Auth::id(), 'comanda_id' => $comanda->id, 'accion' => 'cancelada']);
            $comanda->items()->whereNotIn('estado', ['servido', 'cancelado'])
                ->update(['estado' => 'cancelado']);
            $comanda->cargo_envio = 0;
            $comanda->descuento = 0;
            $comanda->estado = 'cancelada';
            $comanda->save();
        });

        return redirect()->route('admin.comandas.index')
            ->with('success', 'Cuenta cancelada correctamente.');
    }

    public function destroy(Comanda $comanda)
    {
        $this->exigirVer($comanda);
        $u = Auth::user();
        if (! $u->isPrivileged() && ! $u->hasRole('capitan')) {
            abort(403, 'Solo capitán, admin o sistemas pueden eliminar cuentas.');
        }

        abort_unless(in_array($comanda->estado, ['servida', 'cancelada']), 422, 'Cancela o termina la cuenta antes de darla de baja.');
        $comanda->delete();

        return redirect()->route('admin.comandas.index')
            ->with('success', 'Cuenta dada de baja correctamente.');
    }

    public function unir(Request $request, Comanda $comanda)
    {
        $this->exigirOperar();
        $this->exigirVer($comanda);
        $d = $request->validate(['destino_id' => 'required|integer|exists:comandas,id']);
        abort_if($comanda->id == (int) $d['destino_id'], 422);
        DB::transaction(function () use ($comanda, $d) {
            $cuentas = Comanda::whereIn('id', [$comanda->id, $d['destino_id']])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $origen = $cuentas[$comanda->id];
            $destino = $cuentas[$d['destino_id']];
            $this->exigirVer($destino);
            abort_unless($origen->esAbierta() && $destino->esAbierta() && ! $origen->cerrada_at && ! $destino->cerrada_at, 422, 'Solo se unen cuentas abiertas.');
            $origen->items()->update(['comanda_id' => $destino->id]);
            $destino->comensales += $origen->comensales;
            $destino->descuento = round($destino->descuento+$origen->descuento,2);
            $destino->save();
            $origen->update(['estado' => 'cancelada', 'cerrada_at' => now()]);
            EventoOperacion::create(['user_id' => Auth::id(), 'comanda_id' => $destino->id, 'accion' => 'cuentas_unidas', 'detalle' => (string) $origen->id]);
        });

        return redirect()->route('admin.comandas.show', $d['destino_id'])->with('success', 'Cuentas unidas.');
    }

    public function dividir(Request $request, Comanda $comanda)
    {
        $this->exigirOperar();
        $this->exigirVer($comanda);
        $d = $request->validate(['item_id' => 'required|integer', 'cantidad' => 'required|integer|min:1|max:99']);
        $nueva = DB::transaction(function () use ($comanda, $d) {
            $c = Comanda::lockForUpdate()->findOrFail($comanda->id);
            abort_unless($c->esAbierta() && ! $c->cerrada_at, 422, 'Solo se dividen cuentas abiertas.');
            $item = $c->items()->lockForUpdate()->findOrFail($d['item_id']);
            abort_unless($item->estado === 'pendiente' && $d['cantidad'] <= $item->cantidad, 422);
            abort_if($c->items()->count() === 1 && (int)$item->cantidad === (int)$d['cantidad'], 422, 'Debe quedar al menos un platillo en la cuenta original.');
            $n = Comanda::create(['mesa' => $c->mesa.' (dividida)', 'mesa_id' => $c->mesa_id, 'tipo' => $c->tipo, 'mesero_id' => $c->mesero_id, 'comensales' => 1]);
            $descuentoSeparado=round($c->descuento*($item->precio_unitario*$d['cantidad'])/max(.01,$c->subtotal),2);
            $n->update(['descuento'=>$descuentoSeparado,'descuento_motivo'=>$c->descuento_motivo]);
            $c->update(['descuento'=>round($c->descuento-$descuentoSeparado,2)]);
            $n->items()->create(['receta_id' => $item->receta_id, 'cantidad' => $d['cantidad'], 'precio_unitario' => $item->precio_unitario, 'notas' => $item->notas,'extra_receta_id'=>$item->extra_receta_id,'extra_nombre'=>$item->extra_nombre,'estacion'=>$item->estacion,'comensal'=>$item->comensal]);
            if ((int)$d['cantidad'] === (int)$item->cantidad) {
                $item->delete();
            } else {
                $item->cantidad -= $d['cantidad'];
                $item->save();
            }
            EventoOperacion::create(['user_id' => Auth::id(), 'comanda_id' => $c->id, 'accion' => 'cuenta_dividida', 'detalle' => (string) $n->id]);

            return $n;
        });

        return redirect()->route('admin.comandas.show', $nueva)->with('success', 'Cuenta dividida.');
    }

    public function estado(Comanda $comanda)
    {
        $this->exigirVer($comanda);
        return response()->json(['estado'=>$comanda->estado,'listos'=>$comanda->items()->where('estado','listo')->count()]);
    }

    public function servirItem(Comanda $comanda, ComandaItem $item)
    {
        $this->exigirOperar();
        $this->conCuentaBloqueada($comanda,function($c)use($item){
            $i=$c->items()->lockForUpdate()->findOrFail($item->id);
            abort_unless($c->admiteCambios() && $i->estado==='listo',422,'El platillo todavía no está listo.');
            $i->update(['estado'=>'servido']);$c->actualizarEstadoDesdeItems();
            EventoOperacion::create(['user_id'=>Auth::id(),'comanda_id'=>$c->id,'item_id'=>$i->id,'accion'=>'servido']);
        });return back()->with('success','Platillo servido.');
    }
    public function cancelarItem(Request $request, Comanda $comanda, ComandaItem $item)
    {
        abort_unless(Auth::user()->isPrivileged() || Auth::user()->hasRole('capitan'),403);
        $d=$request->validate(['motivo'=>'required|string|min:5|max:255']);
        $this->conCuentaBloqueada($comanda,function($c)use($item,$d){
            $i=$c->items()->lockForUpdate()->findOrFail($item->id);
            abort_unless($c->admiteCambios() && $i->estado!=='cancelado',422);
            if($i->consumido_at) MovimientoInventario::where('comanda_item_id',$i->id)->update(['tipo'=>'merma','motivo'=>$d['motivo']]);
            $i->update(['estado'=>'cancelado','motivo_cancelacion'=>$d['motivo']]);
            if($c->descuento>0) $c->update(['descuento'=>0,'descuento_motivo'=>'Requiere autorización tras cancelar platillos']);
            $c->actualizarEstadoDesdeItems();
            EventoOperacion::create(['user_id'=>Auth::id(),'comanda_id'=>$c->id,'item_id'=>$i->id,'accion'=>'platillo_cancelado','detalle'=>$d['motivo']]);
        });return back()->with('success','Platillo cancelado con motivo.');
    }

    public function trashed()
    {
        if (! Auth::user()->isSistemas()) {
            abort(403, 'Solo sistemas puede ver las cuentas dadas de baja.');
        }

        $comandas = Comanda::onlyTrashed()->with('mesero')->latest()->paginate(10);

        return view('admin.comandas.trashed', compact('comandas'));
    }

    public function restore($id)
    {
        if (! Auth::user()->isSistemas()) {
            abort(403, 'Solo sistemas puede restaurar cuentas.');
        }

        Comanda::onlyTrashed()->findOrFail($id)->restore();

        return redirect()->route('admin.comandas.trashed')
            ->with('success', 'Cuenta restaurada correctamente.');
    }

    public function forceDestroy($id)
    {
        if (! Auth::user()->isSistemas()) {
            abort(403, 'Solo sistemas puede eliminar cuentas definitivamente.');
        }

        $cuenta = Comanda::onlyTrashed()->findOrFail($id);
        abort_if(Cobro::where('comanda_id', $cuenta->id)->exists(), 422, 'Las cuentas con cobros se conservan para auditoría.');
        $cuenta->forceDelete();

        return redirect()->route('admin.comandas.trashed')
            ->with('success', 'Cuenta eliminada definitivamente de la base de datos.');
    }

    /** El mesero solo consulta sus cuentas; el resto ve todas. */
    private function conCuentaBloqueada(Comanda $cuenta, callable $operacion): void
    {
        DB::transaction(function () use ($cuenta, $operacion) {
            $cuenta = Comanda::lockForUpdate()->findOrFail($cuenta->id);
            $this->exigirVer($cuenta);
            $operacion($cuenta);
        });
    }

    private function exigirVer(Comanda $comanda): void
    {
        $u = Auth::user();

        if ($u->hasRole('mesero') && $comanda->mesero_id !== $u->id
            && ! $u->isPrivileged() && ! $u->hasRole('capitan')) {
            abort(403, 'Solo puedes ver tus propias cuentas.');
        }
    }

    private function exigirEditable(Comanda $comanda): void
    {
        if (in_array($comanda->estado, ['servida', 'cancelada'], true)) {
            abort(422, 'Esta cuenta ya no se puede editar.');
        }
    }

    /** Platillos vendibles: recetas con precio, no dadas de baja. */
    private function platillos()
    {
        return Receta::where('vendible',true)->where('es_extra',false)->whereNotNull('precio_platillo')
            ->orderBy('Nombre')
            ->get(['id', 'Nombre', 'precio_platillo']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'mesa_id' => ['nullable', 'integer', 'exists:mesas,id'],
            'comensales' => ['required', 'integer', 'min:1', 'max:100'],
            'mesa' => ['required_without:mesa_id', 'nullable', 'string', 'max:100'],
            'tipo' => ['required', Rule::in(array_keys(Comanda::TIPOS))],
            'notas' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.receta_id' => ['required', 'exists:recetas,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.notas' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function sincronizarItems(Comanda $comanda, array $items): void
    {
        foreach ($items as $item) {
            $receta = Receta::findOrFail($item['receta_id']);
            $this->exigirConPrecio($receta);

            $comanda->items()->create([
                'receta_id' => $receta->id, 'estacion'=>$receta->estacion,
                'cantidad' => $item['cantidad'],
                'precio_unitario' => $receta->precio_platillo,
                'notas' => $item['notas'] ?? null,
            ]);
        }
    }

    private function exigirConPrecio(Receta $receta): void
    {
        if ($receta->precio_platillo === null || !$receta->vendible || $receta->es_extra) {
            abort(422, "«{$receta->Nombre}» no tiene precio de venta y no se puede pedir.");
        }
    }
}
