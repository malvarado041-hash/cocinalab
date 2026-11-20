<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\AlmacenProducto;
use App\Models\LoteInventario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExistenciasArea
{
    public function saldo(AlmacenProducto $p, ?int $area): float
    {
        return $area ? (float) DB::table('existencias_area')->where('producto_id', $p->id)->where('ubicacion_id', $area)->value('cantidad') : max(0, (float) $p->stock - DB::table('existencias_area')->where('producto_id', $p->id)->sum('cantidad'));
    }

    public function lote(LoteInventario $l, ?int $area): float
    {
        return $area ? (float) DB::table('ubicacion_lotes')->where('lote_id', $l->id)->where('ubicacion_id', $area)->value('cantidad') : max(0, (float) $l->disponible - DB::table('ubicacion_lotes')->where('lote_id', $l->id)->sum('cantidad'));
    }

    public function variar(int $producto, ?int $area, float $delta): void
    {
        if (! $area) {
            return;
        }
        DB::table('existencias_area')->insertOrIgnore(['producto_id' => $producto, 'ubicacion_id' => $area, 'cantidad' => 0]);
        DB::table('existencias_area')->where('producto_id', $producto)->where('ubicacion_id', $area)->increment('cantidad', $delta);
    }

    public function variarLote(int $lote, ?int $area, float $delta): void
    {
        if (! $area) {
            return;
        }
        DB::table('ubicacion_lotes')->insertOrIgnore(['lote_id' => $lote, 'ubicacion_id' => $area, 'cantidad' => 0]);
        DB::table('ubicacion_lotes')->where('lote_id', $lote)->where('ubicacion_id', $area)->increment('cantidad', $delta);
    }

    public function trasladar(AlmacenProducto $p, ?int $origen, ?int $destino, float $cantidad, int $traslado): void
    {
        if ($origen === $destino || $this->saldo($p, $origen) + 0.0000001 < $cantidad) {
            throw ValidationException::withMessages(['cantidad' => 'Origen sin existencias suficientes o igual al destino.']);
        }
        $lotes = LoteInventario::where('almacen_producto_id', $p->id)->where('disponible', '>', 0)->orderByRaw('caducidad IS NULL')->orderBy('caducidad')->orderBy('id')->lockForUpdate()->get();
        $sinLote = max(0, $this->saldo($p, $origen) - $lotes->sum(fn ($l) => $this->lote($l, $origen)));
        $restante = $cantidad;
        foreach ($lotes as $l) {
            if ($l->caducidad && $l->caducidad->toDateString() < Ajuste::hoy()) {
                continue;
            }$tomar = min($restante, $this->lote($l, $origen));
            if ($tomar <= 0) {
                continue;
            }$this->variarLote($l->id, $origen, -$tomar);
            $this->variarLote($l->id, $destino, $tomar);
            DB::table('traslado_lotes')->insert(['traslado_id' => $traslado, 'lote_id' => $l->id, 'cantidad' => $tomar]);
            $restante = round($restante - $tomar, 6);
            if ($restante <= 0) {
                break;
            }
        }
        if ($restante > $sinLote + 0.0000001) {
            throw ValidationException::withMessages(['cantidad' => 'Las existencias disponibles incluyen lotes vencidos.']);
        }
        $this->variar($p->id,$origen,-$cantidad);
        $this->variar($p->id,$destino,$cantidad);
    }
}
