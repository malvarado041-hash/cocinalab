# Roles y flujos operativos

Administración supervisa las áreas comerciales. Sistemas tiene acceso completo a todas las pantallas y funciones, incluidas operación, inventario, caja, personal, reportes y administración técnica.

| Rol | Inicio | Flujo principal |
| --- | --- | --- |
| Administrador | Operación de hoy | Revisar pendientes, aprobar compras y conteos, revisar cierres y resultados |
| Sistemas | Sistemas | Operar todas las áreas, revisar servicio y respaldos, gestionar usuarios, auditoría y recuperar bajas |
| Mesero | Mi operación | Abrir mesa, registrar pedido, enviar a cocina, servir y confirmar limpieza después del cobro |
| Cocinero | Cocina | Consultar fichas y alérgenos, preparar por estación y registrar producción |
| Capitán | Salón y reservas | Gestionar reservas y asignaciones, supervisar turnos y verificar tareas |
| Cajero | Caja y cobros | Abrir caja, cobrar, generar ticket y cerrar su caja |
| Almacén | Control de almacén | Solicitar compras, recibir las aprobadas, trasladar stock y enviar conteos |

Todos los roles tienen perfil. Cambiar contraseña exige la contraseña actual. Los cinco roles operativos completan sus tareas y registran asistencia. El reparto de propinas y las autorizaciones financieras siguen disponibles para administración y Sistemas.

Los cierres, gastos, movimientos y devoluciones del cajero se limitan a su operación. Las cuentas abiertas se comparten con caja para permitir el cobro.

Almacén captura conteos sin cambiar stock. Administración o Sistemas aprueba y concilia en una transacción. Si el stock teórico cambió, la aprobación falla y exige un nuevo conteo; una solicitud aprobada no se aplica dos veces.

El panel técnico informa de respaldos disponibles. Crear y restaurar respaldos conserva las herramientas de consola existentes y su verificación de integridad.

## Verificación

- FlujosRolesTest: inicio de los siete roles, navegación, perfil, asistencia, tareas, reservas, turnos, compras, recepción, conteos y aislamiento financiero.
- FlujoDemoTest: pedido con cuatro estaciones, segunda ronda, inventario, servicio, cobro, ticket, cierre y mesa disponible tras limpieza.
- RestauranteAreasTest: producción con usuario cocinero y operaciones de las distintas áreas.

La suite requiere MySQL/MariaDB y una base login_testing aislada. Nunca ejecutar RefreshDatabase sobre la base operativa.

Para actualizar un proyecto existente ejecutar php artisan migrate. La nueva migración añade solicitudes de conteo sin borrar datos anteriores.
