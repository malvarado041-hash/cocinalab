<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comanda extends Model
{
    use HasFactory, SoftDeletes;

    public const ESTADOS = [
        'abierta' => 'Abierta',
        'en_cocina' => 'En cocina',
        'lista' => 'Lista',
        'servida' => 'Servida',
        'cancelada' => 'Cancelada',
    ];

    public const TIPOS = [
        'mesa' => 'Mesa',
        'llevar' => 'Para llevar',
    ];

    protected $casts = ['cerrada_at' => 'datetime', 'enviada_at' => 'datetime'];

    protected $fillable = [
        'cliente_id', 'cargo_envio', 'descuento', 'descuento_motivo', 'propina', 'mesa_id', 'comensales', 'cerrada_at',
        'mesa',
        'tipo',
        'mesero_id',
        'estado',
        'notas',
    ];

    public function mesero()
    {
        return $this->belongsTo(User::class, 'mesero_id');
    }

    public function items()
    {
        return $this->hasMany(ComandaItem::class);
    }

    public function itemsActivos()
    {
        return $this->hasMany(ComandaItem::class)->where('estado', '!=', 'cancelado');
    }

    /** Total calculado: suma cantidad × precio foto (sin cancelados). */
    public function getSubtotalAttribute(): float
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return round($items->where('estado', '!=', 'cancelado')
            ->sum(fn ($i) => (int) $i->cantidad * (float) $i->precio_unitario), 2);
    }

    public function getTotalAttribute(): float { return round(max(0,$this->subtotal-(float)$this->descuento)+(float)$this->cargo_envio,2); }

    public function getEstadoLabelAttribute(): string
    {
        if ($this->cerrada_at) {
            return 'Cerrada';
        }

        return self::ESTADOS[$this->estado] ?? ucfirst($this->estado);
    }

    public function getTipoLabelAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? ucfirst($this->tipo);
    }

    public function esAbierta(): bool
    {
        return $this->estado === 'abierta';
    }

    public function admiteCambios(): bool { return !$this->cerrada_at && $this->estado !== 'cancelada'; }

    public function esCancelada(): bool
    {
        return $this->estado === 'cancelada';
    }

    /**
     * Recalcula el estado desde los items (tras avanzar cocina):
     * - hay items en preparación → en_cocina
     * - todos los activos están listos/servidos → lista
     * - ningún item avanzó → abierta
     */
    public function actualizarEstadoDesdeItems(): void
    {
        if ($this->cerrada_at || $this->estado === 'cancelada') return;
        $items = $this->items()->where('estado','!=','cancelado')->get();
        if ($items->isEmpty()) $this->estado = 'abierta';
        elseif ($items->every(fn($i)=>$i->estado==='servido')) $this->estado = 'servida';
        elseif ($items->every(fn($i)=>in_array($i->estado,['listo','servido'],true))) $this->estado = 'lista';
        elseif ($items->contains(fn($i)=>$i->enviada_at || $i->estado!=='pendiente')) $this->estado = 'en_cocina';
        else $this->estado = 'abierta';

        $this->save();
    }

    public function scopePorEstado($query, ?string $estado)
    {
        if ($estado) {
            $query->where('estado', $estado);
        }

        return $query;
    }

    public function scopeAbiertas($query)
    {
        return $query->whereNull('cerrada_at')->where('estado', '!=', 'cancelada');
    }
}
