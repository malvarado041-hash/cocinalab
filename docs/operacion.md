# Operación de CocinaLab

## Puesta en marcha

Ejecutar `php artisan migrate` y `php artisan serve`. Las migraciones añaden estructura sin borrar registros existentes. La base de pruebas es `login_testing`; nunca ejecutar las pruebas usando la base operativa.

## Preparación de recetas

En Nueva receta, el selector toma directamente los productos activos de `almacen_productos`. Al guardar se crea o reutiliza su ingrediente vinculado, sin modificar stock. Para recetas antiguas sin vínculo, seleccionar el producto correspondiente al editarlas. En cada receta: definir cantidades numéricas, unidades compatibles y las porciones que rinde. No se infieren unidades de datos antiguos: una cantidad sin unidad no es apta para descontar inventario. El precio de venta corresponde a una porción. El costo y margen quedan incompletos hasta completar los ingredientes.

## Servicio e inventario

Crear mesas desde Mesas (capitán, administrador o Sistemas); abrir cuentas desde una mesa libre. Para llevar se usa una etiqueta sin mesa registrada. Mesero opera sus propias cuentas, cajero puede atender tanto caja como servicio de mesas/comandas, capitán puede asignarlas y consultar Cocina en modo lectura, y cocinero opera la preparación en Cocina (y consulta Comandas y Recetario).

Unir y dividir cantidades se permite antes de enviar a cocina. La separación por comensal también está disponible para cuentas servidas pendientes de cobro. Al enviar, los pedidos aparecen en Cocina. Tomar inicia la preparación; Listo descuenta ingredientes una sola vez, dentro de la misma transacción. Si falta stock, unidades o vínculos, el pedido no avanza. Las salidas usan lotes por próxima caducidad; se rechazan lotes vencidos. El stock anterior sin lote sigue disponible sin trazabilidad por lote: registrar los nuevos ingresos con código y caducidad.

Cancelar una cuenta que contiene platos listos clasifica sus consumos como merma y no devuelve existencias. Marcar servida permite cobrarla. La mesa queda ocupada hasta cobrar todas sus cuentas. La división conserva la mesa para que esta permanezca ocupada mientras haya cuentas pendientes.

En Almacén → Movimientos se registran compras, ajustes y mermas. La compra conserva proveedor y precio anterior. Cambiar la unidad de un producto con historial no está permitido. La fecha de la ficha de producto es un dato anterior; las caducidades de cada compra se consultan en Lotes.

## Caja

Cada cajero abre una caja con fondo inicial. El cobro exige una cuenta servida y el importe exacto más la propina declarada, distribuido en efectivo y/o tarjeta. Tarjeta significa registro de un pago realizado en terminal externa; CocinaLab no procesa tarjetas ni almacena sus números. El efectivo recibido calcula cambio. Al cerrar, se compara el contado con fondo + cobros en efectivo. Los pagos confirmados no se editan ni se cobran dos veces.

## Reportes y configuración

Reportes → Ventas y operación filtra fechas locales según la zona del restaurante; la base conserva UTC. El margen por platillo usa el costo capturado al preparar; no representa utilidad neta. Las cuentas anteriores sin consumo registrado muestran costo incompleto. Configuración guarda datos del ticket, horarios y moneda. La moneda se bloquea después del primer cobro para evitar mezclar denominaciones.

## Respaldos y recuperación

Requiere `mysqldump` y `mysql` del cliente de MariaDB/MySQL. Ejecutar `php artisan db:backup`; se generan SQL y SHA-256 en `storage/app/private/backups`, con permisos privados. Copiar ambos a un almacenamiento seguro fuera del servidor. No subirlos a Git ni a `public/`: contienen cuentas y hashes de acceso. El respaldo cubre la base; copiar también `storage/app/public` para conservar las imágenes y resguardar `.env` por separado.

Para recuperar:

1. Probar primero en una base vacía de recuperación, con las variables de conexión apuntando a ella. No usar la base operativa para esta prueba.
2. Poner la aplicación operativa en mantenimiento con `php artisan down` y respaldar su estado previo.
3. Configurar la conexión al destino y ejecutar `php artisan db:restore /ruta/respaldo.sql --confirm-database=nombre_base`. Se exige el checksum original. La confirmación identifica el destino que será reemplazado.
4. Restaurar las imágenes si corresponde, ejecutar `php artisan migrate`, `php artisan optimize:clear` y comprobar acceso, recetas, inventario y cobros.
5. Ejecutar `php artisan up`.

Para automatizar el respaldo en el servidor, configurar el planificador del sistema con la frecuencia y retención apropiadas. No se activa un cron automáticamente.

## Áreas del restaurante

Aplicar `php artisan migrate` antes de abrir los módulos nuevos. Las migraciones añaden estructura y valores iniciales sin inventar precios, costos o existencias. No es necesario volver a ejecutar el seeder.

- **Puesta en marcha:** muestra mesas, precios, costos, inventario y cajero pendientes. Permite asignar precio y rendimiento; las cantidades y unidades se completan desde el editor de recetas.
- **Salón y recepción:** zonas, coordenadas del plano (editables por capitán, administrador o Sistemas), reservas con hora local y prevención de solapamientos, lista de espera y traslado de cuentas. Las mesas cobradas quedan pendientes de limpieza y no se ofrecen como libres hasta confirmar mesa limpia desde Salón (acción disponible para mesero, cajero, capitán, administrador o Sistemas).
- **Comandas:** filtra por defecto las cuentas de la fecha local actual (permitiendo elegir otra fecha o borrar el filtro para consultar todo el historial) y admite rondas mientras la cuenta no esté cobrada ni cancelada. Cada envío incluye únicamente los nuevos platillos. Se puede servir por platillo y separar por comensal al cobrar. Las cancelaciones individuales requieren capitán, administrador o Sistemas y motivo; lo ya consumido se clasifica como merma.
- **Cocina y barra:** estaciones caliente, fría, barra y postres; cada platillo conserva la estación al pedirlo. La pantalla consulta actualizaciones cada diez segundos sin recargar la página (capitán consulta; cocina, administrador y Sistemas avanzan estados). El mesero recibe un aviso dentro de la cuenta cuando hay platillos listos. Cocinero y capitán disponen además de la vista de **Recetario / Fichas** con todas las imágenes guardadas, ingredientes, preparación y alérgenos declarados.
- **Menú y producción:** productos directos de inventario, tamaños, combos, subrecetas y extras. Las composiciones se copian al crearse: editar una base posteriormente no cambia productos anteriores. Para recalcular una composición, editar sus ingredientes. El precio de un extra se captura en el pedido. La producción por lote descuenta ingredientes y da entrada al producto terminado con rendimiento real y costo calculado; usa siempre un lote nuevo.
- **Compras:** el almacén solicita; administración o Sistemas aprueba. Las recepciones parciales actualizan stock, lotes y precios. Las devoluciones retiran del lote de recepción disponible en central. Los pagos son registros de operaciones ya realizadas externamente (registrados por administración o Sistemas), no transferencias bancarias. El saldo considera recepciones, devoluciones y pagos; puede quedar a favor tras una devolución posterior al pago.
- **Inventario por área:** el stock de la ficha es el total del restaurante. El central se calcula restando lo asignado a otras áreas. Los traslados conservan la trazabilidad por lote y no cambian el total. Al asociar un área a una estación, transferir existencias antes del siguiente servicio. Las compras y producciones ingresan al central. Almacén envía solicitudes de conteo sin alterar existencias; administración o Sistemas aprueba y concilia diferencias (o concilia directamente), rechazando un stock teórico que cambió durante la captura.
- **Caja y administración:** propinas separadas de ventas, descuentos autorizados, gastos, ingresos, retiros, devolución de pagos sin alterar el cobro original, arqueo por denominaciones y revisión de cierres. El importe de los pagos incluye la propina declarada. Separar por comensal mueve platillos completos y distribuye el descuento proporcionalmente; conserva los consumos originales. Desde el ticket impreso se incluye acción directa para regresar a caja.
- **Personal:** el empleado registra su entrada y salida y consulta sus turnos. El capitán, administrador o Sistemas asigna horarios sin solapamientos y registra permisos, ausencias o cambios de turno. Administración o Sistemas entrega propinas de una caja origen cerrada desde su caja actual abierta; la entrega se descuenta del efectivo esperado y no puede superar las propinas pendientes ni el efectivo disponible.
- **Limpieza y mantenimiento:** configurar tareas diarias o semanales y generar la lista de la fecha. La generación es manual e idempotente; no hay un cron habilitado. El responsable completa con observaciones y el encargado verifica. Registrar equipos, estados, mantenimiento previsto y temperaturas con rangos configurados por el restaurante. Las lecturas fuera de rango generan incidencias visibles en la aplicación.
- **Clientes y pedidos externos:** guardar clientes, vincular reservas y cuentas y registrar pedidos para recoger o repartir. Crear primero una cuenta de tipo Para llevar. El cargo de envío forma parte del total; el pedido no puede marcarse entregado antes de cobrar. El seguimiento de reparto es interno, sin integración con plataformas ni mensajes automáticos. El consentimiento comercial no autoriza envíos desde esta aplicación.
- **Gerencia:** filtrar hasta 366 días por zona local; consultar ticket medio, ventas por mesero, rotación de mesas, preparación por estación, márgenes, gastos, mermas y alertas. Exportar el resumen en CSV. El resultado operativo estimado excluye impuestos y costos no registrados. No se presenta un resultado completo si faltan consumos históricos. Las propinas se separan de ventas; las devoluciones corresponden a la fecha en que se registran. Los pagos de compras no se vuelven a restar del resultado porque su costo se reconoce al consumir inventario.

Los módulos del menú lateral se simplifican según el rol (`resources/views/admin/partials/sidebar.blade.php` y `ocultar_menu` en `config/restaurante.php`). En `admin` y `sistemas` las áreas ocultas del menú lateral siguen accesibles desde **Mi operación** (`/admin/inicio`) y desde los accesos de pendientes del Dashboard. Las autorizaciones de acciones sensibles siempre se comprueban en el servidor; ocultar un enlace o botón no constituye el control de acceso.

Si se quitan o cancelan platillos, un descuento previo requiere nueva autorización. La auditoría de las áreas guarda acción, responsable e identificadores; no copia formularios ni datos de contacto.

## Validación de la ampliación

La ampliación incluye pruebas de reservas solapadas, traslados a mesas ocupadas, rondas, preparación por área, producción, compras parciales, devoluciones, conteos con stock desactualizado, caja y propinas, permisos, limpieza, pedidos externos y conservación de importes al separar/unir cuentas. La suite completa pasó con 46 pruebas y 287 aserciones en una instancia temporal aislada de MariaDB. No se usó la base operativa para las pruebas destructivas.

Se revisaron en Chromium las doce pantallas de áreas a 360 y 1280 px sin desbordamiento de página ni del contenido principal. Menú, inventario por área y puesta en marcha incluyen paginación. Las pruebas en dispositivos físicos y la conexión con terminales, impresoras o plataformas externas requieren una validación específica de esas integraciones.

## Datos de demostración

En un entorno `local` o `testing` conectado a una base local se puede ejecutar `php artisan demo:preparar`. Debe hacerse un respaldo antes de la primera carga. El comando no borra tablas y una segunda ejecución no reinicia stock ni duplica ventas, usuarios o movimientos.

La carga completa únicamente los precios y vínculos/cantidades/unidades que estaban pendientes. Las medidas ambiguas antiguas se sustituyen por cantidades sintéticas explícitas, conservando una referencia al texto anterior y el respaldo original. No son recetas ni precios aptos para producción. Los registros creados llevan el prefijo `[DEMO]` / `DEMO` y los tickets muestran la leyenda `TICKET DEMO · SIN VALOR COMERCIAL` (el aviso global del panel administrativo se ocultó para mantener limpia la vista operativa).

Crea siete cuentas locales: `DEMO Admin`, `DEMO Sistemas`, `DEMO Mesero`, `DEMO Cocina`, `DEMO Capitan`, `DEMO Cajero` y `DEMO Almacen`. La contraseña inicial de las cuentas nuevas es `DemoCocina2026!`. Estas credenciales son exclusivamente de demostración y no deben desplegarse en un servidor público.

Incluye seis mesas en Salón/Terraza; productos y recetas para caliente, fría, barra y postres; extra y combo; producción por lote; existencias distribuidas por área; reserva y espera; compra solicitada y compra parcial con factura y pago; clientes y pedido externo; venta histórica y cierre de ejemplo; gastos y reparto de propinas; turnos, asistencia, permisos, equipos, temperaturas y tareas. Hay alertas intencionadas de stock bajo, lote vencido y temperatura fuera de rango para practicar su atención.

Los importes de los productos del recorrido principal son: Pollo con arroz $150, Limonada $40, Ensalada $90 y Flan $60. La mesa `DEMO S1` está destinada al recorrido completo. El administrador puede comenzar desde Puesta en marcha y los demás usuarios solo ven las áreas permitidas por su rol.

### Recorrido DEMO verificado

El 20/11/2026 se completó en el navegador el recorrido con cuentas separadas de mesero, cocina y cajero. Registro local resultante: cuenta **#6**, mesa **DEMO S1**, ticket en `/admin/caja/comandas/6/ticket`.

1. Mesero: abrió la mesa para dos comensales y pidió dos pollos con arroz, dos limonadas y una ensalada. Primera ronda: $470.
2. Cocina: recibió y preparó la ronda en caliente, barra y fría. El mesero probó servicio parcial y terminó de servirla.
3. Mesero: agregó un flan como segunda ronda para el comensal 2. Postres lo preparó y el mesero lo sirvió. Consumo total: $530.
4. Cajero: abrió caja con fondo $500; registró $53 de propina y un pago en efectivo por $583, con recibido de $600 y cambio de $17. Se generó el ticket DEMO con sus cuatro líneas.
5. Se confirmó un solo cobro, nueve movimientos de consumo por $74.25 y descuentos de stock coherentes: pollo 0.4 kg, arroz 0.2 kg, agua 0.6 L, azúcar 0.06 kg, limón 0.08 kg, verduras 0.15 kg, leche 0.15 L y un huevo.
6. El cajero cerró la caja #3 con esperado y contado de $1,083 y diferencia cero. La mesa quedó pendiente de limpieza; el encargado puede liberarla desde Salón y reservas. La interfaz ya no la ofrece como libre mientras siga así.

Se revisaron las doce áreas con los datos cargados. Gerencia muestra dos ventas DEMO: $680 de ventas sin propina y $68 de propinas; $97.25 de costo de platillos vendidos, $20 de gastos y $0.30 de merma. Su resultado operativo estimado es $562.45. La otra venta es el ejemplo histórico incluido en la carga; no se cobraron las cuentas antiguas preexistentes.

La revisión corrigió la presentación de mesas reservadas/en limpieza, los botones de envío cuando no hay nuevos platillos y las caducidades del reporte de inventario, que ahora toman los lotes disponibles y usan la zona horaria local. Se muestran las alertas DEMO de lote vencido y de producción próxima a vencer.

Validación automática de aquella revisión: **49 pruebas aprobadas, 349 aserciones**, en la base temporal de pruebas (`login_testing`), incluyendo idempotencia de la carga, flujo por roles, segunda ronda, descuento de inventario, rechazo de doble cobro, ticket y cierre sin diferencias (la suite continuó ampliándose con pruebas de filtro diario de comandas, galería de recetas, acceso total de Sistemas y menús por rol hasta alcanzar **75 pruebas en 19 archivos**). El ticket HTML es imprimible; no se envió un trabajo a una impresora física.
