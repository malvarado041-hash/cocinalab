<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Models\{User,Mesa,Receta,Comanda,AlmacenProducto,Ingrediente};
class RestauranteAreasTest extends TestCase {
 use RefreshDatabase;
 private function admin(): User { $u=User::factory()->create(['role'=>'admin','status'=>'activo']);$this->actingAs($u);return $u; }
 private function receta(): Receta { $p=AlmacenProducto::create(['nombre'=>'Ingrediente QA','categoria'=>'ingrediente','subcategoria'=>'proteina_fresca','unidad'=>'kg','stock'=>10,'precio_unitario'=>100]);$i=Ingrediente::where('almacen_producto_id',$p->id)->firstOrFail();$r=Receta::create(['Nombre'=>'Menú QA','TipoC'=>'Comida','porciones'=>2,'precio_platillo'=>100]);$r->ingredientes()->attach($i->id,['cantidad_num'=>400,'unidad'=>'g','cantidad'=>'400 g']);return $r; }
 public function test_reservas_rechazan_solapamientos_y_traslados_a_mesas_ocupadas(): void {
  $u=$this->admin();$m=Mesa::create(['nombre'=>'Terraza','capacidad'=>4]);$d=['mesa_id'=>$m->id,'nombre'=>'Grupo','personas'=>3,'inicio'=>now()->addDay()->format('Y-m-d').'T12:00','fin'=>now()->addDay()->format('Y-m-d').'T13:00'];
  $this->post(route('admin.salon.reserva'),$d)->assertRedirect();$this->post(route('admin.salon.reserva'),$d)->assertStatus(422);$this->assertDatabaseCount('reservas',1);
  $a=Comanda::create(['mesa'=>'A','mesero_id'=>$u->id,'tipo'=>'mesa']);Comanda::create(['mesa'=>'B','mesa_id'=>$m->id,'mesero_id'=>$u->id,'tipo'=>'mesa']);
  $this->put(route('admin.salon.mover',$a),['mesa_id'=>$m->id])->assertStatus(422);$this->assertNull($a->fresh()->mesa_id);
  $this->get(route('admin.salon.index'))->assertOk();
 }
 public function test_segunda_ronda_conserva_servidos_y_no_reenvia_items(): void {
  $u=$this->admin();$r=$this->receta();$c=Comanda::create(['mesa'=>'Mesa QA','mesero_id'=>$u->id,'tipo'=>'mesa','estado'=>'servida']);
  $anterior=$c->items()->create(['receta_id'=>$r->id,'cantidad'=>1,'precio_unitario'=>100,'estado'=>'servido','enviada_at'=>now()]);
  $this->post(route('admin.comandas.items.store',$c),['receta_id'=>$r->id,'cantidad'=>2,'comensal'=>2])->assertRedirect();
  $nuevo=$c->items()->latest('id')->first();$this->assertNull($nuevo->enviada_at);$this->assertSame('servido',$anterior->fresh()->estado);
  $this->put(route('admin.comandas.enviar-cocina',$c))->assertRedirect();$this->assertNotNull($nuevo->fresh()->enviada_at);
  $this->put(route('admin.comandas.enviar-cocina',$c))->assertStatus(422);
  $this->assertSame(300.0,$c->fresh()->total);
  $this->put(route('admin.comandas.item-cancelar',[$c,$nuevo]),['motivo'=>'Error del pedido'])->assertRedirect();
  $this->assertSame(100.0,$c->fresh()->total);
 }
}
