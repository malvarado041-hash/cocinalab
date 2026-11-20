<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\AlmacenProducto;
use App\Models\LoteInventario;
use App\Models\MovimientoInventario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LotesInventario
{
    /** Producto ya bloqueado; conserva el vínculo de cada salida con sus lotes. */
    public function retirar(AlmacenProducto $p, float $cantidad, MovimientoInventario $m, bool $permitirVencidos = false): void
    {
        $lotes = LoteInventario::where('almacen_producto_id', $p->id)->where('disponible', '>', 0)->orderByRaw('caducidad IS NULL')->orderBy('caducidad')->orderBy('id')->lockForUpdate()->get();
        $areas=app(ExistenciasArea::class);$area=$m->ubicacion_id ? (int)$m->ubicacion_id : null;
        $saldo=$areas->saldo($p,$area);
        if($saldo+0.0000001<$cantidad) throw ValidationException::withMessages(['inventario'=>'Stock insuficiente en el área de preparación.']);
        $sinLote = max(0, $saldo - $lotes->sum(fn($l)=>$areas->lote($l,$area)));
        $restante = $cantidad;
        foreach ($lotes as $l) {
            if (! $permitirVencidos && $l->caducidad && $l->caducidad->toDateString() < Ajuste::hoy()) {
                continue;
            }
            $tomar = min($restante, $areas->lote($l,$area));
            if ($tomar <= 0) {
                if($restante<=0) break;
                continue;
            }
            $l->disponible = round($l->disponible - $tomar, 6);
            $l->save();
            $areas->variarLote($l->id,$area,-$tomar);
            DB::table('movimiento_lotes')->insert(['movimiento_id' => $m->id, 'lote_id' => $l->id, 'cantidad' => -$tomar]);
            $restante = round($restante - $tomar, 6);
        }
        $areas->variar($p->id,$area,-$cantidad);
        if ($restante > $sinLote + 0.0000001) {
            throw ValidationException::withMessages(['inventario' => 'No hay suficiente stock utilizable: existen lotes vencidos. Registra su merma antes de continuar.']);
        }
    }
}
