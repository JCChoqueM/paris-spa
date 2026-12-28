# AGENTS.md — TPV Estética & SPA

Guía breve para agentes que trabajen en este repositorio (`tpv-EsteticaySPA`).

## Entorno y stack

- **Backend:** Laravel 11 (`php ^8.2`), MySQL.
- **Frontend:** Vistas Blade, Bootstrap 5.3.3, jQuery 3.7.1, Clockpicker y **Air Datepicker v3.5.3** en español (`public/vendor/air-datepicker/`).
- **Docker:** contenedores `tpv_spa_app` (Apache + PHP) y `tpv_spa_mysql` (BD). Aplicación servida en `http://localhost:8000`.
- **Documentación relacionada (carpeta padre):** `../PROGRESO.md` y `../GUIA_SISTEMA.md`.

## Convenciones del proyecto

- **Caché de assets:** al modificar `public/js/app.js` o `public/css/app.css`, incrementar el parámetro `?v=N` en `resources/views/layouts/app.blade.php`.
- **Fechas (Air Datepicker v3.5.3):** los campos de fecha usan `.spa-datepicker` con `<input type="hidden">` en formato `Y-m-d` para Laravel y campo visible `dd/MM/yyyy` (semana lunes a domingo, `firstDay: 1`, `locale: window.AirDatepickerLocaleEs`).
- **Roles y permisos:** los permisos por rol (`admin`, `recepcionista`, `cajero`, `profesional`) se aplican en `routes/web.php`, en los controladores y en la visibilidad de botones/enlaces en las vistas Blade.
- **Cambios mínimos:** no tocar archivos fuera de la tarea solicitada ni alterar datos reales de la BD sin restaurarlos tras pruebas.

## Comandos de verificación

- Sintaxis PHP: `docker exec tpv_spa_app php -l <ruta/archivo.php>`
- Vistas Blade: `docker exec tpv_spa_app php artisan view:cache && docker exec tpv_spa_app php artisan view:clear`
- Rutas Laravel: `docker exec tpv_spa_app php artisan route:list`
- Sintaxis JS: `node --check public/js/app.js`

## Traspaso de trabajo (HANDOFF.md)

1. Antes de modificar algo, escribe en HANDOFF.md el objetivo y la lista de todos los cambios planeados como casillas [ ].
2. Antes de cada cambio márcalo [~] (en curso) y anota qué archivos tocarás.
3. **Marcado inmediato:** apenas se cumpla y verifique cada paso, objetivo o tarea planeada, marcarla `[x]` de inmediato en `HANDOFF.md` (y en el checklist de la sesión) **antes** de pasar al siguiente paso. **Nunca esperar al final** de todas las tareas para marcarlas en lote.
4. Si decides algo o aparece un error, anótalo en el momento.
5. Si te dicen "continúa": lee HANDOFF.md, revisa los archivos del cambio marcado [~] para ver qué quedó a medias y sigue desde ahí. No rehagas lo marcado [x].
6. **Permisos y autorizaciones:** cada vez que el usuario otorgue un permiso o autorización (de ejecución, archivos, comandos, BD o reglas por rol), añádelo inmediatamente a la sección `## Permisos y autorizaciones acumuladas` de `HANDOFF.md` para no volver a preguntarlo en futuras sesiones. Antes de preguntar por un permiso, revisa esa sección.
7. **Al limpiar `HANDOFF.md`:** borrar únicamente el historial cerrado de tareas y notas obsoletas. **Nunca borrar** estas secciones:
   - `## Permisos y autorizaciones acumuladas` (permisos de ejecución del agente y permisos por rol).
   - `## Instrucciones y decisiones clave para futuras sesiones` (incluye la guía de recuperación de **Bonos**, métodos de pago/moneda mínima `0.10 Bs`, convenciones de `sucursales`/`cabinas`, TPV, Air Datepicker, ClockPicker y caché de assets).
   - La sección de política de limpieza de `HANDOFF.md`.
   - `## Objetivo actual` y `## Cambios planeados` (si aún hay tareas `[ ]` o `[~]` pendientes).
   - El resumen breve de `## Último estado verificado` (actualizarlo en lugar de vaciarlo).
