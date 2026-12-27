# HANDOFF.md

Registro de traspaso de trabajo entre sesiones. Seguir las reglas definidas en [AGENTS.md](AGENTS.md#traspaso-de-trabajo-handoffmd).

**Leyenda:** `[ ]` pendiente · `[~]` en curso · `[x]` completado y verificado

---

## Objetivo actual

Quitar el scroll lateral en los filtros de Agenda (que todas las opciones se vean haciendo wrap), volver los filtros desplegables para ahorrar espacio y asegurar que `.cal-day-nav` se quede siempre fija (`position: fixed` al llegar al header con placeholder sin salto) en móvil/tablet.

## Cambios planeados

### Agenda: filtros desplegables sin scroll lateral + `cal-day-nav` fija garantizada
- [x] Quitar scroll lateral en `.agenda-row-group`/`.sucursal-tabs` (`flex-wrap: wrap`), agregar estilos de `.agenda-toolbar`, `.btn-filtros-toggle`, `.filtros-badge` y `.agenda-filtros-body` (`public/css/app.css`, `resources/views/layouts/app.blade.php`, `resources/views/auth/login.blade.php`)
- [x] Convertir el panel de filtros en desplegable (con resumen de filtros activos cuando está cerrado) y añadir placeholder + `.is-fixed` por scroll en `.cal-day-nav` usando `topbar.getBoundingClientRect().bottom` (`resources/views/citas/index.blade.php`, `resources/views/citas/lista.blade.php`)
- [x] Verificar compilación Blade, JS embebido y HTTP 200 en `/citas` y `/citas/lista`

---

### Historial completado (sesión anterior: Header responsive + UI/UX global)
- [x] Definir `--spa-topbar-h`, mejorar `.spa-topbar` en móvil (avatar compacto sin aplastar título), compactar `.agenda-panel` / `.estado-pill` / `.sucursal-tab`, mejorar `.spa-card` / `.spa-table` responsive, `:focus-visible` y scrollbars (`public/css/app.css`, `resources/views/layouts/partials/topbar.blade.php`, `resources/views/layouts/app.blade.php`, `resources/views/auth/login.blade.php`)
- [x] Compactar filtros en Agenda (`.agenda-filters-row` en 2 filas en desktop y strips de 1 línea en móvil) y actualizar `.cal-day-nav` (7 días en grid, `sticky` pegado a `var(--spa-topbar-h)`, toggle abrir/cerrar al repetir click con `aria-expanded`) (`resources/views/citas/index.blade.php`, `resources/views/citas/lista.blade.php`)
- [x] Sincronizar TPV con `var(--spa-topbar-h)`, compactar `chart-card`/móvil en Dashboard y envolver tablas sin `.table-responsive` (`resources/views/ventas/tpv.blade.php`, `resources/views/dashboard/index.blade.php`, `resources/views/citas/show.blade.php`, `resources/views/reportes/ventas.blade.php`, `resources/views/reportes/indicadores.blade.php`, `resources/views/bonos/show.blade.php`, `resources/views/clientes/show.blade.php`)
- [x] Verificar compilación Blade, JS embebido y HTTP 200 en vistas principales

---

### Historial completado (sesión anterior: TPV cobro sin scroll largo)
- [x] Hacer el panel `.cart` fijo a la altura del viewport con scroll interno solo en `.cart-items`, compactar Descuento + Método de pago en 2 columnas y agregar barra fija inferior en móvil/tablet (`<= 1200px`) con Total, ir al carrito y Cobrar (`resources/views/ventas/tpv.blade.php`)
- [x] Verificar caché de vistas Blade y renderizado HTTP 200 de `/ventas/tpv`
- [x] Corregir bug de `position: sticky` (estaba en `.cart` dentro de `#formVenta` en vez de en `#formVenta`) y fijar `.tpv-grid` a `calc(100vh - 86px)` en escritorio para que ni catálogo ni carrito generen scroll de página; compactar `.tpv-products` y `.cart-items` en móvil (`resources/views/ventas/tpv.blade.php`)
- [x] Verificar caché de vistas Blade, renderizado HTTP 200 y clases/estructura de `/ventas/tpv`

---

### Historial completado (sesión anterior: UI compacta Header y KPIs)
- [x] Reducir padding, tamaños y márgenes en `.spa-topbar`, `.spa-content`, `.spa-welcome`, `.spa-stat` y `.spa-stat-branches` para escritorio y responsive (`public/css/app.css`)
- [x] Ajustar espaciado del banner de bienvenida y grid KPI en Dashboard (`resources/views/dashboard/index.blade.php`, `resources/views/layouts/partials/topbar.blade.php`, `resources/views/layouts/app.blade.php`)
- [x] Verificar caché de vistas Blade y renderizado HTTP 200 de `/dashboard`

---

### Historial completado (sesión anterior: Dashboard KPIs por sucursal)
- [x] Agregar desglose por sucursal (cantidad y monto en ventas) para `citas_hoy`, `ventas_hoy`, `clientes_nuevos` y `bonos_activos` (`app/Http/Controllers/DashboardController.php`)
- [x] Mostrar lista/badges de sucursales con su color y cantidad en las 4 tarjetas KPI del Dashboard (`resources/views/dashboard/index.blade.php`, `resources/views/dashboard/partials/sucursales_kpi.blade.php`, `public/css/app.css`, `resources/views/layouts/app.blade.php`)
- [x] Verificar sintaxis PHP, caché de vistas Blade y renderizado HTTP 200 de `/dashboard`

---

### Historial completado (sesión anterior: Sucursales, Agenda y Citas)

### Sucursales en BD
- [x] Reasignar citas de las 8 cabinas demo inactivas a `sucursal-1` (`id=7`) y `sucursal-2` (`id=5`) de forma balanceada y eliminar los registros inactivos residuales de `cabinas` (BD MySQL `tpv_spa_mysql`, tabla `cabinas` y `citas.cabina_id`)

### Agenda y Citas (estilos de días pasados y día actual)
- [x] Agregar bandera `es_pasado` en la vista semanal de Agenda (`app/Http/Controllers/CitaController.php`)
- [x] Estilizar días pasados en gris y resaltar más el día actual con badge `HOY` en Agenda semanal (`resources/views/citas/index.blade.php`)
- [x] Estilizar filas de citas pasadas en gris y resaltar citas de hoy con badge `HOY` en Lista de citas (`resources/views/citas/lista.blade.php`)

### Colores de estado vistosos, barra en días grises y retroalimentación
- [x] Hacer más vistosos los colores de estado y separar `Cancelada` (rojo) de `No asistió` (morado `--spa-noshow`) (`public/css/app.css`, `resources/views/layouts/app.blade.php`, `app/Models/Cita.php`, `app/Http/Controllers/DashboardController.php`)
- [x] Conservar barras de color de estado en días grises, mostrar etiqueta de estado en cada tarjeta y texto de retroalimentación en filtros (`resources/views/citas/index.blade.php`, `resources/views/citas/lista.blade.php`, `resources/views/citas/show.blade.php`)

### Sucursales resaltadas, pestañas de filtro y corrección barra de estado en gris
- [x] Incluir `color` de sucursales en `CitaController` (`app/Http/Controllers/CitaController.php`)
- [x] Corregir barra lateral de estado en tarjetas grises (`border-left-color` sobrescrito por `border-color`), resaltar sucursales con color, agregar pestañas clicables de sucursal y quitar texto `.estado-feedback` en Agenda (`resources/views/citas/index.blade.php`)
- [x] Usar `border-left` sólido en filas de Lista (visible en gris), resaltar sucursales con color, agregar pestañas clicables de sucursal y quitar texto `.estado-feedback` (`resources/views/citas/lista.blade.php`)
- [x] Resaltar sucursal con su color en el detalle de cita (`resources/views/citas/show.blade.php`)

### Ajuste final Agenda & Citas (barra gris, sucursales destacadas, visibilidad global y datos de prueba)
- [x] Quitar filtro por profesional y restricción "Mía" en Agenda y Citas para que todos vean todas las citas (`app/Http/Controllers/CitaController.php`)
- [x] Quitar color de barra en días/filas grises, resaltar aún más las sucursales y eliminar `Mía` / `Solo mis citas` (`resources/views/citas/index.blade.php`, `resources/views/citas/lista.blade.php`, `resources/views/citas/show.blade.php`)
- [x] Adaptar datos de esta semana (`2026-12-21..2026-12-27`) para cubrir todos los estados hoy y ejecutar pruebas completas (BD `citas`)
- [x] Mantener el color de las etiquetas/badges de estado (`pendiente`, `confirmada`, `realizada`, `cancelada`, `no asistió`) también en días/filas grises, conservando barra gris (`resources/views/citas/index.blade.php`, `resources/views/citas/lista.blade.php`)

### Mejoras de UI/UX en Agenda y Citas
- [x] Consolidar estilos reutilizables y pulidos (`.vista-toggle`, `.filter-panel`, `.sucursal-tab`, `.badge-sucursal`, `.estado-pill`, `.badge-hoy`, `tabular-nums`, hover/focus accesibles) (`public/css/app.css`, `resources/views/layouts/app.blade.php`)
- [x] Rediseñar controles, tarjetas, contadores por día, estados vacíos y responsive de Agenda semanal (`resources/views/citas/index.blade.php`)
- [x] Rediseñar filtros, tabla, alineación numérica y acciones en Lista de citas (`resources/views/citas/lista.blade.php`)
- [x] Mejorar botones de estado (con íconos) y presentación del detalle de cita (`resources/views/citas/show.blade.php`)

### Texto completo en escritorio, sucursal centrada, "Atendida por" y UX móvil
- [x] Registrar en `profesional_id` el usuario (`profesional`, `admin`, etc.) que marca la cita como `realizada` y limpiarlo si se revierte (`app/Http/Controllers/CitaController.php`)
- [x] Mostrar nombre/servicio completos, centrar sucursal, mostrar "Atendida por" y agregar barra rápida de días + días pasados plegables en móvil en Agenda semanal (`resources/views/citas/index.blade.php`)
- [x] Mostrar servicio completo, centrar columna Sucursal y mostrar "Atendida por" en Lista de citas (`resources/views/citas/lista.blade.php`)
- [x] Mostrar fila "Atendida por" cuando la cita esté en estado `realizada` en detalle de cita (`resources/views/citas/show.blade.php`)
- [x] Mantener siempre 7 días en una sola fila en escritorio (`> 992px`), quitando el corte de 4 columnas en `<= 1380px` (`resources/views/citas/index.blade.php`)

---

### Historial completado (sesión anterior)

### Agenda
- [x] Evitar cruces de profesional y cabina (`app/Http/Controllers/CitaController.php`)
- [x] Respetar días laborales y horario (`app/Http/Controllers/CitaController.php`, `resources/views/citas/form.blade.php`)
- [x] Impedir citas en el pasado (`app/Http/Controllers/CitaController.php`, `public/js/app.js`, `resources/views/layouts/app.blade.php`, `resources/views/citas/form.blade.php`)
- [x] Usar el intervalo de citas (`app/Http/Controllers/CitaController.php`, `resources/views/citas/form.blade.php`)
- [x] Agregar "Reprogramar" con historial (`database/migrations/2026_12_25_000001_create_cita_reprogramaciones_table.php`, `app/Models/CitaReprogramacion.php`, `app/Models/Cita.php`, `app/Http/Controllers/CitaController.php`, `routes/web.php`, `resources/views/citas/show.blade.php`)

- [x] Quitar validación/selector de intervalo de citas y restaurar Clockpicker (`app/Http/Controllers/CitaController.php`, `resources/views/citas/form.blade.php`, `resources/views/citas/show.blade.php`)
- [x] Quitar intervalo de citas de Configuración y permitir opción "sin horario" de apertura/cierre (`database/migrations/2026_12_25_000002_make_horario_nullable_in_configuracion_empresa_table.php`, `app/Http/Controllers/ConfiguracionController.php`, `resources/views/configuracion/edit.blade.php`, `app/Http/Controllers/CitaController.php`)
- [x] Mostrar validación de horario laboral en vivo al escoger la hora (`public/js/app.js`, `resources/views/layouts/app.blade.php`, `resources/views/citas/form.blade.php`, `resources/views/citas/show.blade.php`)
- [x] Deshabilitar horas fuera de rango en Clockpicker (habilitar todas si es sin horario) (`public/js/app.js`, `public/css/app.css`, `resources/views/layouts/app.blade.php`, `resources/views/citas/form.blade.php`, `resources/views/citas/show.blade.php`)
- [x] Deshabilitar días no laborales en Air Datepicker (`public/js/app.js`, `resources/views/citas/form.blade.php`, `resources/views/citas/show.blade.php`)
- [x] Corregir resaltado de hora seleccionada en Clockpicker y usar `disabledhours` nativo (`public/css/app.css`, `public/js/app.js`, `resources/views/layouts/app.blade.php`)
- [x] Quitar selección de profesional en agenda y formularios de cita (`app/Http/Controllers/CitaController.php`, `resources/views/citas/form.blade.php`, `resources/views/citas/show.blade.php`, `resources/views/citas/index.blade.php`, `resources/views/citas/lista.blade.php`)
- [x] Cambiar/adaptar Cabinas a Sucursales (UI, rutas `/sucursales`, iconos, mensajes y validaciones; conservando tabla `cabinas` y FK `cabina_id` para compatibilidad con datos y backups) (`routes/web.php`, `app/Http/Controllers/CabinaController.php`, `app/Http/Controllers/CitaController.php`, `resources/views/cabinas/index.blade.php`, `resources/views/layouts/partials/sidebar.blade.php`, `resources/views/dashboard/index.blade.php`, `resources/views/tratamientos/form.blade.php`, `resources/views/sistema/backup.blade.php`)
- [x] Hacer clicables los filtros de estado (Todos, Pendiente, Confirmada, Realizada, Cancelada, No asistió) y dejar filtro por Sucursal en Agenda y Lista (`resources/views/citas/index.blade.php`, `resources/views/citas/lista.blade.php`)

### Permisos
- [x] Limitar al profesional a su agenda y sus clientes, y el resto en consulta (`routes/web.php`, `app/Http/Controllers/CitaController.php`, `app/Http/Controllers/ClienteController.php`, `resources/views/citas/index.blade.php`, `resources/views/citas/lista.blade.php`, `resources/views/clientes/index.blade.php`, `resources/views/bonos/show.blade.php`)
- [x] Dar a recepción clientes, agenda, cobros y bonos (`routes/web.php`, `resources/views/citas/show.blade.php`)
- [x] Dejar al administrador eliminaciones, catálogos, stock, reportes y sistema (`routes/web.php`, `resources/views/citas/show.blade.php`)

### Cobro
- [x] Agregar el botón "Cobrar" en la cita (`resources/views/citas/show.blade.php`)
- [x] Vincular la venta con la cita e impedir el doble cobro (`app/Http/Controllers/VentaController.php`, `resources/views/ventas/tpv.blade.php`, `resources/views/ventas/show.blade.php`)
- [x] Revisar el cobro con bono (`app/Http/Controllers/VentaController.php`, `resources/views/ventas/tpv.blade.php`, `resources/views/ventas/show.blade.php`, `resources/views/citas/show.blade.php`)

## Último trabajo completado (referencia)

- **Air Datepicker v3.5.3 (re-selección de la misma fecha):** configurado `toggleSelected: false` y cierre con `if (dp.visible) dp.hide();` en `public/js/app.js`; actualizado `js/app.js?v=9` en `resources/views/layouts/app.blade.php`.

## Decisiones y errores

- `ventas.cita_id` ya existe en la BD y en `Venta::$fillable`.
- `configuracion_empresa` ya tiene `hora_apertura` (`09:00:00`), `hora_cierre` (`20:00:00`), `dias_laborales` (`["lun","mar","mie","jue","vie","sab"]`) e `intervalo_citas_min` (`30`).
- Actualmente `citas.destroy` está permitido para `recepcionista`; se moverá a solo `admin`.
- Actualmente `bonos.consumir` está permitido para `profesional`; se moverá a `admin,recepcionista` (el profesional sigue descontando automáticamente la sesión al marcar su propia cita como `realizada`).
- Clockpicker SVG mode (`bootstrap4-clockpicker.min.js`) no actualiza `.active` en `setHand`; se agregó `instalarSyncTickActivo` en `public/js/app.js` y se actualizaron versiones de caché (`css/app.css?v=10`, `js/app.js?v=14`) en `resources/views/layouts/app.blade.php`.
- Verificación completa: `php -l` en controladores/rutas, `node --check public/js/app.js`, `view:cache`/`view:clear`, `route:list` (`sucursales.*` y `citas.*`) y pruebas HTTP 200 en `/citas`, `/citas/lista`, `/citas/create`, `/citas/{id}`, `/sucursales`, `/dashboard`, `/tratamientos/create`, `/sistema/backup` y filtros por estado/sucursal.
- Migración de datos de sucursales en BD: se reasignaron 48 citas que apuntaban a las 8 cabinas demo inactivas (`id` 1, 2, 3, 4, 6, 8, 9, 10) de forma balanceada entre `sucursal-1` (`id=7`, tacna y adolfo mier) y `sucursal-2` (`id=5`, 6 de octubre, herrera y montesinos) evitando cruces de horario cuando fue posible. Resultado: 30 citas en `sucursal-1`, 30 citas en `sucursal-2`, 1 cita con `cabina_id=null`. Se eliminaron las 8 cabinas inactivas ya sin referencias.
- Días pasados y hoy verificados: `/citas` (`cal-pasado=4`, `cal-hoy=1`, `badge-hoy=1`), `/citas/lista` (`fila-hoy=2`, `badge-hoy=2`), `/citas/lista?page=2` (`fila-pasada=16`, `fila-hoy=4`, `badge-hoy=4`), `/sucursales` solo muestra `sucursal-1` y `sucursal-2`.
- Paleta vistosa de estados actualizada (`css/app.css?v=11`): Pendiente `#e08a1e` (ámbar), Confirmada `#2577c4` (azul), Realizada `#26994d` (verde), Cancelada `#d63638` (rojo), No asistió `#7c3aed` (morado `--spa-noshow` + `.spa-badge.noshow`). Barras laterales de estado preservadas sobre días/filas grises, etiqueta de estado en tarjetas de Agenda, `estado-feedback` y tooltips en filtros y detalle de cita. Verificado con `php -l`, `view:cache`/`view:clear` y HTTP 200 en `/citas`, `/citas?estado=no_show`, `/citas/lista`, `/citas/lista?page=2`, `/citas/lista?estado=cancelada`, `/dashboard` y `/citas/35`.
- Causa raíz detectada: en `citas/index.blade.php`, `.cal-day.pasado .cal-cita` (y `.cal-cita.mia`) usaba el shorthand `border-color` con mayor especificidad que `.cal-cita.<estado>`, sobrescribiendo `border-left-color`. Se cambió a `border-top/right/bottom-color` + `border-left-color ... !important`, y en `citas/lista.blade.php` se cambió `box-shadow` a `border-left: 6px solid ... !important`. Se quitaron los bloques `.estado-feedback`, se agregaron badges `.badge-sucursal` con el color real de cada sucursal y pestañas clicables `.sucursal-tab` con contraste automático de texto. Verificado con `php -l`, `view:cache`/`view:clear` y HTTP 200 en `/citas`, `/citas?cabina_id=7`, `/citas?cabina_id=5&estado=realizada`, `/citas/lista`, `/citas/lista?cabina_id=7`, `/citas/lista?page=2` y `/citas/40`.
- Ajuste final: días/filas pasadas en gris ahora usan barra gris neutra (`#9b95a0` en Agenda, `#a8a2ae` en Lista) y etiquetas de estado grises; sucursales resaltadas con fondo tintado (`--suc-bg`), borde de `2px`, sombra e ícono `bi-building-fill`. Se quitó el filtro por `profesional_id`, `autorizarAccesoCita` ya no restringe lectura por profesional y se eliminaron `Mía` / `Solo mis citas` en `citas/index`, `citas/lista` y `citas/show`. Datos de hoy (`2026-12-25`) adaptados sin tocar ventas ni consumos de bono (`#42 -> cancelada`, `#38 -> no_show`, `#61 -> cabina_id=5`): semana cubre los 5 estados (`pendiente=4`, `confirmada=4`, `realizada=6`, `cancelada=3`, `no_show=2`) y ambas sucursales (`sucursal-1=10`, `sucursal-2=9`, total BD `30` y `31`, `0` nulos). Pruebas multi-rol OK (`admin`/`recepcionista`/`cajero`/`profesional` ven las 19 citas y `/citas/38` HTTP 200; `/citas/create` 200 solo `admin`/`recepcionista`, 403 `cajero`/`profesional`).
- Mejoras UI/UX (`css/app.css?v=12`): estilos compartidos consolidados (`.vista-toggle`, `.agenda-panel`, `.agenda-search-box`, `.estado-pill`, `.sucursal-tab`, `.badge-sucursal`, `.btn-estado`, `.tabular-nums`). Eliminado el `<select name="cabina_id">` duplicado en Agenda y Lista (quedan solo las pestañas de color de sucursal). Agregado switcher segmentado Calendario/Lista, contadores de citas (semanal, por día y total lista), tarjetas blancas nítidas en Agenda, grid responsive 7/4/2/1, estados vacíos con CTA, números tabulares y totales alineados a la derecha en Lista, y botones de estado con íconos en Detalle. Verificado con `view:cache`/`view:clear` y HTTP 200 en `/citas`, `/citas?estado=no_show`, `/citas?cabina_id=7`, `/citas?q=zzzznoexiste`, `/citas/lista`, `/citas/lista?page=2`, `/citas/lista?q=zzzznoexiste`, `/citas/40` y `/citas/38`.
- Texto completo, centrado, "Atendida por" y UX móvil: `CitaController` (`store`, `update`, `cambiarEstado`) guarda `profesional_id = auth()->id()` al pasar a `realizada` (funciona tanto para `profesional` como para `admin`) y lo limpia al revertir desde `realizada`. Eliminados los truncados `ellipsis` en nombre y servicio en Agenda y Lista. Sucursal centrada (`.suc-row` en Agenda y `text-center` en Lista). En móvil (`<= 992px`), barra sticky horizontal de 7 días (`.cal-day-nav`) con salto directo a `#cal-day-*` y días pasados plegables por defecto para llegar al instante a `HOY`. Verificado con pruebas transaccionales (rollback) y HTTP 200 en `/citas`, `/citas/lista`, `/citas/39`, `/citas/38` y `/login`.
