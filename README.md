# CocinaLab (Laravel 11)

Migración del proyecto (XAMPP) a Laravel 11 con Auth nativo, evolucionado a un sistema completo de gestión y operación para restaurantes.
Ya no se requiere XAMPP: se usa MariaDB/MySQL del sistema + `php artisan serve` (con soporte de despliegue en Railway).

Rutas principales:
- **Acceso y catálogo general:** `/login /register /olvide-mi-contrasena /home /recetas /filtrar /procedimiento /usuario /info`
- **Panel administrativo y operación (`/admin/*`):** Dashboard, Usuarios, Sistemas y Auditoría, Recetas, Menú y Producción, Almacén, Proveedores, Compras, Movimientos y Lotes, Inventario por área, Mesas, Salón y Reservas, Comandas, Cocina (KDS por estaciones), Caja y Finanzas, Personal y Turnos, Limpieza y Mantenimiento, Clientes y Pedidos externos, Reportes, Gerencia y Puesta en marcha.

## Requisitos

- PHP ^8.2 + extensiones: `mysql xml curl zip bcmath mbstring`
- Composer
- MariaDB / MySQL

```bash
sudo apt install -y php8.2-mysql php8.2-xml php8.2-curl php8.2-zip php8.2-bcmath php8.2-mbstring mariadb-server composer
sudo systemctl enable --now mariadb
```

## Instalación desde cero (al descargar/clonar)

```bash
composer install
cp .env.example .env
php artisan key:generate
```

`.env.example` ya viene apuntando a MySQL (`DB_DATABASE=login`, user `root`, clave vacía).
Si tu MySQL tiene clave, ajústala en `.env` → `DB_PASSWORD=`.

## Base de datos

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS login CHARACTER SET utf8mb4;"
php artisan migrate --seed
```

El seeder (`database/seeders/CocinaLabSeeder.php`) carga desde
`database/seeders/data/cocinalab_data.sql`: ingredientes, recetas,
relaciones receta-ingrediente y usuarios (con rol, estado y
`codigo_empleado`; hashes bcrypt compatibles con `Hash::check`).
El admin por defecto es `Administrador` / `admin123`.

Para ver la BD en DbGate: conexión MySQL → `127.0.0.1:3306`,
user `root`, password vacía, base `login`.

## Compartir la base de datos con el equipo

La **estructura** viaja en git como migraciones; los **datos** se
comparten con un volcado SQL versionado en
`database/seeders/data/cocinalab_data.sql`.

### Si tienes datos nuevos (o cambiaste la BD)

```bash
php artisan db:export        # mysqldump → database/seeders/data/cocinalab_data.sql
git add database/seeders/data/cocinalab_data.sql
git commit -m "actualiza datos de la BD"
git push
```

Opciones del comando:

- `--path=ruta/otro.sql` → exporta a otra ruta.
- `--data-only` → solo `INSERT`s (sin `DROP`/`CREATE TABLE`).

El export excluye tablas volátiles (`sessions`, `cache`, `jobs`,
`failed_jobs`) y usa la configuración de `.env` (la contraseña nunca
aparece en el comando del proceso).

### Si eres el compañero que recibe los cambios

```bash
git pull
php artisan migrate           # estructura nueva (p.ej. codigo_empleado)
php artisan db:seed           # refresca los datos del volcado

# o si tu BD está desactualizada / vacía:
php artisan migrate:fresh --seed
```

Qué hace el seed al correr:

- **Restaura completas**: `ingredientes`, `recetas`,
  `receta_ingrediente`, `pago`, `almacen_productos`, `proveedores`,
  `comandas`, `comanda_items` (se limpian y se re-importan).
- **Importa `users` sin borrar**: no pierdes cuentas locales; las que
  ya existen se omiten (idempotente, sin duplicados).
- Crea/actualiza el admin por defecto si no existe.
- Es seguro correr `db:seed` más de una vez.

> **Nota:** `migrate:fresh` **borra** todas las tablas locales. Usa
> `db:seed` si solo quieres actualizar los datos sin destruir nada.

## Ejecución (sin XAMPP)

```bash
php artisan serve
# abre http://127.0.0.1:8000/login
```

Para cargar datos sintéticos de demostración en entorno local (7 usuarios DEMO por rol, mesas, recetas completas, lotes, compras y ventas de ejemplo, sin borrar registros previos):

```bash
php artisan demo:preparar
```

## Comandos adicionales, pruebas y despliegue

- **Respaldos con verificación SHA-256:**
  - `php artisan db:backup` → genera respaldo SQL y `.sha256` en `storage/app/private/backups`.
  - `php artisan db:restore /ruta/respaldo.sql --confirm-database=nombre_base` → restaura verificando integridad.
- **Suite de pruebas (PHPUnit):**
  - Configurada en `phpunit.xml` apuntando a la base aislada `login_testing` (nunca ejecutar `RefreshDatabase` sobre la base operativa `login`).
  - Crear la base de pruebas una vez (`CREATE DATABASE IF NOT EXISTS login_testing CHARACTER SET utf8mb4;`) y ejecutar `php artisan test`.
- **Despliegue en Railway:**
  - Configurado mediante `nixpacks.toml`, `Procfile` y el script `./deploy.sh [rama_origen]` (actualiza la rama `deploy` para disparar despliegues controlados).

## Documentación complementaria

- [`docs/operacion.md`](docs/operacion.md): Guía operativa detallada de todos los módulos, reglas de inventario/lotes, caja, respaldos y datos DEMO.
- [`docs/ROLES_Y_FLUJOS.md`](docs/ROLES_Y_FLUJOS.md): Resumen de los 7 roles, accesos, navegación lateral y flujos principales.
- [`docs/adaptacion-movil.md`](docs/adaptacion-movil.md): Auditoría, criterios y verificación del diseño responsive.
- [`docs/manual-usuario/`](docs/manual-usuario/README.md): Manual de usuario ilustrado en PDF/DOCX y generador editable.

## Notas

- `vendor/`, `.env` y la BD en sí no van en git: se reconstruyen con los pasos de arriba. Lo que sí va en git son las migraciones y el volcado `database/seeders/data/cocinalab_data.sql` (se actualiza con `php artisan db:export`).
- Login con campo `Usuario` (columna `users.name`).

## Evolución y estado actual de la app

Anteriormente la app estaba pensada como un proyecto de catálogo de recetas de cocina por categorías (`Desayuno`, `Comida`, `Cena`, `Postre`) con filtro por ingredientes disponibles en casa.

### Enfoque actual (implementado)

La aplicación evolucionó a una plataforma integral de gestión y operación de restaurante con control de acceso por roles, trazabilidad de inventario y operación en tiempo real:

- [x] Sistema de roles, estados de cuenta (`pendiente`, `activo`, `inactivo`) y permisos para 7 perfiles (`admin`, `sistemas`, `mesero`, `cocinero`, `capitan`, `cajero`, `almacen`), más recuperación de bajas lógicas y auditoría en `sistemas`
- [x] Sistema de gestión de vistas y menús según el rol del usuario (incluyendo fichas técnicas/recetario con alérgenos para cocina)
- [x] Sistema de gestión de mesas, plano de salón por zonas, lista de espera, reservas sin solapamientos y control de limpieza post-cobro
- [x] Sistema de gestión de comandas (rondas, extras, división/unión, separación por comensal), pantalla de cocina (KDS) por 4 estaciones (`caliente`, `fria`, `barra`, `postres`) y pedidos externos (recoger/reparto)
- [x] Sistema de gestión de inventario con productos vinculados a recetas, conversión de unidades, lotes con caducidad (FEFO), existencias y traslados por área, producción por lote, órdenes de compra/recepciones/devoluciones y conciliación de conteos con aprobación
- [x] Caja (efectivo, tarjeta y pago mixto, propinas, arqueo por denominaciones, gastos, retiros, descuentos, devoluciones y tickets imprimibles), gestión de personal (turnos, asistencias, incidencias y reparto de propinas) y mantenimiento/temperaturas de equipos
- [x] Sistema de reportes, estadísticas y gerencia para administración (
    - ventas cobradas, ticket medio, platillos vendidos, tiempos por estación y márgenes
    - estadísticas por mesero y rotación de mesas
    - valoración de inventario, alertas de bajo stock, lotes por vencer/vencidos y exportación CSV
    - gastos, mermas y resultado operativo estimado del restaurante
)

