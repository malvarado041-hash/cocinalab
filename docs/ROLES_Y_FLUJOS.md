# Roles y flujos operativos

Administración supervisa las áreas comerciales. Sistemas tiene acceso completo a todas las pantallas y funciones, incluidas operación, inventario, caja, personal, reportes y administración técnica.

| Rol | Inicio | Menú lateral visible (`#sidebar-nav`) | Flujo y permisos principales |
| --- | --- | --- | --- |
| Administrador | Operación de hoy (`/admin`) | Mi operación, Dashboard, Usuarios, Almacén, Proveedores, Recetas, Mesas, Caja y cobros, Comandas, Cocina, Configuración, Reportes, Fichas de recetas, Ventas y costos, Salón y reservas, Gerencia | Supervisar operación comercial, revisar pendientes, aprobar compras y conteos, autorizar descuentos/devoluciones, repartir propinas y revisar cierres y resultados |
| Sistemas | Sistemas (`/admin/sistemas`) | Igual que Administrador + Sistemas y Auditoría | Acceso completo a todas las áreas operativas y administrativas, revisar servicio y respaldos, gestionar todas las cuentas (incluidos administradores), consultar auditoría y restaurar o eliminar definitivamente bajas lógicas |
| Mesero | Mi operación (`/admin/inicio`) | Mesas, Comandas, Salón y reservas | Abrir mesa, registrar sus pedidos y rondas, enviar a cocina, servir, gestionar reservas/espera/clientes y confirmar limpieza de mesas después del cobro |
| Cocinero | Cocina (`/admin/cocina`) | Comandas, Cocina, Recetario | Consultar comandas (solo lectura), consultar recetario/fichas y alérgenos, preparar pedidos por estación y acceder por ruta operativa a producción por lote, temperaturas/incidencias, asistencia y tareas |
| Capitán | Salón y reservas (`/admin/salon`) | Mesas, Comandas, Cocina, Fichas, Salón | Gestionar plano/zonas, reservas, lista de espera, traslados y asignaciones de mesero; consultar Cocina (solo lectura) y Fichas; autorizar cancelaciones de platillos; supervisar turnos/asistencia y verificar tareas |
| Cajero | Caja y cobros (`/admin/caja`) | Mesas, Caja, Comandas, Salón y reservas | Abrir caja, cobrar cuentas servidas, imprimir ticket y cerrar su caja; además cuenta con funciones operativas de servicio en salón (abrir mesas, operar comandas, recibir mesas asignadas, reservas/espera, clientes y confirmar limpieza) |
| Almacén | Control de almacén (`/admin/almacen`) | Almacén, Proveedores | Mantener productos y proveedores; acceder a movimientos/mermas/lotes (desde Control de almacén) y por rutas autorizadas a solicitar/recibir compras, trasladar existencias por área, enviar conteos y registrar asistencia/tareas |

> **Nota sobre la navegación lateral (`ocultar_menu` y menús simplificados):** La barra lateral muestra únicamente los accesos principales de trabajo diario de cada rol. En `admin` y `sistemas`, módulos secundarios (*Puesta en marcha*, *Movimientos y lotes*, *Menú y producción*, *Compras*, *Inventario por área*, *Administración de caja*, *Personal y turnos*, *Limpieza y mantenimiento*, *Clientes y entregas* y *Mis tareas*) se ocultan del `sidebar` (`config/restaurante.php`), pero siguen habilitados y accesibles desde **Mi operación** (`/admin/inicio`), desde las tarjetas de **Pendientes por área** del Dashboard o mediante sus rutas directas.

Todos los roles tienen perfil (`/admin/perfil`). Cambiar contraseña exige la contraseña actual. Los cinco roles operativos (`mesero`, `cocinero`, `capitan`, `cajero`, `almacen`) completan sus tareas (`/admin/mis-tareas`) y registran asistencia (`/admin/personal`). El capitán puede asignar turnos, registrar incidencias de personal y configurar/verificar tareas y equipos, mientras que el reparto de propinas y las autorizaciones financieras (descuentos, gastos externos, devoluciones y revisión de cierres) permanecen exclusivos de administración y Sistemas.

Los cierres, gastos, movimientos y devoluciones del cajero en `/admin/finanzas` se limitan a su propia operación. Las cuentas abiertas y servidas se comparten con caja para permitir la atención y el cobro.

Almacén captura conteos sin cambiar stock. Administración o Sistemas aprueba y concilia en una transacción. Si el stock teórico cambió, la aprobación falla y exige un nuevo conteo; una solicitud aprobada no se aplica dos veces.

El panel técnico informa de respaldos disponibles. Crear y restaurar respaldos conserva las herramientas de consola existentes y su verificación de integridad.

## Verificación

- `FlujosRolesTest`: inicio de los siete roles, menús laterales simplificados (incluidas áreas ocultas en `admin` y `sistemas`), perfil, asistencia, tareas, reservas, turnos, funciones de servicio del cajero, compras, recepción, conteos y aislamiento financiero.
- `SistemasAccesoTotalTest`: verificación de acceso completo de `sistemas` a aprobaciones, finanzas, propinas, configuración y bloqueo de cuentas inactivas/pendientes.
- `FlujoDemoTest`: pedido con cuatro estaciones, segunda ronda, inventario, servicio, cobro, ticket, cierre y mesa disponible tras limpieza.
- `RestauranteAreasTest`: producción con usuario cocinero y operaciones de las distintas áreas.

La suite actual cuenta con 19 archivos de prueba (75 pruebas en total) y requiere MySQL/MariaDB con una base `login_testing` aislada (`phpunit.xml`). Nunca ejecutar `RefreshDatabase` sobre la base operativa.

Para actualizar un proyecto existente ejecutar php artisan migrate. La nueva migración añade solicitudes de conteo sin borrar datos anteriores.
