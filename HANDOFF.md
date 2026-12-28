# HANDOFF.md

Registro de traspaso de trabajo entre sesiones. Seguir las reglas definidas en [AGENTS.md](AGENTS.md#traspaso-de-trabajo-handoffmd).

**Leyenda:** `[ ]` pendiente · `[~]` en curso · `[x]` completado y verificado

> **Política de limpieza (no borrar):** cuando el usuario pida limpiar `HANDOFF.md`, eliminar solo el historial ya cerrado de tareas y notas obsoletas. **Conservar siempre:**
> 1. `## Permisos y autorizaciones acumuladas` (permisos de ejecución del agente y permisos por rol).
> 2. `## Instrucciones y decisiones clave para futuras sesiones` (incluye recuperación del módulo de **Bonos**, métodos de pago/moneda mínima `0.10 Bs`, `sucursales`/`cabinas`, TPV, Air Datepicker, ClockPicker y caché de assets).
> 3. Esta política de limpieza.
> 4. Cualquier tarea `[ ]` o `[~]` que siga pendiente en `## Objetivo actual` / `## Cambios planeados`.
> 5. El resumen vigente en `## Último estado verificado`.

---

## Permisos y autorizaciones acumuladas

> **Regla permanente:** cada vez que el usuario otorgue un permiso o autorización, registrarlo aquí inmediatamente para no volver a preguntarlo en futuras sesiones. Antes de pedir un permiso, consultar esta lista.

> **Regla permanente (marcado inmediato):** cada vez que se cumpla y verifique un paso, objetivo o tarea planeada, marcarlo `[x]` en `HANDOFF.md` en ese mismo momento antes de empezar el siguiente. **No esperar al final** para marcar varios pasos juntos.

### Permisos de ejecución otorgados al agente
- Leer, crear y editar archivos dentro de `tpv-EsteticaySPA` necesarios para la tarea solicitada (`AGENTS.md`, `HANDOFF.md`, `config/`, `app/`, `routes/`, `database/migrations/`, `resources/views/`, `public/`).
- Ejecutar comandos de verificación y diagnóstico en Docker (`tpv_spa_app` y `tpv_spa_mysql`): `php -l`, `php artisan config:clear`, `php artisan view:cache`, `php artisan view:clear`, `php artisan route:list`, `php artisan migrate:status`, `php artisan migrate` (cuando la tarea requiera migración), `php artisan tinker` / scripts PHP de prueba transaccional con **`DB::beginTransaction()` + `DB::rollBack()`** (sin alterar datos reales de forma permanente).
- Ejecutar comprobaciones de sintaxis JS (`node --check public/js/app.js` y scripts inline temporales) y pruebas unitarias locales en Node (limpiando archivos temporales en `/tmp`).
- Consultar la estructura y estado de la BD MySQL (`SHOW COLUMNS`, `SELECT`, pruebas HTTP internas con el kernel de Laravel).
- Ejecutar `git status` / `ls` para verificar el estado del repositorio.
- **Límites que se mantienen:** no hacer `push` remoto, no borrar datos reales ni tablas de BD, y no tocar archivos fuera de la tarea solicitada.

### Permisos por rol en el sistema (`routes/web.php` y controladores)
- **Todos los roles autenticados (`admin`, `recepcionista`, `cajero`, `profesional`):** `/dashboard`, lectura de `clientes`, `citas`, `citas/lista`, `tratamientos`, `productos`. En Agenda/Citas todos ven todas las citas (sin filtro restrictivo por `profesional_id`).
- **`admin`, `recepcionista`:** crear, editar y reprogramar citas (`/citas/create`, `/citas/{cita}/edit`, `/citas/{cita}/reprogramar`).
- **`admin`, `recepcionista`, `profesional`:** cambiar estado de citas (`/citas/{cita}/estado`). Al marcar `realizada` se guarda `profesional_id = auth()->id()` y se limpia si se revierte.
- **`admin`, `recepcionista`, `cajero`:** crear/editar clientes, operar Punto de Venta (`/ventas/tpv`) y ver/registrar ventas (`/ventas`, `/ventas/{venta}`).
- **Solo `admin`:** eliminar clientes/citas, anular ventas, CRUD de tratamientos/categorías/productos/categorías, movimientos de stock, proveedores, empleados, sucursales (`/sucursales`), reportes (`/reportes/*`), configuración, usuarios y copias de seguridad/reset (`/sistema/*`).

---

## Instrucciones y decisiones clave para futuras sesiones

### Módulo de Bonos (eliminado definitivamente)
- Por solicitud del usuario se eliminó por completo el servicio de **Bonos** del código, vistas, rutas, `config/spa.php`, seeders y base de datos.
- Migración aplicada: `2026_12_27_000006_remove_bonos_module.php` (limpió `citas.notas` y `venta_items.descripcion`, eliminó `citas.bono_id` + FK, borró `bono_consumos`, `bonos` y `bonos_plantillas`, y cambió `venta_items.tipo` a `enum('servicio','producto','otro')`).
- Respaldo previo guardado en `storage/app/backups/backup-2026-12-27_091611.zip` (27.3 KB) por si algún día se requiere consultar datos históricos.

### Métodos de pago y moneda (Bolivia)
- **Configurables desde `/configuracion` (pestaña *Moneda & Impuestos*):** columna JSON `configuracion_empresa.metodos_pago` (por defecto `["efectivo","qr"]`). Catálogo central en `ConfiguracionEmpresa::METODOS_PAGO_CATALOGO` (`efectivo`, `qr`, `tarjeta`, `transferencia`, `otro`); helpers `metodosPagoActivos()`, `metodosPagoCatalogoActivos()`, `permitePagoMixto()` (habilita `mixto` automáticamente con ≥ 2 métodos activos).
- **TPV dinámico (`VentaController` + `ventas/tpv`):** valida y renderiza únicamente los métodos activos (+ `mixto` si ≥ 2 activos); con 2 métodos usa botones segmentados, con ≥ 3 usa `<select>`.
- **Estadísticas y tortas (`Dashboard` y `Reportes`):** siempre listan los métodos activos (y cualquier inactivo solo si tuviera monto `> 0`), ordenados de **mayor a menor porcentaje/monto**.
- **BD de pruebas sincronizada:** migración `2026_12_27_000007` convirtió `tarjeta`/`transferencia` → `qr` y `otro` → `efectivo` (el ENUM MySQL conserva los 5 métodos para permitir reactivarlos desde Configuración sin migraciones extra).
- **Moneda mínima en Bolivia:** `0.10 Bs` (10 centavos). En pago mixto, `repartirCentavosEnIndices()` reparte en múltiplos de `0.10 Bs` y asigna cualquier residuo `< 0.10` a una fila no-efectivo (preferentemente `qr`). `step="0.10"` en efectivo y descuento.
- **Pago mixto en TPV:** toggle seleccionable **`Dividir ÷N`** (arranca `false`; divide entre `pagosMixtos.length` y recalcula mientras esté activo). Al editar un monto manualmente (`fijo = true`), desactiva `Dividir ÷N` y reparte el resto en los demás campos no fijados (con 2 pagos siempre actualiza el otro campo) sin perder foco.

### Convenciones de UI, JS y BD
- **Sucursales:** en UI y rutas es `/sucursales`, pero en BD se mantiene la tabla `cabinas` y FK `cabina_id` por compatibilidad con datos y backups.
- **TPV carrito:** sin scroll interno (`.cart` crece natural mostrando ítems, método, mixto, totales y botón **Cobrar**; solo `.tpv-catalog` sticky / `.tpv-products` scrollean en escritorio).
- **Air Datepicker v3.5.3:** `.spa-datepicker` con `<input type="hidden">` (`Y-m-d`) y campo visible `dd/MM/yyyy`, `firstDay: 1`, `toggleSelected: false` y cierre con `if (dp.visible) dp.hide();`.
- **ClockPicker:** usar listeners jQuery `.on('clockpicker.*')` (evitar callbacks de opción `afterShow`/`afterHourSelect`/`afterDone`) y mantener `instalarSyncTickActivo` en `public/js/app.js`.
- **Caché de assets:** versiones actuales `css/app.css?v=19` y `js/app.js?v=16` en `resources/views/layouts/app.blade.php` (incrementar `?v=N` al editar CSS/JS).
- **Stock por sucursal (`producto_stocks`):** cada sucursal (`cabinas`) mantiene su propio `stock_actual` y `stock_minimo` nullable (fallback a `productos.stock_minimo`); `productos.stock_actual` se mantiene sincronizado como total global mediante `Producto::sincronizarStockTotal()`. Backfill inicial asignó todo el stock previo (`269` uds) a `sucursal-1` y `0` a `sucursal-2`. Traspasos usan `movimientos_stock.tipo = 'traspaso'` con `cabina_id` (origen) y `cabina_destino_id` (destino).
- **Uso interno en citas e historial clínico:** `cita_productos` descuenta solo productos activos con `para_uso_interno = true` desde la sucursal elegida y revierte al quitar o eliminar la cita. `cliente_historiales` guarda registros clínicos y planificación del siguiente encuentro (`proximo_encuentro_fecha`/`proximo_encuentro_plan`) con acceso rápido desde `citas/show` y `clientes/show`.
- **Agenda / Citas:** horario de apertura/cierre nullable en `configuracion_empresa` (sin intervalo de citas). Días laborales deshabilitados en Air Datepicker y horas fuera de rango en ClockPicker. En móvil/tablet (`<= 992px`), días pasados agrupados/plegables y tablas responsive con `.table-cards-mobile`.

---

## Objetivo actual

Hacer configurables los **métodos de pago aceptados** (desde Configuración → usados dinámicamente en TPV, Dashboard y Reportes), ordenar todas las estadísticas/tortas de porcentaje **de mayor a menor %**, y limpiar las inconsistencias de `tarjeta`/`transferencia`/`otro` en la BD de pruebas.

## Cambios planeados

- [x] Migración `2026_12_27_000007_add_metodos_pago_to_configuracion_and_sync_test_data.php`: agregar `configuracion_empresa.metodos_pago` (JSON, inicial `["efectivo","qr"]`) y actualizar ventas/pagos de prueba (`tarjeta`/`transferencia` → `qr`, `otro` → `efectivo`) manteniendo invariantes `venta.total === sum(venta_pagos.monto)`.
- [x] Agregar catálogo central y helpers en `app/Models/ConfiguracionEmpresa.php` (`METODOS_PAGO_CATALOGO`, `metodosPagoActivos()`, `metodosPagoCatalogoActivos()`, `permitePagoMixto()`) y validación/UI en `ConfiguracionController.php` + `resources/views/configuracion/edit.blade.php`.
- [x] Hacer dinámico el TPV (`VentaController.php` + `resources/views/ventas/tpv.blade.php`) según los métodos activos configurados (incluyendo pago `mixto` solo si hay ≥ 2 métodos activos).
- [x] Actualizar `DashboardController.php`, `resources/views/dashboard/index.blade.php`, `ReporteController.php` y `resources/views/reportes/ventas.blade.php` para usar los métodos configurados y ordenar **todas** las tortas/estadísticas de `%` de **mayor a menor** (además de agregar `%` y desglose en `reportes/ventas`).
- [x] Actualizar `database/seeders/TestCasesSeeder.php` (quitar venta `otro` para mantener consistencia con la configuración por defecto) y `DemoDataSeeder.php` (si genera `tarjeta`/`transferencia`, usar `efectivo`/`qr`).
- [x] Verificar `php -l`, `view:cache && view:clear`, `node --check`, pruebas transaccionales (activar/desactivar método, cobro TPV aceptado/rechazado), invariantes de BD y HTTP 200 en vistas clave.

---

## Último estado verificado

- **Métodos de pago configurables + orden descendente por `%` + BD limpia:**
  - Migración aplicada: `2026_12_27_000007_add_metodos_pago_to_configuracion_and_sync_test_data.php`. `CONFIG_METODOS=["efectivo","qr"]`; `ventas`: `efectivo=37`, `qr=41`, `mixto=13` (`0` `tarjeta`/`transferencia`/`otro`); `venta_pagos`: `efectivo=18960.00`, `qr=24795.40`; `INVARIANT pagoMismatch=0`.
  - Dashboard (`admin`) ordenado de mayor a menor: Estado de citas `Realizadas 50.0% / Pendientes 15.2% / No asistieron 13.6% / Canceladas 10.6% / Confirmadas 10.6%`; Métodos de pago `QR 54.2% (Bs 15,575.40) / Efectivo 45.8% (Bs 13,155.00)`.
  - Pruebas transaccionales con rollback OK: solo `efectivo` oculta `mixto` y rechaza `qr` (`TX_REJECT_QR=OK`); activar `tarjeta` la muestra y permite cobrar en TPV (`TX_TPV_HAS_TARJETA=YES`, `TX_STORE_TARJETA=OK`). Post-rollback limpio (`["efectivo","qr"]`, `tarjeta_count=0`).
  - `php -l` OK en 8 archivos, `config:clear`, `view:cache && view:clear` OK, `node --check public/js/app.js` + 4 scripts inline OK, HTTP 200 en `/dashboard` (4 roles), `/configuracion`, `/ventas/tpv`, `/reportes/ventas`, `/ventas`.

- **Dashboard — Métodos de pago y Estado de citas con `%`:**
  - `app/Http/Controllers/DashboardController.php`: `donutData` incluye `porcentaje` por estado; `ventasPorMetodo` incluye siempre **`Efectivo`** y **`QR`** (con `0` si no hay ventas), etiqueta históricos (`Tarjeta (hist.)`, `Transferencia (hist.)`, `Otro (hist.)`) solo si tienen monto `> 0`, y expone `ventasMixtasCount` y `totalMetodosPago`.
  - `resources/views/dashboard/index.blade.php`: ambas tarjetas muestran badge de total en cabecera, desglose visual con punto de color, barra de progreso, monto/cantidad y **`%`** (`tabular-nums`), nota de métodos activos (**Efectivo**, **QR** y **Mixto** desglosado), y `%` en los tooltips de Chart.js.
  - Verificación: `php -l` OK, `view:cache && view:clear` OK, `node --check` OK en los 4 bloques `<script>` inline, HTTP 200 en los 4 roles (`admin`, `recepcionista`, `cajero`, `profesional`).
  - Valores verificados en `admin`: Estado de citas `15.2% / 10.6% / 50.0% / 10.6% / 13.6%`; Métodos de pago `Efectivo 45.5%`, `QR 4.3%`, `Tarjeta (hist.) 24.3%`, `Transferencia (hist.) 25.7%`, `Otro (hist.) 0.3%`. En `cajero` (hoy): `Efectivo 82.5%`, `QR 17.5%`.

- **Módulo de Bonos eliminado completamente (código + BD):**
  - Respaldo previo: `storage/app/backups/backup-2026-12-27_091611.zip` (27.3 KB).
  - Migración aplicada: `2026_12_27_000006_remove_bonos_module.php` (`TABLES_WITH_BONO=[]`, `CITAS_HAS_BONO_ID=NO`, `venta_items.tipo="enum('servicio','producto','otro')"`, `CITAS_NOTAS_BONO=0`, `VENTA_ITEMS_DESC_BONO=0`).
  - `grep -rn -i 'bono'` en `app/`, `routes/`, `config/`, `database/seeders/`, `resources/views/`, `public/js/`, `public/css/`: **0 coincidencias**.
  - `php -l` OK en todos los PHP modificados; `config:clear`, `route:clear`, `view:cache && view:clear` OK.
  - `node --check public/js/app.js` y `node --check` en los 15 bloques `<script>` inline renderizados OK.
  - Smoke HTTP: `23/23` rutas devolvieron HTTP 200 con **`BONO_LEAKS=0`**; `/bonos`, `/bonos/create`, `/bonos-plantillas` devolvieron HTTP 404; roles `recepcionista`, `cajero` y `profesional` OK en `/dashboard`, `/citas`, `/clientes`.
  - Invariante de stock: `SUM_PRODUCTOS=306 === SUM_SUCURSALES=306`.

- **Base de datos enriquecida para todos los casos de prueba (`database/seeders/TestCasesSeeder.php`):**
  - Seeder idempotente ejecutado dos veces con snapshots idénticos (`sum_productos = 307 === sum_producto_stocks = 307`). No se borraron datos reales ni historial de bonos (`bonos=18`, `BONOS_STATUS=404`).
  - **Invariantes:** `neg_stock=0`, `mismatch_stock=0`, `mismatch_pagos=0`, `mismatch_citas_total=0`.
  - **Catálogos y usuarios:** `cabinas` (2 activas + 1 inactiva), `users` (13 activos + 1 inactivo `inactivo@estetica.local`, `INACTIVE_LOGIN_BLOCKED=YES`), `proveedores` (10 activos + 1 inactivo), `tratamientos` (21 activos + 1 inactivo + 1 `requiere_cabina=0`).
  - **Productos & Stock:** `venta_solo=19`, `interno_solo=3`, `ambos=3`, `inactivos=1`, `sin_stock_global=1`, `stock_bajo_global=4`. `sucursal-1`: 197 uds (`2` en cero, `1` mínimo custom); `sucursal-2`: 110 uds (`5` en cero, `3` mínimo custom).
  - **Movimientos:** `entrada=29`, `salida=32`, `traspaso=18` (ambas direcciones), `ajuste=2`, `sin_cabina=0`, `con_cita=6`.
  - **Clientes:** `activos=28`, `inactivos=1`, `alergias=5`, `cumple_hoy=1`, `nuevos_hoy=4`, géneros `F/M/O/null`, más 1 cliente vacío (`tc.vacio@estetica.local`).
  - **Citas / Uso interno / Historial:** citas hoy en los 5 estados (`realizada=5`, `confirmada=2`, `pendiente=2`, `cancelada=1`, `no_show=1`), `cita_reprogramaciones=3`, `cita_productos=6`, `cliente_historiales=8` (con/sin cita, próximo encuentro vencido/hoy/futuro con y sin `cita_proxima_id`, timeline múltiple).
  - **Ventas Bolivia (100% del enum):** `efectivo=36`, `qr=4`, `mixto=13` (incluye `efectivo+qr` con `0.10 Bs` y `0.30 Bs`), `tarjeta=19`, `transferencia=18`, `otro=1`. Anuladas: `efectivo=2`, `qr=1`, `mixto=1`, `tarjeta=1`. `ventas_con_cabina=21`, `sin_cabina=70`. `venta_pagos`: `efectivo=49`, `qr=8`, `tarjeta=19`, `transferencia=27`, `otro=1`.
  - **Smoke HTTP:** `28/28` vistas principales devolvieron HTTP 200.

- **UI/UX de Productos & Stock verificado:**
  - Bug corregido en `app/Http/Controllers/ProductoController.php` (`movimientos()`): se agregó `->reorder()` antes de `selectRaw('tipo, COUNT(*) as total')->groupBy('tipo')` para evitar `SQLSTATE[42000]: 1055` (`only_full_group_by`) heredado del `orderByDesc('id')` de la relación `movimientos()`.
  - `php -l app/Http/Controllers/ProductoController.php` OK.
  - `php artisan view:cache && php artisan view:clear` OK.
  - `node --check public/js/app.js` y `node --check` en los 4 bloques `<script>` inline renderizados (`productos/index`, `productos/form`) OK.
  - HTTP 200 en `/productos`, `/productos?stock_bajo=1`, `/productos?sucursal_id=5`, `/productos?sucursal_id=5&stock_bajo=1`, `/productos?uso=venta|interno|ambos`, `/productos/create`, `/productos/1/edit`, `/productos/1/movimientos` (y filtros `?tipo=entrada|salida|ajuste|traspaso`), además de `/productos` con roles `recepcionista`, `cajero` y `profesional`.
  - Conteo de movimientos verificado: `movimientos_conteos(id=1)={"entrada":1,"salida":1}`.
- **Migraciones aplicadas hasta Batch 6:** `2026_12_27_000003_create_producto_stocks_and_sucursal_fields`, `2026_12_27_000004_create_cita_productos_table`, `2026_12_27_000005_create_cliente_historiales_table`. Backfill OK (`producto_stocks=40`, `sum_producto_stocks=269 === sum_productos=269`, `sucursal-1=269`, `sucursal-2=0`).
- **Verificación de nuevas funciones:** `php -l` OK en todos los archivos, `view:cache && view:clear` OK, `node --check public/js/app.js` y JS inline en `/productos`, `/ventas/tpv`, `/citas/1`, `/clientes/23` OK, 13 rutas GET smoke HTTP 200. Pruebas transaccionales con rollback OK: traspaso válido y bloqueo por exceso, venta bloqueada sobre stock y venta válida + anulación reponiendo en la misma sucursal, uso interno en cita (rechaza no interno, descuenta, revierte), historial clínico (crea, visible en cliente y cita, actualiza, elimina). Estado post-rollback limpio (`historiales=0`, `cita_productos=0`, `sum_productos=269`).
- **Dashboard KPI Stock bajo:** tarjeta añadida junto a *Citas de hoy*, *Ventas de hoy* y *Clientes nuevos*, visible para los 4 roles y enlazada a `/productos?stock_bajo=1`.
- **Bonos desactivados con historial intacto:** `BONO_ROUTES=0`, `RECHAZA_VENTA_BONO=YES`, `bonos=18`, `bonos_plantillas=12`, `bono_consumos=4`.
