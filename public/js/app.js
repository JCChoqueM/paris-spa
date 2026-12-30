/* TPV Estética y SPA — JS principal */
(function () {
    'use strict';

    // Toggle sidebar en mobile
    const toggleBtn = document.querySelector('.toggle-sidebar');
    const sidebar = document.querySelector('.spa-sidebar');
    const overlay = document.querySelector('.spa-overlay');

    if (toggleBtn && sidebar && overlay) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('show');
        });
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
        });
    }

    // Mantener .spa-topbar fijo en el viewport visual (especialmente con teclado virtual abierto)
    const topbarEl = document.querySelector('.spa-topbar');
    if (window.visualViewport) {
        let vvRaf = null;
        const syncVisualViewport = () => {
            vvRaf = null;
            const vv = window.visualViewport;
            const offsetTop = Math.max(0, Math.round(vv.offsetTop));
            const kbGap = Math.max(0, Math.round(window.innerHeight - vv.height - vv.offsetTop));
            document.documentElement.style.setProperty('--spa-vvh', `${Math.round(vv.height)}px`);
            document.documentElement.style.setProperty('--spa-vv-top', `${offsetTop}px`);
            document.documentElement.style.setProperty('--spa-kb-gap', `${kbGap}px`);
            if (topbarEl) {
                topbarEl.style.transform = vv.offsetTop > 0.5 ? `translate3d(0, ${vv.offsetTop}px, 0)` : '';
            }
        };
        const scheduleSync = () => {
            if (!vvRaf) vvRaf = requestAnimationFrame(syncVisualViewport);
        };
        window.visualViewport.addEventListener('scroll', scheduleSync, { passive: true });
        window.visualViewport.addEventListener('resize', scheduleSync, { passive: true });
        window.addEventListener('scroll', scheduleSync, { passive: true });
        syncVisualViewport();
    }

    // Tabs simples
    document.querySelectorAll('.spa-tabs').forEach((tabsEl) => {
        const tabs = tabsEl.querySelectorAll('.tab');
        const target = tabsEl.dataset.target;
        const panes = target ? document.querySelectorAll(`${target} .tab-pane`) : [];
        tabs.forEach((tab) => {
            tab.addEventListener('click', (e) => {
                e.preventDefault();
                tabs.forEach((t) => t.classList.remove('active'));
                panes.forEach((p) => p.classList.remove('active'));
                tab.classList.add('active');
                const paneId = tab.dataset.pane;
                if (paneId) {
                    const pane = document.getElementById(paneId);
                    if (pane) pane.classList.add('active');
                }
            });
        });
    });

    // Auto-cerrar alertas
    document.querySelectorAll('.alert[data-autohide]').forEach((alert) => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 400);
        }, 4000);
    });

    // Preview de logo
    const logoInput = document.getElementById('logo');
    const logoPreview = document.getElementById('logo-preview');
    if (logoInput && logoPreview) {
        logoInput.addEventListener('change', (e) => {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => { logoPreview.src = ev.target.result; };
            reader.readAsDataURL(file);
        });
    }

    // Inicializar Fabrik ClockPicker en campos de hora
    if (window.jQuery && typeof window.jQuery.fn.clockpicker === 'function') {
        function parseHoraAMinutos(str) {
            if (!str || !/^\d{2}:\d{2}$/.test(str)) return null;
            const [h, m] = str.split(':').map(Number);
            return h * 60 + m;
        }

        window.jQuery('.clockpicker').each(function () {
            const $wrapper = window.jQuery(this);
            const aperturaStr = $wrapper.attr('data-hora-apertura') || '';
            const cierreStr = $wrapper.attr('data-hora-cierre') || '';
            const aperturaMin = parseHoraAMinutos(aperturaStr);
            const cierreMin = parseHoraAMinutos(cierreStr);
            const tieneRango = aperturaMin !== null && cierreMin !== null;
            const minH = tieneRango ? Math.floor(aperturaMin / 60) : 0;
            const maxH = tieneRango
                ? (cierreMin % 60 === 0 ? Math.floor(cierreMin / 60) - 1 : Math.floor(cierreMin / 60))
                : 23;

            let disabledHours = null;
            if (tieneRango) {
                disabledHours = [];
                for (let h = 0; h < 24; h++) {
                    if (h < minH || h > maxH) disabledHours.push(h);
                }
            }

            function marcarTickActivo(inst, tipo) {
                const $view = tipo === 'minutes' ? inst.minutesView : inst.hoursView;
                const val = parseInt(tipo === 'minutes' ? inst.minutes : inst.hours, 10);
                if (!$view) return;
                $view.find('.clockpicker-tick').each(function () {
                    const $t = window.jQuery(this);
                    $t.toggleClass('active', parseInt($t.text(), 10) === val);
                });
            }

            function instalarSyncTickActivo(inst) {
                if (!inst || inst._spaTickSyncInstalled) return;
                inst._spaTickSyncInstalled = true;
                if (typeof inst.setHand === 'function') {
                    const origSetHand = inst.setHand;
                    inst.setHand = function () {
                        const res = origSetHand.apply(this, arguments);
                        marcarTickActivo(this, this.currentView);
                        return res;
                    };
                }
            }

            function redondearHoraA5(h, m) {
                let min = Math.round(m / 5) * 5;
                let hr = h;
                if (min >= 60) {
                    min = 0;
                    hr = (hr + 1) % 24;
                }
                if (tieneRango) {
                    if (hr < minH) { hr = minH; min = 0; }
                    if (hr > maxH) { hr = maxH; min = 55; }
                }
                return { h: hr, m: min };
            }

            $wrapper.clockpicker({
                placement: 'bottom',
                align: 'left',
                autoclose: true,
                donetext: 'Aceptar',
                twelvehour: false,
                vibrate: true,
                minutestep: 5,
                disabledhours: disabledHours
            });

            // Usar eventos jQuery en lugar de opciones función: Fabrik/clockpicker v0.2.1
            // invoca getTime() -> parseInputValue() antes de cada callback de opción,
            // lo que sobrescribe this.hours/this.minutes con el valor antiguo del <input>.
            $wrapper.on('clockpicker.afterShow', function () {
                const inst = $wrapper.data('clockpicker');
                if (!inst || !inst.hoursView) return;
                instalarSyncTickActivo(inst);
                const r = redondearHoraA5(inst.hours, inst.minutes);
                inst.hours = r.h;
                inst.minutes = r.m;
                if (inst.spanHours) inst.spanHours.html((inst.hours < 10 ? '0' : '') + inst.hours);
                if (inst.spanMinutes) inst.spanMinutes.html((inst.minutes < 10 ? '0' : '') + inst.minutes);
                if (typeof inst.resetClock === 'function') {
                    inst.resetClock(false);
                }
                inst.hoursView.find('.clockpicker-tick').each(function () {
                    const $tick = window.jQuery(this);
                    const h = parseInt($tick.text(), 10);
                    const fuera = tieneRango && (Number.isNaN(h) || h < minH || h > maxH);
                    $tick.toggleClass('disabled', fuera).toggleClass('spa-tick-disabled', fuera);
                });
                marcarTickActivo(inst, 'hours');
            });

            $wrapper.on('clockpicker.afterHourSelect', function () {
                const inst = $wrapper.data('clockpicker');
                if (!inst) return;
                marcarTickActivo(inst, 'minutes');
            });

            $wrapper.on('clockpicker.afterDone', function () {
                const inst = $wrapper.data('clockpicker');
                if (inst) {
                    const r = redondearHoraA5(inst.hours, inst.minutes);
                    inst.hours = r.h;
                    inst.minutes = r.m;
                    const hhmm = `${(r.h < 10 ? '0' : '') + r.h}:${(r.m < 10 ? '0' : '') + r.m}`;
                    $wrapper.find('input').val(hhmm);
                }
                $wrapper.find('input').each(function () {
                    this.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
        });
    }

    // Inicializar Air Datepicker v3 en español (Lunes a Domingo)
    function parseIsoDateLocal(str) {
        if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
        const [y, m, d] = str.split('-').map(Number);
        return new Date(y, m - 1, d);
    }

    function formatIsoDateLocal(date) {
        if (!(date instanceof Date) || Number.isNaN(date.getTime())) return '';
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    if (typeof window.AirDatepicker === 'function' && window.AirDatepickerLocaleEs) {
        const todayButton = {
            content: (dp) => dp.locale.today || 'Hoy',
            onClick: (dp) => {
                const hoy = new Date();
                hoy.setHours(0, 0, 0, 0);
                dp.setViewDate(hoy);
                const yaSeleccionado = dp.selectedDates.some(
                    (d) => d.getFullYear() === hoy.getFullYear()
                        && d.getMonth() === hoy.getMonth()
                        && d.getDate() === hoy.getDate()
                );
                if (!yaSeleccionado) {
                    dp.selectDate(hoy);
                }
                dp.hide();
            }
        };

        const MAPA_DIAS_JS = ['dom', 'lun', 'mar', 'mie', 'jue', 'vie', 'sab'];

        document.querySelectorAll('.spa-datepicker').forEach((wrapper) => {
            const visibleInput = wrapper.querySelector('input.air-datepicker-input');
            const hiddenInput = wrapper.querySelector('input[type="hidden"]');
            const addon = wrapper.querySelector('.input-group-addon');
            if (!visibleInput || !hiddenInput) return;

            const isRequired = visibleInput.hasAttribute('required');
            const initialDate = parseIsoDateLocal(hiddenInput.value);
            const minDateAttr = wrapper.getAttribute('data-min-date');
            const diasAttr = (wrapper.getAttribute('data-dias-laborales') || '').trim();
            const diasLaborales = diasAttr
                ? diasAttr.split(',').map((d) => d.trim().toLowerCase()).filter(Boolean)
                : [];
            let minDateOpt;
            if (minDateAttr === 'today') {
                const hoy = new Date();
                hoy.setHours(0, 0, 0, 0);
                minDateOpt = hoy;
            } else if (minDateAttr) {
                minDateOpt = parseIsoDateLocal(minDateAttr) || undefined;
            }

            const dp = new window.AirDatepicker(visibleInput, {
                locale: window.AirDatepickerLocaleEs,
                firstDay: 1,
                dateFormat: 'dd/MM/yyyy',
                selectedDates: initialDate ? [initialDate] : [],
                minDate: minDateOpt,
                toggleSelected: false,
                autoClose: true,
                position: 'bottom left',
                buttons: isRequired ? [todayButton] : [todayButton, 'clear'],
                onRenderCell({ date, cellType }) {
                    if (cellType === 'day' && diasLaborales.length > 0) {
                        const clave = MAPA_DIAS_JS[date.getDay()];
                        if (!diasLaborales.includes(clave)) {
                            return { disabled: true };
                        }
                    }
                    return {};
                },
                onSelect({ date }) {
                    hiddenInput.value = date ? formatIsoDateLocal(date) : '';
                    hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
            wrapper._spaDp = dp;

            // Si el usuario vuelve a hacer clic en la fecha ya seleccionada, mantenerla y cerrar
            if (dp.$datepicker) {
                dp.$datepicker.addEventListener('click', (e) => {
                    const cell = e.target.closest('.air-datepicker-cell.-day-.-selected-');
                    if (cell && !cell.classList.contains('-disabled-') && dp.currentView === 'days') {
                        setTimeout(() => {
                            if (dp.visible) dp.hide();
                        }, 0);
                    }
                });
            }

            if (addon) {
                addon.addEventListener('click', () => {
                    if (dp.visible) {
                        dp.hide();
                    } else {
                        visibleInput.focus();
                        dp.show();
                    }
                });
            }
        });
    }

    // ===== Helpers globales reutilizables (patrones de /citas/create) =====
    let spaToastTimer = null;

    function formatearDuracion(totalMin) {
        const total = Math.max(0, Math.round(Number(totalMin) || 0));
        if (total < 60) return `${total} min`;
        const h = Math.floor(total / 60);
        const m = total % 60;
        return m > 0 ? `${h} h ${m} min` : `${h} h`;
    }

    function normalizarTexto(str) {
        return String(str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    }

    function scrollAlTope(target) {
        const el = typeof target === 'string' ? document.querySelector(target) : target;
        if (!el) return;
        const tb = document.querySelector('.spa-topbar');
        const offset = (tb ? tb.getBoundingClientRect().height : 50) + 10;
        const y = el.getBoundingClientRect().top + window.scrollY - offset;
        window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
    }

    function toast(texto, tipo = 'ok', ms = 2800) {
        const el = document.getElementById('spa-toast');
        const icon = document.getElementById('spa-toast-icon');
        const text = document.getElementById('spa-toast-text');
        if (!el || !text || !texto) return;

        el.classList.remove('is-ok', 'is-error', 'is-warn', 'is-info', 'is-client', 'is-del');
        const map = {
            ok:     { cls: 'is-ok',     ico: 'bi bi-check-circle-fill' },
            error:  { cls: 'is-error',  ico: 'bi bi-exclamation-circle-fill' },
            warn:   { cls: 'is-warn',   ico: 'bi bi-exclamation-triangle-fill' },
            info:   { cls: 'is-info',   ico: 'bi bi-info-circle-fill' },
            client: { cls: 'is-client', ico: 'bi bi-person-check-fill' },
            del:    { cls: 'is-del',    ico: 'bi bi-dash-circle-fill' },
        };
        const cfg = map[tipo] || map.ok;
        el.classList.add(cfg.cls);
        if (icon) icon.className = cfg.ico;
        text.textContent = texto;
        el.classList.add('is-show');
        clearTimeout(spaToastTimer);
        spaToastTimer = setTimeout(() => {
            el.classList.remove('is-show');
        }, ms);
    }

    function resaltar(target, mensaje = '') {
        const el = typeof target === 'string' ? document.querySelector(target) : target;
        if (!el) return;
        const anchor = el.closest('.spa-search-box, .spa-datepicker, .clockpicker, .input-group') || el;
        const prev = anchor.querySelector('.spa-guide-tip');
        if (prev) prev.remove();

        el.classList.remove('spa-attention');
        void el.offsetWidth;
        el.classList.add('spa-attention');

        let tipEl = null;
        if (mensaje) {
            anchor.classList.add('spa-guide-anchor');
            tipEl = document.createElement('span');
            tipEl.className = 'spa-guide-tip';
            tipEl.innerHTML = '<i class="bi bi-arrow-down-circle-fill"></i> ';
            tipEl.appendChild(document.createTextNode(mensaje));
            anchor.appendChild(tipEl);
        }

        const limpiar = () => {
            el.classList.remove('spa-attention');
            if (tipEl && tipEl.parentNode) tipEl.remove();
        };
        el.addEventListener('focus', limpiar, { once: true });
        el.addEventListener('input', limpiar, { once: true });
        el.addEventListener('click', limpiar, { once: true });
        el.addEventListener('change', limpiar, { once: true });
        setTimeout(limpiar, 3400);
    }

    function usarFechaHoraActual(fechaSelector, horaSelector, triggerBtn = null) {
        const ahora = new Date();
        // Redondear al múltiplo de 5 minutos más cercano
        const minsRed = Math.round(ahora.getMinutes() / 5) * 5;
        ahora.setMinutes(minsRed, 0, 0);
        const yyyy = ahora.getFullYear();
        const mm = String(ahora.getMonth() + 1).padStart(2, '0');
        const dd = String(ahora.getDate()).padStart(2, '0');
        const hh = String(ahora.getHours()).padStart(2, '0');
        const mi = String(ahora.getMinutes()).padStart(2, '0');
        const fechaIso = `${yyyy}-${mm}-${dd}`;
        const horaStr = `${hh}:${mi}`;

        const fechaEl = typeof fechaSelector === 'string' ? document.querySelector(fechaSelector) : fechaSelector;
        if (fechaEl) {
            fechaEl.value = fechaIso;
            const wrap = fechaEl.closest('.spa-datepicker');
            if (wrap && wrap._spaDp) {
                wrap._spaDp.selectDate(new Date(ahora.getFullYear(), ahora.getMonth(), ahora.getDate()), { silent: true });
            }
            const vis = wrap ? wrap.querySelector('.air-datepicker-input') : null;
            if (vis) vis.value = `${dd}/${mm}/${yyyy}`;
            fechaEl.dispatchEvent(new Event('change', { bubbles: true }));
        }

        const horaEl = typeof horaSelector === 'string' ? document.querySelector(horaSelector) : horaSelector;
        if (horaEl) {
            horaEl.value = horaStr;
            if (window.jQuery) {
                const cp = window.jQuery(horaEl).closest('.clockpicker').data('clockpicker');
                if (cp) {
                    cp.hours = ahora.getHours();
                    cp.minutes = ahora.getMinutes();
                    cp.amOrPm = ahora.getHours() >= 12 ? 'PM' : 'AM';
                }
            }
            horaEl.dispatchEvent(new Event('change', { bubbles: true }));
        }

        if (triggerBtn) {
            triggerBtn.classList.add('is-pulse');
            setTimeout(() => triggerBtn.classList.remove('is-pulse'), 650);
        }
        toast(`Fecha y hora: ${dd}/${mm}/${yyyy} · ${horaStr}`, 'info', 2200);
    }

    // Buscador instantáneo sin tildes para tablas/listas con data-search
    function initBuscadorRapido(opts = {}) {
        const input = typeof opts.input === 'string' ? document.querySelector(opts.input) : opts.input;
        const clearBtn = typeof opts.clearBtn === 'string' ? document.querySelector(opts.clearBtn) : opts.clearBtn;
        const items = Array.from(document.querySelectorAll(opts.items || ''));
        const emptyEl = opts.empty ? document.querySelector(opts.empty) : null;
        if (!input || items.length === 0) return;

        const filtrar = () => {
            const q = normalizarTexto(input.value);
            if (clearBtn) clearBtn.classList.toggle('d-none', q === '');
            let visibles = 0;
            items.forEach((el) => {
                const hay = normalizarTexto(el.dataset.search || el.textContent);
                const match = !q || hay.includes(q);
                el.classList.toggle('d-none', !match);
                if (match) visibles++;
            });
            if (emptyEl) emptyEl.classList.toggle('d-none', visibles > 0);
        };

        input.addEventListener('input', filtrar);
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                input.value = '';
                filtrar();
                input.focus();
            });
        }
        filtrar();
    }

    window.SpaUI = {
        formatearDuracion,
        normalizarTexto,
        scrollAlTope,
        toast,
        resaltar,
        usarFechaHoraActual,
        initBuscadorRapido,
    };

    // Inicializar flashes de sesión como toast pill en la altura del header
    const flashEl = document.getElementById('spa-flash-data');
    if (flashEl) {
        if (flashEl.dataset.success) {
            toast(flashEl.dataset.success, 'ok', 3400);
        } else if (flashEl.dataset.error) {
            toast(flashEl.dataset.error, 'error', 4200);
        }
    }

    // Delegación declarativa para botones "Usar fecha y hora actual"
    document.querySelectorAll('[data-spa-ahora-fecha]').forEach((btn) => {
        btn.addEventListener('click', () => {
            usarFechaHoraActual(btn.dataset.spaAhoraFecha, btn.dataset.spaAhoraHora, btn);
        });
    });

    // Delegación declarativa para paneles de filtro desplegables
    document.querySelectorAll('[data-spa-filter-toggle]').forEach((btn) => {
        const panel = document.querySelector(btn.dataset.spaFilterToggle);
        if (!panel) return;
        const setOpen = (open) => {
            panel.hidden = !open;
            btn.classList.toggle('is-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        btn.addEventListener('click', () => setOpen(panel.hidden));
    });

    // Delegación declarativa para buscadores rápidos sin tildes
    document.querySelectorAll('[data-spa-quick-search]').forEach((input) => {
        initBuscadorRapido({
            input,
            clearBtn: input.dataset.spaClear || null,
            items: input.dataset.spaQuickSearch,
            empty: input.dataset.spaEmpty || null,
        });
    });

    // Delegación declarativa para saltos suaves con scrollAlTope
    document.querySelectorAll('[data-spa-jump]').forEach((btn) => {
        btn.addEventListener('click', () => {
            scrollAlTope(btn.dataset.spaJump);
            if (btn.dataset.spaHighlight) {
                setTimeout(() => resaltar(btn.dataset.spaHighlight, btn.dataset.spaTip || ''), 200);
            }
        });
    });

    // Guía visual automática si hay un campo con error de validación del servidor (.is-invalid)
    const firstInvalid = document.querySelector('form .is-invalid:not([type="hidden"])');
    if (firstInvalid && !document.getElementById('form-cita')) {
        setTimeout(() => {
            scrollAlTope(firstInvalid);
            resaltar(firstInvalid, 'Revisa este campo');
        }, 220);
    }
})();
