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
- Commit y `git push` a `origin/main` autorizado explícitamente por el usuario el 2026-12-30 para guardar el estado previo antes de unificar los patrones de `/citas/create` en el resto del sistema.
- **Límites que se mantienen:** no hacer `push` remoto sin solicitud explícita del usuario, no borrar datos reales ni tablas de BD, y no tocar archivos fuera de la tarea solicitada.

### Permisos por rol en el sistema (`routes/web.php` y controladores)
- **Todos los roles autenticados (`admin`, `recepcionista`, `cajero`, `profesional`):** `/dashboard`, lectura de `clientes`, `citas`, `citas/lista`, `tratamientos`, `productos`, y **crear clientes** (`/clientes/create`, `/clientes` `POST`, con botón **Nuevo cliente** visible para todos los roles en Agenda & Citas). En Agenda/Citas todos ven todas las citas (sin filtro restrictivo por `profesional_id`).
- **`admin`, `recepcionista`, `profesional`:** crear, editar y reprogramar citas (`/citas/create`, `/citas/{cita}/edit`, `/citas/{cita}/reprogramar`), cambiar estado (`/citas/{cita}/estado`), registrar productos de uso interno en citas e historial clínico de clientes. Al marcar `realizada` se guarda `profesional_id = auth()->id()` y se limpia si se revierte.
- **`admin`, `recepcionista`, `cajero`, `profesional`:** operar Punto de Venta (`/ventas/tpv`) y **Planes de sesiones** (`/planes`, `/planes/create`, `POST /planes`, `/planes/{plan}`, `POST /planes/{plan}/abonos`). En `/ventas` solo `profesional` no ve el listado general (`403`) y únicamente abre el detalle de las ventas creadas por sí mismo.
- **`admin`, `recepcionista`, `cajero`:** editar clientes (`/clientes/{cliente}/edit`, `PUT/PATCH`) y ver listado completo de ventas (`/ventas`).
- **Solo `admin`:** eliminar clientes/citas, anular ventas, cancelar/reactivar planes (`POST /planes/{plan}/estado`), CRUD de tratamientos/categorías/productos/categorías, movimientos de stock, proveedores, empleados, sucursales (`/sucursales`), reportes (`/reportes/*`), configuración, usuarios y copias de seguridad/reset (`/sistema/*`).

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
- **Caché de assets:** versiones actuales `css/app.css?v=25` y `js/app.js?v=24` en `resources/views/layouts/app.blade.php` (incrementar `?v=N` al editar CSS/JS).
- **Stock por sucursal (`producto_stocks`):** cada sucursal (`cabinas`) mantiene su propio `stock_actual` y `stock_minimo` nullable (fallback a `productos.stock_minimo`); `productos.stock_actual` se mantiene sincronizado como total global mediante `Producto::sincronizarStockTotal()`. Backfill inicial asignó todo el stock previo (`269` uds) a `sucursal-1` y `0` a `sucursal-2`. Traspasos usan `movimientos_stock.tipo = 'traspaso'` con `cabina_id` (origen) y `cabina_destino_id` (destino).
- **Uso interno en citas e historial clínico:** `cita_productos` descuenta solo productos activos con `para_uso_interno = true` desde la sucursal elegida y revierte al quitar o eliminar la cita. `cliente_historiales` guarda registros clínicos y planificación del siguiente encuentro (`proximo_encuentro_fecha`/`proximo_encuentro_plan`) con acceso rápido desde `citas/show` y `clientes/show`.
- **Agenda / Citas:** horario de apertura/cierre nullable en `configuracion_empresa` (sin intervalo de citas). Días laborales deshabilitados en Air Datepicker y horas fuera de rango en ClockPicker. En móvil/tablet (`<= 992px`), días pasados agrupados/plegables y tablas responsive con `.table-cards-mobile`.

---

## Objetivo actual

Crear la vista **Resumen** (`/resumen`) con las columnas *Ingreso, Paciente, Atendido por, Servicio, Número de sesión, Costo del servicio, Cómo fue cancelado y Comentario*, colocarla en el lugar de **Dashboard** en el menú lateral y mover **Dashboard** al último lugar.

## Cambios planeados

- [x] Crear `app/Http/Controllers/ResumenController.php` y ruta `GET /resumen` (`resumen.index`) en `routes/web.php` (todos los roles).
- [x] Crear `resources/views/resumen/index.blade.php` con KPIs, accesos rápidos de fecha (`Hoy`, `7 días`, `Mes`), Air Datepicker, pills de sucursal, filtros por tipo, buscador rápido y tabla responsive con las 8 columnas solicitadas.
- [x] Actualizar `resources/views/layouts/partials/sidebar.blade.php`: **Resumen** en `Principal` y **Dashboard** al final del menú lateral.
- [x] Verificar sintaxis PHP/JS/Blade, HTTP 200 por rol, filtros y orden del menú lateral, y actualizar `HANDOFF.md`.

---

## Último estado verificado

- **Rediseño UI/UX de Resumen (`/resumen`):**
  - [resumen/index.blade.php](resources/views/resumen/index.blade.php): estilos encapsulados `.res-*` en `@push('styles')` (sin alterar `app.css` ni otras vistas): cabecera con switch segmentado (`Hoy` / `7 días` / `Este mes`), 4 KPIs de igual altura, filtros alineados en grid (`height: 36px` uniforme en Air Datepicker, buscador y botones), barra de pills con etiquetas **`TIPO`** y **`SUCURSAL`**, tabla de escritorio con `<colgroup>` proporcional (headers en 2 líneas sin desbordar), borde izquierdo de color por tipo + leyenda (`Venta`, `Abono plan`, `Sesión plan`, `Sin cobrar`), pie **`<tfoot>`** con totales (`ingresos`, `efectivo`, `QR`), comentarios truncados a 2 líneas con tooltip completo y tarjetas móviles limpias tipo recibo (`< 992px`).
  - **Verificación OK:** `view:cache && view:clear`, `ROLE_admin/recepcionista/cajero/profesional=200`, `9/9` asserts HTML en `YES`.

- **Nueva pantalla Resumen (`/resumen`) en lugar de Dashboard + Dashboard movido al final del menú:**
  - **Backend y ruta:** [ResumenController.php](app/Http/Controllers/ResumenController.php) + `GET /resumen` (`resumen.index`) en [routes/web.php](routes/web.php) (todos los roles, incluido `profesional`). Unifica en un solo listado **Ventas / Abonos de plan**, **Sesiones de plan** (sin duplicar ingresos) y **Citas sin cobrar** (excluyendo canceladas/no asistió), con posición ordinal real `X/Y` de cada sesión dentro de su plan y desglose de pago mixto.
  - **Vista:** [resumen/index.blade.php](resources/views/resumen/index.blade.php) con las 8 columnas exactas (**Ingreso**, **Paciente**, **Atendido por**, **Servicio**, **N.º sesión**, **Costo del servicio**, **Cómo fue cancelado**, **Comentario**), KPIs (`Ingresos`, `QR / Otros`, `Sesiones de plan`, `Total registros`), botones rápidos (`Hoy`, `7 días`, `Este mes`), Air Datepicker `Desde`/`Hasta`, filtros por tipo y sucursal (pills de color), buscador sin tildes y tabla responsive `.table-cards-mobile`.
  - **Menú lateral:** [sidebar.blade.php](resources/views/layouts/partials/sidebar.blade.php) ahora tiene **Resumen** en la sección `Principal` y **Dashboard** al final (sección `Panel`).
  - **Verificación OK:** `php -l` en `ResumenController.php` y `routes/web.php`, `view:cache && view:clear`, `ROLE_admin/recepcionista/cajero/profesional=200`, `COLS_OK=8/8`, `SIDEBAR_ORDER`: `resumen=1628 < agenda=1798 < ... < backup=3812 < dash=4002` (`OK=YES`), 8/8 filtros HTTP `200`. Hoy (`2026-12-30`): `ingresos=2450` (`efectivo=2310 + qr=140`), `ventas=8`, `sesiones=2`, `citas=2`, `registros=12`.

- **Texto `Agendar cita` cambiado a `Agendar siguiente cita`:**
  - Actualizadas las 3 apariciones exactas en [citas/form.blade.php](resources/views/citas/form.blade.php) (pestaña superior y botón submit) y [clientes/show.blade.php](resources/views/clientes/show.blade.php) (botón dentro de *Planificación del siguiente encuentro*).
  - **Verificación OK:** `view:cache && view:clear`, `/citas/create` (`HTTP=200`, `OLD_COUNT=0`, `NEW_COUNT=2`) y `/clientes/1` (`HTTP=200`, `OLD_COUNT=0`, `NEW_COUNT=1`).

- **Etiqueta visible del estado `realizada` cambiada a `Asistido`:**
  - Se conservó `'realizada'` como valor interno en BD/ENUM/controladores (sin migraciones ni riesgo para backups), y se actualizaron las etiquetas visibles en [Cita.php](app/Models/Cita.php), [DashboardController.php](app/Http/Controllers/DashboardController.php), [citas/show.blade.php](resources/views/citas/show.blade.php), [citas/index.blade.php](resources/views/citas/index.blade.php), [citas/form.blade.php](resources/views/citas/form.blade.php), [citas/lista.blade.php](resources/views/citas/lista.blade.php), [dashboard/index.blade.php](resources/views/dashboard/index.blade.php), [reportes/indicadores.blade.php](resources/views/reportes/indicadores.blade.php) y [reportes/ventas.blade.php](resources/views/reportes/ventas.blade.php).
  - **Verificación OK:** `php -l` OK, `view:cache && view:clear` OK, 7/7 rutas (`/citas`, `/citas/lista`, `/citas/create`, `/citas/99`, `/dashboard`, `/reportes/indicadores`, `/reportes/ventas`) en `HTTP=200 ASIST=YES OLD=CLEAN`.

- **Buscador siempre visible en Agenda & Citas (`/citas`):**
  - [index.blade.php](resources/views/citas/index.blade.php): el formulario `.agenda-search-group` (`Buscar cliente o teléfono...`) salió de `#agenda-filtros-body` hacia `.agenda-toolbar` (siempre visible en escritorio y móvil, conservando el botón `×` para limpiar y los estilos existentes de `public/css/app.css`). `$cantFiltrosActivos` ahora cuenta solo `estado` y `cabina_id` para el badge del botón **Filtros**.
  - **Verificación OK:** `view:cache && view:clear`, `GET /citas?q=Ana` → `HTTP=200`, `SEARCH_OUTSIDE_FILTROS=YES`, `BADGE_ONLY_ESTADO_SUCURSAL=YES`, `HAS_CLEAR_X=YES`.

- **Avisos y accesos directos de Plan de sesiones activo en TPV y Citas:**
  - **TPV (`/ventas/tpv`):** [VentaController.php](app/Http/Controllers/VentaController.php) (`tpv()`) envía `$planesActivosPorCliente` (planes activos con sesiones o saldo pendientes). [tpv.blade.php](resources/views/ventas/tpv.blade.php) muestra el banner `#tpv-planes-activos` al elegir o precargar un cliente (`?cita_id=`), con enlace directo **`Abrir`** a cada plan y aviso para evitar cobrar dos veces (sin bloquear la venta de productos o servicios aparte).
  - **Citas (`citas/show` + `cambiarEstado`):** [CitaController.php](app/Http/Controllers/CitaController.php) agrega un recordatorio al mensaje `success` al pasar una cita a `realizada` cuando el cliente tiene planes activos pendientes de descuento. [show.blade.php](resources/views/citas/show.blade.php) agrega el botón **`Descontar del plan`** en la cabecera (`#sec-cita-planes`), un tooltip preventivo en **`Cobrar cita`**, aviso ámbar **`Evita cobrar doble`** y borde destacado cuando la cita está `realizada` sin venta ni sesión descontada.
  - **Verificación OK:** `php -l` en `VentaController.php` y `CitaController.php`, `view:cache && view:clear`, `HTTP 200` en `/ventas/tpv`, `/ventas/tpv?cita_id=96`, `/citas/96`, `/citas/99` y `/citas/87`; `INLINE_JS_OK` en `tpv` (1 script) y `citas/99` (2 scripts); `TPV_ASSERTS`: `box=YES`, `data_cli34=YES`, `fn=YES`; `CITA96_ASSERTS` (sin venta): `btn_desc=YES`, `warn_doble=YES`; `CITA99_ASSERTS` (ya tiene `venta_activa=130`): sin aviso de cobro doble; `CITA87_ASSERTS` (ya descontada): `already_linked=YES`, `no_btn_desc=YES`. Prueba transaccional `POST /citas/96/estado` → `realizada`: flash incluye `"Este cliente tiene 1 plan de sesiones activo: si corresponde al paquete, pulsa «Descontar sesión» y no la cobres de nuevo en el TPV."` (`CITA96_POST_ROLLBACK_EST=pendiente`).

- **Planes de sesiones — datos de prueba sembrados + rol `profesional` habilitado:**
  - **Permisos actualizados para `profesional`:** [routes/web.php](routes/web.php), [index.blade.php](resources/views/planes/index.blade.php), [show.blade.php](resources/views/planes/show.blade.php) y [show.blade.php](resources/views/clientes/show.blade.php) (`$puedeCrearPlan`). Ahora `profesional` también puede crear planes (`GET /planes/create`, `POST /planes`), ver el botón **Nuevo plan** desde `/planes` y la ficha de cliente, y registrar abonos (`POST /planes/{plan}/abonos`). Cancelar/reactivar (`POST /planes/{plan}/estado`) sigue siendo solo `admin`.
  - **Seeder idempotente:** [PlanesSesionesTestSeeder.php](database/seeders/PlanesSesionesTestSeeder.php) ejecutado 2 veces (`creados=7, omitidos=0` → `creados=0, omitidos=7`). Planes creados (`#3`–`#9`):
    - `#3` Ana Mamani Quispe — *Limpieza facial profunda · 6 sesiones* (`activo | parcial`, `2/6`, `1` previa, `15%` desc, `cred=220`, abono `400.10` mixto, `saldo=501.90`, cita `#87`).
    - `#4` Beatriz Roca Justiniano — *Drenaje linfático corporal · 10 sesiones* (`activo | parcial`, `3/10`, `2` previas, desc `300`, abono `900` QR + abono `500` efectivo **anulado**, `saldo=1800`, cita `#95`).
    - `#5` Camelo Gilberto — *Hidratación facial premium · 4 sesiones* (`activo | pendiente`, `0/4`, `Bs 0` pagado, `saldo=1044`, cliente con cita `#96` hoy `pendiente`).
    - `#6` Carmen Flores Torrico — *Antiedad con colágeno · 5 sesiones* (`activo | pagado`, `2/5`, `saldo=0`).
    - `#7` Diana Saucedo Aguilera — *Masaje relajante 60 min · 4 sesiones* (`completado | pagado`, `4/4`, `saldo=0`).
    - `#8` Elena Vargas Mendoza — *Exfoliación corporal completa · 6 sesiones* (`cancelado | parcial`, `1/6`, `saldo=1300`).
    - `#9` Valeria Quispe Dorado — *Paquete reductor personalizado · 8 sesiones* (`activo | parcial`, `2/8`, `2` previas, sin tratamiento base, `saldo=1200`, cliente con cita `#99` hoy `realizada`).
  - **Verificación OK:** `php -l` en `PlanesSesionesTestSeeder.php` y `routes/web.php`, `view:cache && view:clear`, `VENTA_PAGO_MISMATCH=0`, `PROF_SHOW_ALL=7/7`, `PROF_HTTP`: `index=200 create=200 show=200 cli1=200 cita96=200 cita99=200 caja=200` (`ventas=403` por restricción existente de `VentaController::index()` para `profesional`), `PROF_UI`: `idx_nuevo=YES`, `show_cobrar_abono=YES`, `show_descontar=YES`, `cli1_nuevo_plan=YES`, `cita96_descontar=YES`, `cita99_descontar=YES`, `show_cancelar_hidden=YES`. Prueba transaccional con rollback de `profesional`: `create=302 created=YES abono=302 saldo_final=200 estado_block=403 venta_propia=200`, `POST_ROLLBACK_PLANES=7`.

- **Módulo de Planes de sesiones (`plan_sesiones`, `plan_sesion_registros`, `plan_sesion_pagos`):**
  - **BD y modelos:** migración `2026_12_30_000001_create_plan_sesiones_tables` aplicada (Batch 11), modelos `PlanSesion`, `PlanSesionRegistro`, `PlanSesionPago` y relaciones en `Cliente` (`planesSesiones`), `Cita` (`planSesionesRegistros`) y `Venta` (`planPago`).
  - **Controlador, rutas y sincronización:** [PlanSesionController.php](app/Http/Controllers/PlanSesionController.php) con 8 rutas `planes.*` en `routes/web.php` (`index`/`show` todos los roles; `create`/`store`/`abonos.store` para `admin`/`recepcionista`/`cajero`; `sesiones.store`/`destroy` para `admin`/`recepcionista`/`profesional`; `estado` solo `admin`). `VentaController::anular()` recalcula el saldo y estado del plan si la venta anulada era un abono.
  - **Vistas e integraciones:** [index.blade.php](resources/views/planes/index.blade.php), [create.blade.php](resources/views/planes/create.blade.php) y [show.blade.php](resources/views/planes/show.blade.php), más enlaces/acciones en `sidebar.blade.php`, `clientes/show.blade.php` y `citas/show.blade.php` (descuento directo de sesión desde una cita).
  - **Ajuste en pago mixto (≥ 3 métodos activos):** en `PlanSesionController.php`, `planes/create.blade.php` y `planes/show.blade.php` ahora se aceptan filas en `0.00` omitiéndolas en `venta_pagos`, se exige al menos 2 formas de pago `> 0`, y `splitMixto` / `splitAbonoMixto` reparten en múltiplos de `0.10 Bs` para cualquier cantidad de métodos `≥ 2`.
  - **Verificación OK:** `php -l` en 12 archivos PHP, `node --check public/js/app.js`, `view:cache && view:clear`, `route:list --path=planes` (`8` rutas), `INLINE_JS_OK=2` (`vm.Script` en `planes/create` y `planes/show`). HTTP por rol: `admin`/`recep`/`cajero` `200` en `index`/`create`/`show`; `prof` `200` en `index`/`show` y `403` en `create`; `clientes/show` muestra el plan activo y `citas/show` carga `200`. Permisos bloqueados: `prof_abono=403`, `prof_estado=403`, `recep_estado=403`, `cajero_sesion=403`. Pruebas transaccionales con rollback OK: creación con `sesiones_previas=1`, descuento `10%`, `credito_previo=100`, abono `200.10` mixto (`total=720`, `saldo=419.90`, `venta_pagos=2`); exceso de abono rechazado; abono adicional `419.90` QR (`saldo=0`, `pagado`); 3 sesiones (`completado`); 4ta sesión rechazada; quitar sesión (`activo`) y re-agregar (`completado`); anular venta del 2do abono (`saldo=419.90`, `parcial`, `activo`); cancelar/reactivar y bloqueo de abono en cancelado; prueba con 3 métodos activos (`MIXTO_1_POS_ERR` y `MIXTO_3MET_OK` con `venta_pagos=2 sum=100.1`). Post-rollback intacto (`planes=0`, `reg=0`, `pagos=0`, `ventas=109`, `metodos_pago=["efectivo","qr"]`).

- **Toggle de estado `Activo` / `Inactivo` con un clic en todo el sistema (`css/app.css?v=25`, `js/app.js?v=24`):**
  - **Backend centralizado:** [EstadoController.php](app/Http/Controllers/EstadoController.php) + ruta `POST /estado/{recurso}/{id}` (`estado.toggle`) en `routes/web.php`, con whitelist y permisos por rol (`clientes`: `admin`/`recepcionista`/`cajero`; resto: solo `admin`). Impide desactivar la propia cuenta (`422`).
  - **Frontend reutilizable:** partial [estado_toggle.blade.php](resources/views/layouts/partials/estado_toggle.blade.php), estilos `.spa-estado-toggle` en `public/css/app.css` y handler `fetch` con CSRF y toast en `public/js/app.js` (sin recargar la página ni perder filtros/scroll).
  - **Integrado en 10 vistas:** `clientes/index`, `clientes/show`, `tratamientos/index`, `tratamientos/categorias`, `productos/index`, `productos/categorias`, `proveedores/index`, `empleados/index`, `usuarios/index` y `cabinas/index` (los modales de edición en `categorias-tratamientos`, `categorias-productos` y `sucursales` leen el estado vivo de `data-estado-key`).
  - **Verificación OK:** `php -l` en `EstadoController.php` y `routes/web.php`, `node --check public/js/app.js`, `view:cache && view:clear`, `ADMIN_VIEWS_200=10/10`, `HAS_TOGGLE_BTN=10/10`, `PROF_TOGGLE_BTNS=0`, `INVALID_RES=404`, `SELF_DEACTIVATE=422`, `PROF_CLI=403`, `PROF_TRAT=403`, `RECEP_CLI=200 TOGGLED=YES`, `RECEP_TRAT=403`, `ADMIN_TOGGLES=6/6`, rollback intacto (`POST_ROLLBACK_CLI_ACTIVO=1`).

- **Posición de scroll persistente en `.spa-sidebar` (`public/js/app.js?v=23`, `resources/views/layouts/app.blade.php`):**
  - Guarda `sidebar.scrollTop` en `sessionStorage` (`spa_sidebar_scroll`) al hacer clic en cualquier enlace del menú, al hacer scroll (debounce `60ms`) y en `pagehide`, restaurándolo de inmediato al cargar la nueva vista y al abrir el drawer móvil. Si no existe valor guardado, hace `scrollIntoView({ block: 'nearest' })` al enlace `.nav-link.active`.
  - **Verificación OK:** `node --check public/js/app.js`, `view:cache && view:clear`, `GET /reportes/indicadores` → `HTTP=200 APP_JS_V23=YES`.

- **Indicadores — rango de año de nacimiento de clientes (`app/Http/Controllers/ReporteController.php`, `resources/views/reportes/indicadores.blade.php`):**
  - Añadida tarjeta **Rango de año de nacimiento de clientes** agrupada automáticamente en tramos de 5 años (`intdiv($anio, 5) * 5`) con badges de rango total (`1984 – 1999`), edad promedio, clientes con/sin fecha, gráfico de barras Chart.js (`#cNac`) con tooltip en `%`, y desglose lateral con barras de progreso y etiqueta **`Mayoría`**.
  - **Verificación OK:** `php -l ReporteController.php`, `view:cache && view:clear`, `GET /reportes/indicadores` → `200`, `6/6` asserts HTML en `YES`, `INLINE_JS_OK=1/1` (`vm.Script`). Datos actuales: `1980–1984: 1 (3.3%)`, `1985–1989: 10 (33.3%)`, `1990–1994: 12 (40%)`, `1995–1999: 7 (23.3%)`, `30 con fecha`, `1 sin fecha`.

- **Formulario de clientes — apellido obligatorio, redes sociales y ciudades de Bolivia (`app/Http/Controllers/ClienteController.php`, `resources/views/clientes/form.blade.php`):**
  - **Apellido obligatorio:** `'apellido' => 'required|string|max:100'` con mensaje `'El apellido es obligatorio.'` en `ClienteController::validar()`, etiqueta `Apellido *`, `required` y feedback `.is-invalid`.
  - **¿Cómo nos conoció?:** pills checkbox multi-selección (`Instagram`, `Facebook`, `TikTok`, `WhatsApp`, `Google Maps`, `Recomendación`/`Referido`, `Pasó por el local`/`Walk-in` y **`Otro`** con campo de texto), guardados unidos por `, ` en `como_nos_conocio` (`max:100`). Valores previos fuera de la lista se conservan automáticamente en `Otro`.
  - **Ciudad (Bolivia):** pills checkbox de selección única desmarcable (`La Paz`, `Santa Cruz de la Sierra`, `Cochabamba`, `El Alto`, `Sucre`, `Oruro`, `Potosí`, `Tarija`, `Trinidad`, `Cobija` y **`Otra`** con campo de texto). Valores previos personalizados se conservan en `Otra`.
  - **Verificación OK:** `php -l ClienteController.php`, `view:cache && view:clear`, `GET /clientes/create` y `/clientes/26/edit` → `200`, `6/6` asserts HTML en `YES`, `INLINE_JS_OK=2/2`, pruebas transaccionales con rollback: `TX_NO_APELLIDO=302 ERR=El apellido es obligatorio.`, `TX_OK=302 COMO=Instagram, TikTok CIUDAD=Cochabamba`, `ROLLBACK_COUNT=31===31`.

- **Fecha de nacimiento en el mismo calendario Air Datepicker por partes (`Día → Mes → Año`) (`public/js/app.js?v=22`, `public/css/app.css?v=24`, `resources/views/clientes/form.blade.php`):**
  - Mantiene el mismo `.input-group.spa-datepicker` (con `data-birthdate-flow="1"`) y el tema visual de Air Datepicker v3 en español.
  - Cabecera de pasos integrada dentro del popup (`.spa-bdp-steps`: **`1 Día` → `2 Mes` → `3 Año`**) clicable para regresar a cualquier parte, más subtítulo guía (`.spa-bdp-caption`).
  - **Paso 1 (`days`):** cuadrícula limpia `1–31` (referencia `Lun 1 Ene 2001`, sin días vacíos ni encabezados confusos). **Paso 2 (`months`):** 12 meses (`Enero`–`Diciembre`). **Paso 3 (`years`):** décadas navegables con `<`/`>` (por defecto `1990–2001`, años futuros deshabilitados); al elegir año ajusta día si el mes/año tiene menos días (p. ej. bisiestos), bloquea fechas futuras, selecciona la fecha en Air Datepicker (`dd/MM/yyyy` + `Y-m-d` en hidden), actualiza badge de edad y cierra el calendario. Botón `Limpiar` incluido.
  - **Verificación OK:** `node --check public/js/app.js`, `view:cache && view:clear`, `GET /clientes/create`, `/clientes/1/edit` y `/citas/create` → `200`, `8/8` asserts HTML en `YES` (incl. `CITAS_CREATE_UNAFFECTED=YES`), `INLINE_JS_OK=2/2` (`vm.Script`).

- **Paridad completa de `/citas/create` extendida al resto del proyecto (`css/app.css?v=23`, `js/app.js?v=21`):**
  - **Estilos y JS compartidos (`public/css/app.css`, `public/js/app.js`, `resources/views/layouts/app.blade.php`):**
    - Corregido bug CSS: `.spa-radio-pill > span` y `.spa-radio-pill:hover > span` (antes selector descendiente `.spa-radio-pill span` inflaba `.spa-branch-dot` dentro de pills con color).
    - Corregido `.agenda-search-box > i` y añadido estilo `.agenda-search-box .spa-search-clear` para botón `×` de búsqueda en agenda/lista.
    - Actualizado `.spa-float-nav` al estilo visual oscuro/pill de `#cf-float-nav` + protección `overflow-x: clip` en contenedores principales y `padding-bottom: 64px` cuando hay `.spa-float-nav`.
    - `.spa-tabs` ahora activa automáticamente la pestaña cuando el URL trae hash (ej. `/configuracion#tab-moneda`).
    - `[data-spa-filter-toggle]` ahora cierra el panel desplegable también con tecla `Escape` o clic fuera.
  - **Catálogos y personas:**
    - `tratamientos/index`: filtro plegable `#trat-filter-panel` con pills de color por categoría y `×`.
    - `tratamientos/form`: pills desmarcables de categoría (`<= 12`) + preview de duración `h/min`.
    - `clientes/form`: pills desmarcables de género + `#cli-form-float-nav` (`d-lg-none`: `1 Datos`, `2 Dirección`, `3 Notas`).
    - `clientes/show`: alerta `.spa-allergy-note`.
    - `empleados/index`: filtro plegable `#emp-filter-panel` con pills de rol y `×`.
    - `empleados/form` y `usuarios/form`: pills de rol con iconos.
    - `productos/form`: pills de sucursal inicial con color dot y `.spa-branch-pill` para distribución actual.
    - `caja/index`: ajuste responsive `flex-wrap` en formulario de confirmación.
  - **`citas/show`, `configuracion/edit`, `dashboard/index`, `citas/index`, `citas/lista` y `productos/index`:**
    - `citas/show`: pills de sucursal con color en uso interno, botón **`Usar`** con ancho `col-md-2`, y **fix real** en `actualizarStockUsoInterno()` (`if (selC)` → `if (cabId)`) para que el stock disponible y bloqueo del botón funcionen al usar radio pills.
    - `configuracion/edit`: pills `.spa-radio-pill` para `formato_moneda` y `dias_laborales[]`.
    - `dashboard/index`: IDs `#dash-kpis`, `#dash-graficos`, `#dash-citas` + `#dash-float-nav` (`d-lg-none`: `1 Resumen`, `2 Gráficos`, `3 Citas`).
    - `citas/index` y `citas/lista`: botón `×` (`.spa-search-clear`) dentro de `.agenda-search-box` cuando hay búsqueda activa.
    - `productos/index`: toolbar compacta con filtro plegable `#prod-filter-panel` (categoría, pills de sucursal con color, uso y stock bajo + badge contador `.filtros-badge` + `×`), `#prod-float-nav` (`d-lg-none`: `1 Resumen`, `2 Filtros`, `3 Lista`) y **pills de sucursal con color y stock vivo** (`#mStockCabinaPills`, `#tOrigenPills`, `#tDestinoPills`) en los modales Mover stock y Traspasar (fallback `<select>` si `> 6`).
  - **Verificación OK:** `node --check public/js/app.js`, `view:cache && view:clear`, `HTTP_200=31/31` (`admin`), `ROLE_recepcionista=5/5`, `ROLE_cajero=5/5`, `ROLE_profesional=5/5`, `ASSERTS=15/15`, `INLINE_JS_OK=14/14` (`vm.Script`).

- **Paridad interactiva real con `/citas/create` (componentes reutilizables) en `/ventas/tpv`, `/citas/{id}`, `/clientes/{id}` y `/productos/create|edit`:**
  - **Componentes globales (`public/css/app.css?v=22`, `public/js/app.js?v=20`, `resources/views/layouts/app.blade.php`):**
    - `SpaUI.initClientPicker(opts)`: buscador desplegable de clientes sin tildes (nombre/teléfono/correo), navegación por teclado (`↑/↓/Enter/Esc`), conteo vivo, tarjeta seleccionada con iniciales, botones `Cambiar` / `Quitar`, banner de alergias/contraindicaciones y toast en `.spa-topbar`.
    - `.spa-pill-group` / `.spa-radio-pill` + `SpaUI.initRadioPillToggle(selector)`: pills de sucursal con color dot y checkmark (desmarcables al volver a pulsar).
    - `.spa-mini-fab` + `.spa-mini-fab-cnt`: mini flotante circular con contador animado.
    - `SpaUI.initFloatNav(selector)` (declarativo vía `data-spa-float-nav`): barra flotante de pasos/secciones con círculos numerados, scroll-spy activo y auto-ocultado cuando Air Datepicker o ClockPicker están abiertos.
  - **`/ventas/tpv` (`app/Http/Controllers/VentaController.php` + `resources/views/ventas/tpv.blade.php`):**
    - Client picker idéntico a `/citas/create` (cargando `email` y `alergias`, con enlace rápido `+ Nuevo cliente`, `Cambiar`, `Quitar` a *Cliente eventual* y bloqueo limpio si viene de una `cita_id`).
    - Sucursal de venta/stock como pills de color (fallback `<select>` si `> 6`).
    - `#tpv-float-nav` (`1 Catálogo` → `2 Cliente` → `3 Carrito`) sobre `.tpv-mobile-bar` en `< 992px` con puntos verdes `.is-done`, y `#tpv-mini-cart` circular en escritorio (`>= 992px`) con pop animado al agregar ítems.
  - **`/citas/{id}` (`resources/views/citas/show.blade.php`):** `#cita-show-float-nav` en `< 992px` (`1 Cita`, `2 Servicios`, `3 Uso int.`, `4 Clínico`) y pills de sucursal con color desmarcables en el modal Reprogramar.
  - **`/clientes/{id}` (`resources/views/clientes/show.blade.php`):** `#cli-show-float-nav` en `< 992px` (`1 Perfil`, `2 Clínico`, `3 Citas`) y botón `Hoy` alineado a `Fecha *` en el modal de historial clínico.
  - **`/productos/create` y `/productos/{id}/edit` (`resources/views/productos/form.blade.php`):** `#pf-float-nav` (`1 Datos`, `2 Precios`, `3 Stock`, `4 Estado`).
  - **Verificación OK:** `php -l VentaController.php`, `node --check public/js/app.js`, `view:cache && view:clear`, HTTP 200 en `/ventas/tpv`, `/ventas/tpv?cita_id=46`, `/citas/46`, `/clientes/1`, `/productos/create`, `/productos/1/edit` y `/citas/create`, `14/14` asserts HTML/JS en `YES`, `INLINE_JS_OK=10/10` (`vm.Script`).

- **Patrones de `/citas/create` extendidos al resto del sistema:**
  - **Commit previo creado:** `25b81a7` en `main` (`Mejora UX en /citas/create, roles de agenda, inicio en citas y cierre de caja`). `git push origin main` quedó detenido esperando credenciales HTTPS (`Username for 'https://github.com':`); pendiente de ejecutar por el usuario desde su terminal.
  - **Fundación compartida (`app/Support/Formato.php`, `public/css/app.css`, `public/js/app.js`, `resources/views/layouts/app.blade.php`):**
    - Helper PHP `App\Support\Formato::duracion($min)` (`0 min`, `45 min`, `1 h`, `1 h 30 min`).
    - `window.SpaUI` en `public/js/app.js`: `formatearDuracion`, `normalizarTexto`, `scrollAlTope`, `toast`, `resaltar`, `usarFechaHoraActual`, `initBuscadorRapido` + delegación declarativa (`data-spa-ahora-fecha`/`hora`, `data-spa-filter-toggle`, `data-spa-quick-search`, `data-spa-jump`) + auto-guía en primer `.is-invalid` del servidor + sync `--spa-vv-top` y `--spa-kb-gap`.
    - Toast pill global `#spa-toast` centrado verticalmente en `.spa-topbar` (los flashes `session('success'|'error')` ya no empujan el layout).
    - Caché actualizada a `css/app.css?v=21` y `js/app.js?v=19`.
  - **Citas:** `citas/show` (duración `h/min` + botón `Usar fecha y hora actual` alineado a `Nueva fecha *` en el modal Reprogramar) y `citas/form` (`formatearDuracion` en tarjetas y filas seleccionadas). `citas/index` y `citas/lista` ya contaban con pills de sucursal/estado y filtros plegables.
  - **TPV, Ventas y Caja:** `ventas/tpv` (duración `h/min`, búsqueda sin tildes, toast en header al agregar/error, guía visual en pago mixto); `ventas/index` (`cabina` en eager load de `VentaController::index`, `.spa-branch-pill`, buscador rápido sin tildes); `ventas/show` (`.spa-branch-pill`); **`caja/index`** rediseñado completamente con `.spa-card`, `.spa-stat`, pills de sucursal con color, `.table-cards-mobile`, `step="0.10"` y badges de estado.
  - **Clientes, Tratamientos y Productos:** `clientes/index` (buscador rápido con `×` + badge `Alergias`), `tratamientos/index` (duración `h/min` + buscador con `×` y botón quitar filtro), `tratamientos/form` (preview vivo de duración `h/min`), `productos/movimientos` (`.spa-branch-pill` con color por sucursal), `productos/categorias` (`.table-cards-mobile`).
  - **Resto de CRUD y formularios:** eliminados los 9 bloques duplicados de errores (`layouts.partials.errors` / alert duplicado en `configuracion/edit`), buscadores rápidos sin tildes con `×` en `empleados/index`, `proveedores/index` y `usuarios/index`, y `.spa-branch-pill` en `cabinas/index`.
  - **Verificación OK:** `php -l` en `Formato.php` y `VentaController.php`; `node --check public/js/app.js`; `view:cache && view:clear`; `FMT=0 min | 45 min | 1 h | 1 h 30 min | 2 h 5 min`; `ADMIN_HTTP_200=31/31`; `ROLE_recepcionista=4/4`, `ROLE_cajero=4/4`, `ROLE_profesional=4/4`; `CITA_ID=46 CITA_SHOW_AHORA=YES`; `DUP_ERRORS_REMAINING=0`; `INLINE_JS_OK=18/18` (`vm.Script`).

- **Botón `Usar fecha y hora actual` junto a `Fecha *` (`/citas/create`, `resources/views/citas/form.blade.php`):**
  - Eliminados `.cf-ahora-bar` y `.cf-ahora-hint` (*"Llena ambos campos con hoy y ahora (redondeado a 5 min)."*).
  - `#btn-fecha-hora-ahora` quedó como un solo botón compacto (`.cf-btn-ahora`: `padding: .16rem .52rem; font-size: .7rem; white-space: nowrap;`) alineado a la derecha dentro de `.cf-label-row` de **`Fecha *`**; `Hora inicio *` y `Sucursal *` usan también `.cf-label-row` (`min-height: 22px`) para mantener los inputs nivelados.
  - **Verificación OK:** `view:cache && view:clear`, HTTP 200 en `/citas/create`, `/citas/create?sin_cita=1` y `/citas/1/edit`, `5/5` asserts HTML/CSS en `YES`, `INLINE_JS_OK=3/3` (`vm.Script`).

- **Toast en barra header y scroll al vaciar tratamientos (`/citas/create`, `resources/views/citas/form.blade.php`):**
  - **Toast `#cf-toast` a la altura de `.spa-topbar`:** reposicionado de debajo del header a centrado verticalmente dentro de `.spa-topbar` (`top: calc(var(--cf-vv-top, 0px) + var(--spa-topbar-h) / 2)`, `max-height: calc(var(--spa-topbar-h) - 8px)`, `border-radius: 999px`). En escritorio se centra sobre el área principal (`left: calc(var(--spa-sidebar-w) + (100vw - var(--spa-sidebar-w)) / 2)`) y en `<= 992px` se centra en pantalla (`left: 50%`, `max-width: min(320px, calc(100vw - 24px))`). `syncKbGap()` actualiza también `--cf-vv-top` desde `visualViewport.offsetTop`.
  - **Vaciar tratamientos → inicio de Tratamientos:** `#btn-vaciar-trats` ahora limpia `volverAResumen = null` y llama a `scrollAlTope(secTratamientos)` tras vaciar la lista.
  - **Verificación OK:** `view:cache && view:clear`, HTTP 200 en `/citas/create`, `/citas/create?sin_cita=1` y `/citas/1/edit`, `7/7` asserts HTML/CSS en `YES`, `INLINE_JS_OK=3/3` (`vm.Script`).

- **Guía visual desde Resumen, reubicación de fecha/hora actual y desmarcar sucursal (`/citas/create`, `resources/views/citas/form.blade.php`):**
  - **Ayuda visual en los 5 campos faltantes:** los botones de `#cf-summary` (`cliente`, `tratamientos`, `fecha`, `horario`, `sucursal`) ahora aplican `.cf-attention` y muestran un badge flotante animado `.cf-guide-tip` directamente sobre el control exacto (`Elige un cliente aquí`, `Busca o toca un tratamiento`, `Elige la fecha aquí`, `Elige la hora aquí`, `Elige una sucursal aquí`), sin desplazar el layout. Se desaparece al interactuar o tras `3.2s`.
  - **Atajo `Usar fecha y hora actual` reubicado:** `#btn-fecha-hora-ahora` salió de la cabecera de Step 3 a una franja `.cf-ahora-bar` directamente debajo de `Fecha` y `Hora inicio` (en `col-12 col-xl-8`, junto a `Sucursal` en escritorio), con texto claro **`Usar fecha y hora actual`** y nota explicativa *"Llena ambos campos con hoy y ahora (redondeado a 5 min)."*
  - **Desmarcar sucursal:** volver a pulsar la pill de sucursal ya seleccionada (`input[name="cabina_id"]`) la desmarca vía `pointerdown` + `click` y actualiza inmediatamente el Resumen y el punto de estado del Paso 3.
  - **Verificación OK:** `view:cache && view:clear`, HTTP 200 en `/citas/create`, `/citas/create?sin_cita=1` y `/citas/1/edit`, `7/7` asserts HTML/CSS en `YES`, `INLINE_JS_OK=3/3` (`vm.Script`).

- **Flotantes restaurados al cerrar ClockPicker (`/citas/create`, `resources/views/citas/form.blade.php`):**
  - Causa: `click` reevaluaba a los `80ms`, pero ClockPicker tarda `~175ms` en cerrar el popover (`done()` / `hide()`), dejando `#cf-float-nav` y `#cf-mini-sel` con `.is-hidden`.
  - Solución: listeners directos en `.clockpicker` para `clockpicker.afterShow`, `clockpicker.afterHide` y `clockpicker.afterDone`, llamada a `programarFloatNav()` en `change` de `hora_inicio`/`fecha_iso`, `pickerAbierto()` comprobando todos los `.clockpicker-popover`, y reevaluación tardía (`260ms`) tras `click`/`touchend` y `Escape`.
  - **Verificación OK:** `view:cache && view:clear`, HTTP 200 en `/citas/create`, `/citas/create?sin_cita=1` y `/citas/1/edit`, `CP_EVENTS=YES`, `MULTI_POPOVER=YES`, `LATE_RECHECK=YES`, `INLINE_JS_OK=3/3`.

- **Ajustes finales de UX en `/citas/create` (`resources/views/citas/form.blade.php`):**
  - **`Vaciar` siempre a la derecha:** añadida clase `ms-auto` al contenedor de `Ver catálogo` / `Vaciar` en `.cf-sel-header`.
  - **Sin retorno automático en Cliente:** quitado `data-return-summary="cliente"` y `regresarAResumenSiAplica('cliente')` para que siempre se puedan revisar las alergias/contraindicaciones al elegir cliente (se mantiene auto-retorno en `fecha`, `horario` y `sucursal`).
  - **Barra de 4 pasos más delgada:** `padding: 3px` en `.cf-float-nav`, sin `min-height`, `.cf-float-step` con `padding: 5px 10px` (escritorio) / `5px 6px` (tablet) / `5px 4px` (móvil), `font-size: .75rem`–`.71rem` y círculo `17×17px` / `16×16px`; ajustados `#form-cita { padding-bottom: 58px; }` y `bottom` de `#cf-mini-sel` (`44px` / `42px`).
  - **Quitar filtro de tratamientos en un toque:** añadido botón `#btn-clear-filtro` (`×`) junto a `#btn-toggle-filtros`, visible solo cuando hay categoría activa (`aplicarCategoriaFiltro('all', 'Filtros', '')`).
  - **Resaltado llamativo desde Resumen:** al entrar a **Cliente** o **Tratamientos** desde los botones de `#cf-summary`, `resaltarInput()` aplica un pulso ámbar `.cf-attention` sobre `#cliente-search` o `#trat-search` (se detiene al interactuar o tras `2.4s`).
  - **Verificación OK:** `view:cache && view:clear`, HTTP 200 en `/citas/create`, `/citas/create?sin_cita=1` y `/citas/1/edit`, `7/7` asserts HTML/CSS en `YES`, `INLINE_JS_OK=3/3` (`vm.Script`).

- **Barra flotante de pasos ajustada a tamaño intermedio (`/citas/create`, `resources/views/citas/form.blade.php`):**
  - Vuelve al formato horizontal tipo pill (`border-radius: 999px`, `padding: .26rem`), con `width: min(540px, calc(100vw - 14px))` y `min-height: 40px` en `< 992px` (y `min(460px, ...)` / `min-height: 38px` en escritorio), sin el apilado alto anterior. Ajustados `#form-cita { padding-bottom: 72px; }` y `bottom` de `#cf-mini-sel` (`58px` / `56px`).
  - **Verificación OK:** `view:cache && view:clear`, `HTTP=200` en `/citas/create`, `MIN_H_38=YES`, `MIN_H_40=YES`, `NO_STACKED=YES`.

- **Sin retorno automático en Tratamientos y barra de pasos más grande (`/citas/create`, `resources/views/citas/form.blade.php`):**
  - Eliminado el retorno automático a Resumen al agregar un tratamiento (`cambiarCantidadTrat()` y `btnIr` de `#sum-trats-box.is-missing`), para poder elegir múltiples tratamientos y volver luego con el paso **`4 Cobrar`**. Se mantiene el retorno automático para campos de selección única (`cliente`, `fecha`, `horario`, `sucursal`).
  - Barra `#cf-float-nav` ampliada tipo tab-bar (`border-radius: 18px` / `16px` móvil, `width: min(600px, calc(100vw - 12px))` en `< 992px` y `min(500px, ...)` en escritorio): botones `.cf-float-step` con `min-height: 46px` en escritorio y `min-height: 52px` apilados (círculo `22×22px` + etiqueta legible + punto verde de completado en la esquina) en `< 992px`.
  - Ajustados `#form-cita { padding-bottom: 86px; }` y `bottom` de `#cf-mini-sel` para no solaparse con la nueva altura.
  - **Verificación OK:** `view:cache && view:clear`, HTTP 200 en `/citas/create` y `/citas/create?sin_cita=1`, `5/5` asserts HTML/CSS en `YES`, `INLINE_JS_OK=2/2` (`vm.Script`).

- **Barra flotante de pasos a ancho aprovechado (`/citas/create`, `resources/views/citas/form.blade.php`):**
  - `.cf-float-nav` ampliada a `width: min(560px, calc(100vw - 16px))` en `< 992px` y `min(460px, calc(100vw - var(--spa-sidebar-w) - 140px))` en escritorio, con `.cf-float-steps` en CSS Grid equitativo (`repeat(4, minmax(0, 1fr))` en `< 992px` / `repeat(3, minmax(0, 1fr))` en escritorio), botones a ancho completo (`width: 100%; justify-content: center;`) y mayor padding táctil.
  - **Verificación OK:** `view:cache && view:clear`, HTTP 200 en `/citas/create` y `/citas/create?sin_cita=1`, `GRID_3=YES`, `GRID_4=YES`, `WIDTH_MOBILE=YES`.

- **Duración en horas/min, color de sucursal en Resumen y limpieza de botones (`/citas/create`, `resources/views/citas/form.blade.php`):**
  - Añadido helper `formatearDuracion(totalMin)` (`0 min`, `45 min`, `1 h`, `1 h 30 min`, `2 h 5 min`).
  - En **Seleccionados en esta cita** (`#sec-trat-sel`): añadido badge `#sel-total-time` con el tiempo total sumado (oculto si hay 0 servicios).
  - En **Resumen** (`#sum-duracion`): el tiempo estimado ahora se muestra en horas y minutos (`1 h 30 min · 2 servicios`).
  - En **Resumen** (`#sum-sucursal`): la sucursal seleccionada ahora mantiene su color identificador en una pill `.cf-sum-branch` con borde y punto `.cf-branch-dot` de `cab.color`.
  - Quitadas las flechas izquierda/derecha (`#cf-float-prev` / `#cf-float-next` y CSS `.cf-float-arrow`) de `#cf-float-nav`, dejando únicamente los pasos clickeables (`1 Cliente`, `2 Tratamientos`/`Trat.`, `3 Horario`/`Sucursal`, `4 Cobrar`).
  - Quitado el botón **`Entendido, ir a tratamientos`** (y CSS `.cf-allergy-btn`) dentro de `#client-allergy-note`.
  - **Verificación OK:** `view:cache && view:clear`, HTTP 200 en `/citas/create`, `/citas/create?sin_cita=1`, `/citas/1/edit` y `/citas/9/edit`, `6/6` asserts HTML en `YES`, `INLINE_JS_OK=4/4` (`vm.Script`), `FMT_TEST=0 min | 45 min | 1 h | 1 h 30 min | 2 h 5 min`.

- **Flechas `←`/`→`, paso `Cobrar`, mini flotante, toast, hora vacía y redondeo a 5 min (`/citas/create` + ClockPicker):**
  - **Barra flotante `#cf-float-nav` (`resources/views/citas/form.blade.php`):** flechas cambiadas a izquierda/derecha (`bi-arrow-left` / `bi-arrow-right`) y paso 4 renombrado a **`Cobrar`**.
  - **Mini flotante discreto `#cf-mini-sel`:** botón circular compacto (`40×40px` escritorio / `38×38px` móvil) con icono `bi-bag-check` y burbuja contadora de tratamientos seleccionados (verde cuando `> 0`, animación pop al agregar) que lleva a `#sec-trat-sel` (**Seleccionados en esta cita**); se oculta solo cuando Air Datepicker o ClockPicker están abiertos.
  - **Toast temporal `#cf-toast`:** aviso no bloqueante bajo `.spa-topbar` (`2.4s`) al seleccionar cliente (`Cliente: <Nombre>`) y al agregar o quitar tratamientos (`Agregado:` / `×N` / `Quitado:`).
  - **Hora de inicio vacía al crear (`app/Http/Controllers/CitaController.php` + `resources/views/citas/form.blade.php`):** `hora_inicio` arranca en `null` / `''` si no llega `?hora=` ni `sin_cita=1`, con `placeholder="Seleccionar hora"` y validación inline al enviar si sigue vacía. Conserva `?hora=14:30` desde el calendario.
  - **Redondeo a múltiplos de 5 min (`public/js/app.js` + `resources/views/layouts/app.blade.php` + `form.blade.php`):** ClockPicker configurado con `minutestep: 5` y `redondearHoraA5()` en `afterShow`/`afterDone`; `aplicarHoraActual()` (`Ahora mismo`) también redondea al múltiplo de 5 más cercano. Caché actualizada a `js/app.js?v=18`.
  - **Retorno automático a Resumen/Cobrar:** los botones `Elegir →` / `Agregar →` / `Corregir →` de `#cf-summary` marcan `volverAResumen` y, al completar/corregir ese dato, regresan suavemente a `#cf-summary` (si el cliente tiene alergias, permanece en el aviso). Navegar manualmente con `#cf-float-nav` cancela el retorno.
  - **Verificación OK:** `php -l CitaController.php`, `node --check public/js/app.js`, `view:cache && view:clear`, HTTP 200 en `/citas/create`, `/citas/create?hora=14:30`, `/citas/create?sin_cita=1`, `/citas/1/edit` y `/citas/9/edit`, `11/11` asserts HTML en `YES`, `INLINE_JS_OK=5/5` (`vm.Script`).

- **Tira flotante única de pasos + enlaces de corrección en Resumen (`/citas/create`, `resources/views/citas/form.blade.php`):**
  - Eliminado el botón flotante independiente `.cf-float-sel-fab` (`#cf-float-sel`) y restaurado `padding-bottom: 68px` en `#form-cita` (queda disponible el botón discreto `Ver seleccionados (N)` en la cabecera del Paso 2).
  - Rediseñado `#cf-float-nav` como una sola barra compacta con **flechas `↑` / `↓`** (se deshabilitan en el primer/último paso) y **pasos clickeables**: `1 Cliente`, `2 Tratamientos`/`Trat.`, `3 Horario`/`Sucursal`, y `4 Resumen`/`Res.` en `< 992px` (`d-lg-none`). Cada paso muestra un punto verde (`.is-done`) cuando tiene sus datos completos y resalta el paso visible (`.is-active`). Permanece visible con inputs enfocados y solo se oculta con Air Datepicker o ClockPicker abiertos.
  - En `#cf-summary`, cada campo requerido faltante o inválido muestra un botón directo (**`Elegir →`**, **`Agregar →`** o **`Corregir →`**) que lleva al bloque correspondiente: `#sum-cliente-fix`, `#sum-fecha-fix`, `#sum-horario-fix`, `#sum-sucursal-fix` y el bloque `#sum-trats-box.is-missing` (`Sin tratamientos`), respetando el bloqueo en citas cobradas.
  - **Verificación OK:** `view:cache && view:clear`, HTTP 200 en `/citas/create`, `/citas/create?sin_cita=1`, `/citas/1/edit` y `/citas/9/edit`, `10/10` asserts HTML en `YES` (incl. `PAID_NO_CLIENTE_FIX=YES`), `INLINE_JS_OK=4/4` (`vm.Script`).

- **Ajustes de UX en `/citas/create` (`resources/views/citas/form.blade.php`):**
  - **Limpiar buscador al seleccionar servicio:** al pulsar una tarjeta del catálogo mientras `#trat-search` tiene texto, se limpia el input (`tratSearchInput.value = ''`), se actualiza el botón `×` y se agrega el tratamiento mostrando nuevamente el catálogo completo (los botones `− / +` de la lista de seleccionados no borran el filtro).
  - **Botones flotantes visibles con inputs enfocados:** `pickerAbierto()` solo oculta `#cf-float-nav` y `#cf-float-sel` cuando Air Datepicker o ClockPicker están abiertos (ya no por foco en `cliente-search`, `trat-search` o `notas`). Sincronizada la variable `--cf-kb-gap` con `visualViewport` para mantenerlos siempre sobre el teclado virtual.
  - **`Seleccionados` separado y texto `Anterior` restaurado:** `#cf-float-sel` salió de `#cf-float-nav` como botón flotante independiente `.cf-float-sel-fab` en la esquina inferior derecha (sobre `#cf-float-nav` en `< 992px`, con etiqueta `Seleccionados` + contador vivo y estilo verde cuando hay ítems). Eliminada la regla que ocultaba `#cf-float-prev-lbl` en `<= 480px`.
  - **Cliente siempre al inicio:** `seleccionarCliente()` ahora siempre ejecuta `scrollAlTope(secCliente)` para mostrar la tarjeta desde `1 Cliente`, tenga o no alergias/contraindicaciones.
  - **Verificación OK:** `view:cache && view:clear`, HTTP 200 en `/citas/create` y `/citas/create?sin_cita=1`, `9/9` asserts HTML en `YES`, `INLINE_JS_OK=2/2` (`vm.Script`).

- **Usabilidad móvil/escritorio en `/citas/create` y `.spa-topbar` siempre fijo (`resources/views/layouts/app.blade.php`, `public/css/app.css`, `public/js/app.js`, `resources/views/citas/form.blade.php`):**
  - **Topbar fijo incluso con teclado virtual abierto:** `interactive-widget=resizes-content` en `<meta name="viewport">`, `.spa-topbar` cambiado de `sticky` a `position: fixed; top: 0; left: var(--spa-sidebar-w); right: 0` (`left: 0` en `<= 992px`) con `padding-top: var(--spa-topbar-h)` en `.spa-main`, más sincronización de `window.visualViewport` (`--spa-vvh` y `translate3d` cuando `offsetTop > 0.5`). Assets incrementados a `css/app.css?v=20` y `js/app.js?v=17`.
  - **Botón flotante `#cf-float-nav`:** añadido acceso rápido **`Seleccionados`** (`#cf-float-sel`, `data-jump="#sec-trat-sel"`) con contador vivo `#cf-float-sel-cnt` (se resalta en verde cuando hay tratamientos seleccionados; en `<= 640px` muestra icono + contador y en `<= 480px` compacta `#cf-float-prev` a flecha `↑` para no desbordar).
  - **Panel `Filtros` y dropdown de clientes limpios:** quitados `#btn-close-filtros` y `#btn-close-client-dd` (y el CSS `.cf-client-dd-close`); añadido chevron giratorio `.cf-filter-chev` en `#btn-toggle-filtros` para reforzar que el mismo botón abre y cierra.
  - **Botón `Ahora mismo` (Paso 3):** renombrado desde `Hoy y ahora` con icono `bi-clock`, `title="Poner la fecha de hoy y la hora actual"` y `margin-left: auto` para permanecer siempre alineado a la derecha incluso si hace wrap en móvil.
  - **Buscadores al tope sobre el teclado:** `scrollInputAlTope()` posiciona `#client-search-area` y `#trat-toolbar-wrap` (no los encabezados grandes de sección) debajo de `.spa-topbar`, reajustando tras `280ms` y en `visualViewport.resize` mientras el input siga enfocado; listas `.cf-client-dd-list` y `.cf-catalog` ajustan `max-height` con `var(--spa-vvh, 100dvh)`.
  - **Sin salto automático tras elegir cliente:** eliminado `scrollAlTope(secTratamientos)` en `seleccionarCliente()` (solo asegura la vista del aviso si el cliente tiene alergias).
  - **Verificación OK:** `node --check public/js/app.js` (`APP_JS_OK`), `view:cache && view:clear`, HTTP 200 en `/citas/create`, `/citas/create?sin_cita=1`, `/citas` y `/dashboard`, `12/12` asserts HTML en `YES` e `INLINE_JS_OK=2/2` (`vm.Script`).

- **Buscador y botón único de filtros en tratamientos (`/citas/create`, `resources/views/citas/form.blade.php`):**
  - Placeholder actualizado a **`Buscar tratamiento por nombre...`**.
  - Los chips de categoría (`Todos` + 10 categorías ordenadas alfabéticamente con conteo) se agruparon dentro del panel desplegable `#cf-filter-panel` (cerrado por defecto), controlado por el botón **`Filtros`** (`#btn-toggle-filtros`) ubicado junto al buscador en `.cf-trat-toolbar`.
  - Al elegir una categoría, el botón se resalta y muestra el punto de color y el nombre de la categoría activa (vuelve a `Filtros` con `Todos`), y el panel se cierra automáticamente; también se cierra con **Cerrar**, tecla `Escape` o clic fuera.
  - Verificación OK: `view:cache && view:clear`; `PLACEHOLDER_OK=YES`, `HAS_BTN_TOGGLE_FILTROS=YES`, `PANEL_DEFAULT_HIDDEN=YES`, `HAS_CLOSE_FILTROS=YES`; `node --check` OK.

- **Navegación flotante adaptativa y ajuste responsive en `/citas/create` (`resources/views/citas/form.blade.php`):**
  - Reemplazadas las barras estáticas `.cf-step-nav` (y el enlace extra en Resumen) por la barra flotante **`#cf-float-nav`** que se adapta en vivo según la sección visible y el ancho de pantalla:
    - **Escritorio (`>= 992px`):** `3` pasos (`Cliente` → `Tratamientos` → `Horario`/`Sucursal`), **sin** `Resumen / Cobrar` (porque Resumen ya está fijo al lado); centrada respecto al área `.spa-main` (`var(--spa-sidebar-w)`).
    - **Tablet/Móvil (`< 992px`):** `4` pasos incluyendo `Resumen / Cobrar` (en `< 480px` compacta a `1/4` + etiqueta `Cobrar`).
    - Se oculta suavemente al escribir en `cliente-search`, `trat-search` o `notas`, y mientras Air Datepicker o ClockPicker estén abiertos.
  - **Responsive Paso 3 (`Fecha / Hora / Sucursal`):** `col-sm-6 col-xl-4` para Fecha y Hora, y `col-12 col-xl-4` para Sucursal (en `992–1199px` quedan Fecha + Hora 50/50 y Sucursal a ancho completo; en `>= 1200px` los 3 en una fila).
  - **Quitado `#btn-hora-ahora`** junto al reloj (se mantiene **`Hoy y ahora`** `#btn-fecha-hora-ahora` en la cabecera del Paso 3).
  - **Scroll interno de tratamientos en Resumen solo en escritorio (`>= 992px`):** `.cf-sum-trats` con `max-height: 215px; overflow-y: auto` en `@media (min-width: 992px)` y `.cf-summary` acotado a `100dvh`; en móvil/tablet crece natural sin scroll interno.
  - Verificación OK: `view:cache && view:clear`; `node --check` OK en JS normal y `sin_cita`; asserts HTML y lectura directa del CSS `.cf-sum-trats` confirmados.

- **Flujo guiado móvil/escritorio en `/citas/create` (`app/Http/Controllers/CitaController.php` + `resources/views/citas/form.blade.php`):**
  - **Scroll al tope (`scrollAlTope`)** considerando la altura del `.spa-topbar` fijo (más `scroll-margin-top`):
    - Al enfocar/pulsar **Escribe para buscar cliente...**, `#sec-cliente` sube al tope y permanece ahí aunque se cierre el teclado o se pulse `×`/`Cerrar`.
    - Al seleccionar un cliente **sin** alergias, salta automáticamente a **2 Tratamientos**; si tiene **alergias/contraindicaciones**, se queda en el tope mostrando la alerta con el botón **Entendido, ir a tratamientos →**.
    - Al enfocar/pulsar **Filtrar tratamientos...**, `#sec-tratamientos` sube al tope y permanece ahí al cerrar el teclado; el botón **`×`** se muestra mientras tenga texto o esté enfocado (si tiene texto lo limpia; si está vacío cierra el teclado).
  - **Botón `Ver seleccionados (N)`** en el encabezado del Paso 2 que desplaza `#sec-trat-sel` al tope (con enlace **Ver catálogo** para volver arriba).
  - **Categorías ordenadas con conteo** (`Capilar(2)`, `Corporales(3)`, `Depilación(2)`, `Faciales(5)`, `Manicura(2)`, `Maquillaje(1)`, `Masajes(3)`, `Pedicura(1)`, `Pestañas y cejas(1)`, `Spa premium(1)`) con `flex-wrap: wrap` y catálogo más amplio (`max-height: 440px` escritorio / `calc(100dvh - 235px)` móvil).
  - **Botón `Hoy y ahora`** (`#btn-fecha-hora-ahora`) en el encabezado del Paso 3 que coloca fecha de hoy (sincronizando Air Datepicker) y hora actual (sincronizando ClockPicker), manteniendo además **`Ahora`** junto a **Hora inicio**.
  - **Sucursal obligatoria sin valor por defecto:** en `form.blade.php` ningún `<input name="cabina_id">` viene `checked` al crear y en `CitaController::validar()` se exige `cabina_id` al crear y editar citas no cobradas cuando hay sucursales activas (`Debes seleccionar una sucursal.`).
  - **Navegación rápida Anterior / Siguiente** entre `Cliente` → `Tratamientos` → `Horario y sucursal` → `Resumen / Cobrar` (y regreso desde el Resumen).
  - **Resumen sin scroll interno en tratamientos:** eliminados `max-height` y `overflow-y: auto` de `.cf-sum-trats`.
  - Verificación OK: `php -l CitaController.php`; `view:cache && view:clear`; `node --check` OK en JS normal y `sin_cita`; inspección directa `<input name="cabina_id">` sin `checked`; asserts HTML OK; pruebas transaccionales con rollback: sin sucursal → `302 ERR="Debes seleccionar una sucursal."`, con sucursal y `cobrar=1` → `302 /ventas/tpv?cita_id=93`, `CITAS_BEFORE=82 AFTER=82`.

- **Ajustes finos UI/UX en `/citas/create` (`resources/views/citas/form.blade.php`):**
  - Eliminado título y subtítulo redundantes del encabezado (ya mostrados en el `topbar`); ahora `.cf-topbar` alinea en una sola fila **Volver a la agenda** y el switch **Agendar cita / Sin cita · Ahora**.
  - Eliminado el scroll horizontal en los chips de categoría (`.cf-cat-chips` usa `flex-wrap: wrap`).
  - Catálogo de tratamientos más denso y amplio: `3` columnas en escritorio (`>= 1200px`), `2` en tablet, `1` en móvil, `max-height: 360px` y tarjetas compactas en una sola fila.
  - Botón **Ahora** (`#btn-hora-ahora`) junto a **Hora inicio** que establece la hora actual (`HH:mm`), sincroniza el estado interno de ClockPicker y revalida el horario al instante.
  - Buscador de cliente con cabecera fija (`N clientes` + botón **Cerrar**) y botón `×` visible mientras el menú está abierto, permitiendo cerrarlo fácilmente aunque aún no haya cliente seleccionado.
  - Eliminada la opción **Sin asignar** en **Sucursal** (preselecciona la primera sucursal activa al crear).
  - Añadido el botón **Agendar y cobrar** (`name="cobrar" value="1"`) en modo **Agendar** (ya soportado por `CitaController::store()`).
  - Verificación OK: `view:cache && view:clear`; asserts HTML `9/9=YES`; `node --check` OK en JS normal y `sin_cita`; pruebas transaccionales con rollback OK (`TX_AGENDAR_Y_COBRAR=302 -> /ventas/tpv?cita_id=91`, `TX_WALKIN_Y_COBRAR=302 -> /ventas/tpv?cita_id=92`, `CITAS_BEFORE=82 AFTER=82`).

- **UI/UX y funcionalidad de `/citas/create` (`resources/views/citas/form.blade.php`):**
  - Selector de modo segmentado con tema SPA (`Agendar cita` / `Sin cita · Ahora`), preservando `cliente_id`, `cabina_id`, `fecha` y `hora` al alternar; oculto para `cajero` la pestaña de agendar.
  - Layout responsive de 2 columnas (`>= 992px`): 3 pasos claros a la izquierda + panel lateral sticky **Resumen** a la derecha con total, duración, horario estimado y botones de acción.
  - **Paso 1 (Cliente):** buscador instantáneo sin tildes por nombre, teléfono o correo con navegación por teclado (`↑/↓/Enter/Esc`), tarjeta de cliente seleccionado con iniciales y alerta automática si el cliente tiene **alergias** registradas.
  - **Paso 2 (Tratamientos):** catálogo filtrable en vivo por texto y chips de categoría (1 clic para agregar), con lista agrupada por ID y controles `− / +` (envía `tratamiento_ids[]` repetidos según cantidad, compatible 100% con `CitaController`).
  - **Paso 3 (Horario / Sucursal / Estado / Notas):** modo `sin_cita` renderizado completamente en servidor (sin FOUC ni `window.addEventListener('load')`), usando `$profesionales` del controlador y `old('profesional_id')`/`old('sin_cita')`; pills visuales con color para sucursales (`<= 6`) y estados; aviso en vivo de horario laboral y hora pasada.
  - Eliminado `@include('layouts.partials.errors')` duplicado y reubicado `@error('duplicado')` como tarjeta `.cf-dup-box` con checkbox `confirmar_duplicado` fuera de la fila de botones.
  - Verificación OK: `view:cache && view:clear`; HTTP 200 en `admin`, `recepcionista`, `profesional`, `cajero` (`GET /citas/create -> 302 ?sin_cita=1`), `?sin_cita=1`, `?cliente_id=1`, `/citas/1/edit` (normal) y `/citas/9/edit` (cobrada); `NORMAL` vs `WALKIN` renderizados correctamente; `DUP_BOX=YES`; `node --check` OK en los 8 bloques `<script>` inline; prueba transaccional `POST /citas` con `sin_cita=1` + 2 servicios + `cobrar=1` -> `302 /ventas/tpv?cita_id=...` (`CITAS_COUNT_BEFORE=82 AFTER=82` tras rollback).

- **Inicio por defecto en Agenda & Citas (`citas.index`):**
  - `routes/web.php`: `/` redirige a `route('citas.index')` si hay sesión activa (y a `route('login')` si es invitado).
  - `app/Http/Controllers/Auth/LoginController.php`: tras iniciar sesión redirige a `redirect()->intended(route('citas.index'))` (conserva redirecciones a enlaces profundos como `/clientes`).
  - `bootstrap/app.php`: configurado `$middleware->redirectUsersTo(fn () => route('citas.index'))` para que usuarios ya autenticados que entren a `/login` sean enviados a **Agenda & Citas** (evitando el fallback por defecto de Laravel 11 a `dashboard`).
  - `resources/views/errors/403.blade.php` y `resources/views/errors/404.blade.php`: botón principal actualizado a `route('citas.index')` (**Agenda & Citas**).
  - **Dashboard** sigue accesible desde el menú lateral; `SistemaController` (tras reset) y el botón *Cancelar* de `configuracion/edit.blade.php` siguen apuntando a `dashboard`.
  - Verificación OK: `php -l` en `routes/web.php`, `LoginController.php` y `bootstrap/app.php`; `view:cache && view:clear`; pruebas con kernel HTTP para los 4 roles (`admin`, `recepcionista`, `cajero`, `profesional`): `GUEST GET / -> 302 /login`, `AUTH GET / -> 302 /citas`, `AUTH GET /login -> 302 /citas`, `POST /login (default) -> 302 /citas`, `POST /login (intended /clientes) -> 302 /clientes`, vistas `403` y `404` enlazan a `/citas`.

- **Profesionales agendan citas + botón Nuevo cliente para todos los roles en Agenda & Citas:**
  - `routes/web.php`: `citas` (`create`, `store`, `edit`, `update`, `reprogramar`) movidos a `role:admin,recepcionista,profesional`; `clientes` (`create`, `store`) movidos a `auth` (todos los roles), manteniendo `edit`/`update` en `role:admin,recepcionista,cajero`.
  - `app/Http/Controllers/ClienteController.php` + `resources/views/clientes/form.blade.php`: soporte de parámetro seguro `volver_a` (`citas.index`, `citas.lista`, `citas.create`). Si el rol no puede agendar (`cajero`) y envía `citas.create`, redirige de forma segura a `citas.index`.
  - `DashboardController.php`, `citas/index.blade.php`, `citas/lista.blade.php`, `citas/show.blade.php`, `clientes/show.blade.php`: `$puedeAgendar` incluye ahora a `profesional`.
  - Botón **Nuevo cliente** visible para los 4 roles en `citas/index.blade.php`, `citas/lista.blade.php` y enlace rápido junto al selector de cliente en `citas/form.blade.php` (al crear redirige a `citas.create?cliente_id=<id>`).
  - Verificación OK: `php -l` en 3 archivos PHP, `view:cache && view:clear`, `route:list`, pruebas HTTP/transaccionales con rollback para los 4 roles (`admin`, `recepcionista`, `cajero`, `profesional`): `cajero` bloqueado en `citas.create`/`edit`/`store` (403) y protegido en `volver_a=citas.create`; `profesional` bloqueado en `clientes.edit` (403), habilitado para crear cliente desde `citas.create` (preselección `cliente_id`) y agendar cita (`creado_por` correcto); conteos intactos tras rollback (`clientes=29`, `citas=73`).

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
