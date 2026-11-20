<?php

namespace App\Console\Commands;

use App\Models\Ajuste;
use App\Models\Mesa;
use App\Models\Receta;
use Database\Seeders\RestauranteDemoSeeder;
use Illuminate\Console\Command;

class PrepararDemo extends Command
{
    protected $signature = 'demo:preparar';

    protected $description = 'Completa datos de prueba locales, sin borrar registros ni duplicar operaciones';

    public function handle(): int
    {
        $seeder = app(RestauranteDemoSeeder::class);
        $seeder->setCommand($this);
        $seeder->run();
        $this->table(['Comprobación', 'Resultado'], [['Recetas con costo completo', Receta::with('ingredientes.almacenProducto')->get()->filter(fn ($r) => $r->costoEstimado()['completo'])->count().' / '.Receta::count()], ['Recetas con precio', Receta::whereNotNull('precio_platillo')->count()], ['Mesas DEMO', Mesa::where('nombre', 'like', 'DEMO %')->count()], ['Modo DEMO', Ajuste::valor('demo_activo') === '1' ? 'Activo' : 'Inactivo']]);
        $this->info('Usuarios: DEMO Admin, DEMO Mesero, DEMO Cocina, DEMO Capitan, DEMO Cajero, DEMO Almacen y DEMO Sistemas.');
        $this->info('Contraseña inicial de las cuentas DEMO nuevas: '.RestauranteDemoSeeder::PASSWORD);

        return self::SUCCESS;
    }
}
