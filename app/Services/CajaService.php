<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\Cobro;
use App\Models\Comanda;
use App\Models\EventoOperacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CajaService
{
    public function esperado(Caja $caja): float
    {
        $entradas=DB::table('movimientos_caja')->where('caja_id',$caja->id)->where('tipo','ingreso')->sum('importe');
        $salidas=DB::table('movimientos_caja')->where('caja_id',$caja->id)->where('tipo','!=','ingreso')->sum('importe');
        $dev=DB::table('devoluciones_caja')->where('caja_id',$caja->id)->where('metodo','efectivo')->sum('importe');
        return round($caja->fondo+Cobro::where('caja_id',$caja->id)->where('metodo','efectivo')->sum('importe')+$entradas-$salidas-$dev,2);
    }

    public function cobrar(Comanda $comanda, array $pagos, float $propina = 0): void
    {
        DB::transaction(function () use ($comanda, $pagos, $propina) {
            if($comanda->mesa_id) \App\Models\Mesa::lockForUpdate()->findOrFail($comanda->mesa_id);
            $c = Comanda::lockForUpdate()->findOrFail($comanda->id);
            if($c->mesa_id !== $comanda->mesa_id) throw ValidationException::withMessages(['pago'=>'La cuenta cambió de mesa. Actualiza antes de cobrar.']);
            if ($c->estado !== 'servida' || $c->cerrada_at) {
                throw ValidationException::withMessages(['pago' => 'Solo se puede cobrar una cuenta servida y pendiente de pago.']);
            }
            $caja = Caja::where('user_id', auth()->id())->whereNull('cerrada_at')->lockForUpdate()->first();
            if (! $caja) {
                throw ValidationException::withMessages(['pago' => 'Abre tu caja antes de cobrar.']);
            }
            $total = (int) round(($c->total + $propina) * 100);
            $suma = 0;
            foreach ($pagos as $p) {
                $suma += (int) round($p['importe'] * 100);
            }
            if ($total <= 0 || $suma !== $total) {
                throw ValidationException::withMessages(['pago' => 'Los importes deben cubrir exactamente el total de la cuenta.']);
            }
            $propinaRestante=(int)round($propina*100);
            foreach ($pagos as $indice=>$p) {
                $importe = (int) round($p['importe'] * 100);
                $recibido = $p['metodo'] === 'efectivo' ? (int) round(($p['recibido'] ?? 0) * 100) : $importe;
                if ($importe <= 0 || $recibido < $importe) {
                    throw ValidationException::withMessages(['pago' => 'El efectivo recibido no cubre el importe.']);
                }
                $tip=$indice===array_key_last($pagos)?$propinaRestante:min($propinaRestante,(int)round($importe*$propina/max(.01,$c->total+$propina)));
                $propinaRestante-=$tip;
                Cobro::create(['propina'=>$tip/100,'comanda_id' => $c->id, 'caja_id' => $caja->id, 'user_id' => auth()->id(), 'metodo' => $p['metodo'], 'importe' => $importe / 100, 'recibido' => $recibido / 100, 'cambio' => ($recibido - $importe) / 100]);
            }
            $c->propina=$propina;
            $c->cerrada_at = now();
            $c->save();
            if($c->mesa_id && !Comanda::abiertas()->where('mesa_id',$c->mesa_id)->where('id','!=',$c->id)->exists()) \App\Models\Mesa::whereKey($c->mesa_id)->update(['servicio'=>'limpieza']);
            EventoOperacion::create(['user_id' => auth()->id(), 'comanda_id' => $c->id, 'accion' => 'cuenta_cobrada', 'detalle' => (string) ($total / 100)]);
        });
    }
}
