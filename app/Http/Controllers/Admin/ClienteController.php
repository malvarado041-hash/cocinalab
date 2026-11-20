<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\Comanda;
use App\Models\EventoOperacion;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClienteController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100']);
        $clientes = DB::table('clientes')->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('nombre', 'like', '%'.$r->q.'%')->orWhere('telefono', 'like', '%'.$r->q.'%')))->orderBy('nombre')->paginate(20)->withQueryString();
        $admin = auth()->user()->isPrivileged();
        $cuentas = Comanda::query()->when(! $admin && auth()->user()->hasRole('mesero'), fn ($q) => $q->where('mesero_id', auth()->id()))->latest('id')->limit(100)->get();
        $pedidos = DB::table('pedidos_externos as p')->join('comandas as c', 'c.id', '=', 'p.comanda_id')->when(! $admin && auth()->user()->hasRole('mesero'), fn ($q) => $q->where('c.mesero_id', auth()->id()))->select('p.*', 'c.estado as estado_cuenta', 'c.cerrada_at')->latest('p.id')->limit(100)->get();
        $historial = Comanda::whereIn('cliente_id', $clientes->pluck('id'))->whereNotNull('cerrada_at')->with('items')->get();

        return view('admin.restaurante.clientes', compact('clientes', 'cuentas', 'pedidos', 'historial'));
    }

    public function guardar(Request $r, ?int $cliente = null)
    {
        if ($cliente) {
            abort_unless(DB::table('clientes')->where('id', $cliente)->exists(), 404);
        }$d = $r->validate(['nombre' => 'required|string|max:100', 'telefono' => 'nullable|string|max:40', 'email' => ['nullable', 'email', 'max:255', Rule::unique('clientes', 'email')->ignore($cliente)], 'consentimiento_contacto' => 'required|boolean']);
        if ($cliente) {
            DB::table('clientes')->where('id', $cliente)->update($d + ['updated_at' => now()]);
        } else {
            DB::table('clientes')->insert($d + ['created_at' => now(), 'updated_at' => now()]);
        }

return back()->with('success', 'Cliente guardado.');
    }

    private function cuenta(int $id): Comanda
    {
        $c = Comanda::lockForUpdate()->findOrFail($id);
        abort_if(auth()->user()->hasRole('mesero') && $c->mesero_id !== auth()->id(), 403);

        return $c;
    }

    public function vincular(Request $r, Comanda $comanda)
    {
        $d = $r->validate(['cliente_id' => 'required|exists:clientes,id']);
        DB::transaction(function () use ($comanda, $d) {
            $c = $this->cuenta($comanda->id);
            abort_if($c->cerrada_at && ! auth()->user()->isPrivileged(), 403);
            $c->update($d);
            EventoOperacion::create(['user_id' => auth()->id(), 'comanda_id' => $c->id, 'accion' => 'cliente_vinculado', 'detalle' => (string) $d['cliente_id']]);
        });

        return back()->with('success', 'Cliente vinculado a la cuenta.');
    }

    public function pedido(Request $r)
    {
        $d = $r->validate(['comanda_id' => 'required|exists:comandas,id|unique:pedidos_externos,comanda_id', 'cliente_id' => 'required|exists:clientes,id', 'canal' => 'required|in:recoger,reparto', 'direccion' => 'required_if:canal,reparto|nullable|string|max:255', 'cargo_envio' => 'required|numeric|min:0|max:99999.99', 'prometido_para' => 'nullable|date', 'referencia' => 'required|string|max:100|unique:pedidos_externos,referencia']);
        if (! empty($d['prometido_para'])) {
            $d['prometido_para'] = Carbon::parse($d['prometido_para'], Ajuste::valor('zona_horaria', 'America/Tijuana'))->utc();
            abort_if($d['prometido_para']->isPast(), 422, 'La promesa de entrega debe ser futura.');
        }DB::transaction(function () use ($d) {
            $c = $this->cuenta($d['comanda_id']);
            abort_unless($c->tipo === 'llevar' && $c->admiteCambios(), 422, 'Selecciona una cuenta para llevar sin cerrar.');
            abort_if($d['canal'] === 'recoger' && $d['cargo_envio'] > 0, 422, 'Recoger no genera envío.');
            $c->update(['cliente_id' => $d['cliente_id'], 'cargo_envio' => $d['cargo_envio']]);
            unset($d['cargo_envio']);
            DB::table('pedidos_externos')->insert($d + ['created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Pedido externo vinculado. Se prepara y cobra desde la cuenta.');
    }

    public function avanzar(Request $r, int $pedido)
    {
        $d = $r->validate(['estado' => 'required|in:preparando,listo,en_ruta,entregado,cancelado', 'repartidor' => 'nullable|string|max:100', 'motivo' => 'nullable|string|max:255']);
        DB::transaction(function () use ($pedido, $d) {
            $p = DB::table('pedidos_externos')->where('id', $pedido)->first();
            abort_unless($p, 404);
            $c = $this->cuenta($p->comanda_id);
            $p = DB::table('pedidos_externos')->where('id', $pedido)->lockForUpdate()->first();
            $permitidos = ['confirmado' => ['preparando', 'cancelado'], 'preparando' => ['listo', 'cancelado'], 'listo' => ['en_ruta', 'entregado', 'cancelado'], 'en_ruta' => ['entregado']];
            abort_unless(in_array($d['estado'], $permitidos[$p->estado] ?? [], true), 422, 'Transición de entrega no válida.');
            if ($d['estado'] === 'preparando') {
                abort_unless($c->estado === 'en_cocina', 422, 'Envía primero la cuenta a cocina.');
            }if ($d['estado'] === 'listo') {
                abort_unless(in_array($c->estado, ['lista', 'servida']), 422, 'La preparación no está lista.');
            }if ($d['estado'] === 'en_ruta') {
                abort_unless($p->canal === 'reparto' && ! empty($d['repartidor']), 422, 'Asigna repartidor a una entrega a domicilio.');
            }if ($d['estado'] === 'entregado') {
                abort_unless($c->cerrada_at && ($p->canal === 'recoger' || $p->estado === 'en_ruta'), 422, 'Marca servida y cobra la cuenta antes de terminar la entrega.');
            }if ($d['estado'] === 'cancelado') {
                abort_unless(auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan'), 403);
                abort_unless(strlen($d['motivo'] ?? '') >= 5, 422, 'Indica el motivo.');
                app(ComandaController::class)->cancelar($c);
            }DB::table('pedidos_externos')->where('id', $pedido)->update(['estado' => $d['estado'], 'repartidor' => $d['repartidor'] ?? $p->repartidor, 'updated_at' => now()]);
            EventoOperacion::create(['user_id' => auth()->id(), 'comanda_id' => $c->id, 'accion' => 'pedido_'.$d['estado'], 'detalle' => $d['motivo'] ?? null]);
        });

        return back()->with('success','Seguimiento actualizado.');
    }
}
