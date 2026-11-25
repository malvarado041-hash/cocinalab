<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Comanda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ComandasPorDiaTest extends TestCase
{
    use RefreshDatabase;

    private function cuenta(User $user, string $nombre, Carbon $fecha, array $datos = []): Comanda
    {
        $c = Comanda::create($datos + ['mesa' => $nombre, 'mesero_id' => $user->id, 'tipo' => 'mesa', 'estado' => 'abierta']);
        $c->forceFill(['created_at' => $fecha])->save();

        return $c;
    }

    public function test_por_defecto_muestra_el_dia_local_y_respeta_sus_limites_en_utc(): void
    {
        $this->travelTo(Carbon::parse('2026-11-26 02:00:00', 'UTC'));
        Ajuste::create(['clave' => 'zona_horaria', 'valor' => 'America/Tijuana']);
        $u = User::factory()->create(['role' => 'sistemas', 'status' => 'activo']);
        $inicio = Carbon::parse('2026-11-25', 'America/Tijuana')->utc();
        $fin = $inicio->copy()->addDay();
        $this->cuenta($u, 'Día anterior', $inicio->copy()->subSecond());
        $a = $this->cuenta($u, 'Inicio local', $inicio);
        $b = $this->cuenta($u, 'Final local', $fin->copy()->subSecond());
        $this->cuenta($u, 'Día siguiente', $fin);
        $this->actingAs($u)->get(route('admin.comandas.index'))->assertOk()
            ->assertViewHas('filtros', fn ($f) => $f['fecha'] === '2026-11-25')
            ->assertViewHas('comandas', fn ($c) => $c->total() === 2 && $c->contains('id', $a->id) && $c->contains('id', $b->id))
            ->assertSee('25/11/2026')->assertSee('00:00')->assertDontSee('Día anterior')->assertDontSee('Día siguiente');
    }

    public function test_seleccionar_dia_conserva_filtros_paginacion_y_cuentas_propias_del_mesero(): void
    {
        $u = User::factory()->create(['role' => 'mesero', 'status' => 'activo']);
        $otro = User::factory()->create(['role' => 'mesero', 'status' => 'activo']);
        $fecha = Carbon::parse('2026-11-20 20:00:00', 'UTC');
        for ($i = 0; $i < 11; $i++) {
            $this->cuenta($u, 'Terraza '.$i, $fecha, ['estado' => 'servida', 'tipo' => 'llevar']);
        }
        $this->cuenta($otro, 'Terraza ajena', $fecha, ['estado' => 'servida', 'tipo' => 'llevar']);
        $this->cuenta($u, 'Terraza otro estado', $fecha);
        $this->cuenta($u, 'Terraza otro día', $fecha->copy()->subDay(), ['estado' => 'servida', 'tipo' => 'llevar']);
        $filtros = ['fecha' => '2026-11-20', 'q' => 'Terraza', 'estado' => 'servida', 'tipo' => 'llevar'];
        $this->actingAs($u)->get(route('admin.comandas.index', $filtros))->assertOk()
            ->assertViewHas('comandas', fn ($c) => $c->total() === 11 && $c->count() === 10)
            ->assertSee('fecha=2026-11-20', false)->assertSee('q=Terraza', false)
            ->assertDontSee('Terraza ajena')->assertDontSee('Terraza otro estado')->assertDontSee('Terraza otro día');
        $this->get(route('admin.comandas.index', $filtros + ['page' => 2]))->assertOk()
            ->assertViewHas('comandas', fn ($c) => $c->count() === 1);
        $this->get(route('admin.comandas.index', ['fecha' => 'fecha inválida']))->assertSessionHasErrors('fecha');
        $this->get(route('admin.comandas.index', ['fecha' => '2026-02-30']))->assertSessionHasErrors('fecha');
    }

    public function test_fecha_vacia_muestra_todos_los_dias_y_se_conserva_al_paginar(): void
    {
        $u = User::factory()->create(['role' => 'mesero', 'status' => 'activo']);
        $otro = User::factory()->create(['role' => 'mesero', 'status' => 'activo']);
        for ($i = 0; $i < 11; $i++) {
            $this->cuenta($u, 'Histórica '.$i, Carbon::parse('2026-10-01', 'UTC')->addDays($i), ['estado' => 'servida']);
        }
        $this->cuenta($otro, 'Histórica ajena', Carbon::parse('2026-10-01', 'UTC'), ['estado' => 'servida']);
        $this->cuenta($u, 'Histórica abierta', Carbon::parse('2026-10-01', 'UTC'));
        $filtros = ['fecha' => '', 'q' => 'Histórica', 'estado' => 'servida'];
        $respuesta = $this->actingAs($u)->get(route('admin.comandas.index', $filtros))->assertOk()
            ->assertViewHas('filtros', fn ($f) => $f['fecha'] === '')
            ->assertViewHas('comandas', fn ($c) => $c->total() === 11)
            ->assertSee('Todas las fechas')->assertDontSee('Histórica ajena')->assertDontSee('Histórica abierta');
        $siguiente = $respuesta->viewData('comandas')->nextPageUrl();
        $this->assertStringContainsString('fecha=', $siguiente);
        $this->get($siguiente)->assertOk()
            ->assertViewHas('filtros', fn ($f) => $f['fecha'] === '')
            ->assertViewHas('comandas', fn ($c) => $c->total() === 11 && $c->count() === 1);
    }

    public function test_el_dia_del_cambio_de_horario_incluye_ambas_horas_repetidas(): void
    {
        Ajuste::create(['clave' => 'zona_horaria', 'valor' => 'America/Tijuana']);
        $u = User::factory()->create(['role' => 'admin', 'status' => 'activo']);
        // El primero de noviembre tiene veinticinco horas en Tijuana.
        foreach (['2026-11-01 07:00:00', '2026-11-01 08:30:00', '2026-11-01 09:30:00', '2026-11-02 07:59:59'] as $i => $utc) {
            $this->cuenta($u, 'Cambio horario '.$i, Carbon::parse($utc, 'UTC'));
        }
        $this->cuenta($u, 'Fuera del día', Carbon::parse('2026-11-02 08:00:00', 'UTC'));
        $this->actingAs($u)->get(route('admin.comandas.index', ['fecha' => '2026-11-01']))->assertOk()
            ->assertViewHas('comandas', fn ($c) => $c->total() === 4)->assertDontSee('Fuera del día');
    }
}
