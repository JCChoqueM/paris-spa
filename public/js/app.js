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

    // Preservar posición de scroll de .spa-sidebar al navegar entre vistas
    if (sidebar) {
        const SIDEBAR_SCROLL_KEY = 'spa_sidebar_scroll';
        const saveSidebarScroll = () => {
            try {
                sessionStorage.setItem(SIDEBAR_SCROLL_KEY, String(Math.round(sidebar.scrollTop)));
            } catch (e) {}
        };
        const restoreSidebarScroll = () => {
            try {
                const raw = sessionStorage.getItem(SIDEBAR_SCROLL_KEY);
                if (raw !== null) {
                    const y = parseInt(raw, 10);
                    if (!Number.isNaN(y) && y >= 0) {
                        sidebar.scrollTop = y;
                        return;
                    }
                }
            } catch (e) {}
            const active = sidebar.querySelector('.nav-link.active');
            if (active && typeof active.scrollIntoView === 'function') {
                active.scrollIntoView({ block: 'nearest' });
            }
        };

        restoreSidebarScroll();
        requestAnimationFrame(restoreSidebarScroll);

        let sbTimer = null;
        sidebar.addEventListener('scroll', () => {
            clearTimeout(sbTimer);
            sbTimer = setTimeout(saveSidebarScroll, 60);
        }, { passive: true });
        sidebar.querySelectorAll('a').forEach((a) => {
            a.addEventListener('click', saveSidebarScroll);
        });
        window.addEventListener('pagehide', saveSidebarScroll);
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                if (sidebar.classList.contains('open')) {
                    requestAnimationFrame(restoreSidebarScroll);
                }
            });
        }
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

    // Tabs simples (con soporte para hash en URL, ej. /configuracion#tab-moneda)
    document.querySelectorAll('.spa-tabs').forEach((tabsEl) => {
        const tabs = tabsEl.querySelectorAll('.tab');
        const target = tabsEl.dataset.target;
        const panes = target ? document.querySelectorAll(`${target} .tab-pane`) : [];
        const activar = (tab) => {
            tabs.forEach((t) => t.classList.remove('active'));
            panes.forEach((p) => p.classList.remove('active'));
            tab.classList.add('active');
            const paneId = tab.dataset.pane;
            if (paneId) {
                const pane = document.getElementById(paneId);
                if (pane) pane.classList.add('active');
            }
        };
        tabs.forEach((tab) => {
            tab.addEventListener('click', (e) => {
                e.preventDefault();
                activar(tab);
            });
        });
        const hashPane = window.location.hash ? window.location.hash.slice(1) : '';
        if (hashPane) {
            const matchTab = Array.from(tabs).find((t) => t.dataset.pane === hashPane);
            if (matchTab) activar(matchTab);
        }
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
            const isBirthdateFlow = wrapper.getAttribute('data-birthdate-flow') === '1';
            const initialDate = parseIsoDateLocal(hiddenInput.value);

            if (isBirthdateFlow) {
                const MESES_CORTOS = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
                const hoy = new Date();
                hoy.setHours(0, 0, 0, 0);

                let pickedDay = initialDate ? initialDate.getDate() : null;
                let pickedMonth = initialDate ? initialDate.getMonth() : null;
                let pickedYear = initialDate ? initialDate.getFullYear() : null;
                let finalizing = false;
                let stepsBar = null;
                let captionEl = null;

                const syncStepUI = (dpInst) => {
                    if (!dpInst?.$datepicker) return;
                    const view = dpInst.currentView || 'days';
                    dpInst.$datepicker.classList.toggle('spa-bdp-view-days', view === 'days');
                    dpInst.$datepicker.classList.toggle('spa-bdp-view-months', view === 'months');
                    dpInst.$datepicker.classList.toggle('spa-bdp-view-years', view === 'years');

                    if (stepsBar) {
                        const vals = {
                            days: pickedDay ? String(pickedDay).padStart(2, '0') : '',
                            months: pickedMonth !== null ? MESES_CORTOS[pickedMonth] : '',
                            years: pickedYear ? String(pickedYear) : '',
                        };
                        stepsBar.querySelectorAll('.spa-bdp-step').forEach((btn) => {
                            const v = btn.dataset.view;
                            btn.classList.toggle('is-active', v === view);
                            btn.classList.toggle('is-done', Boolean(vals[v]) && v !== view);
                            const valEl = btn.querySelector('.val');
                            if (valEl) valEl.textContent = vals[v];
                        });
                    }
                    if (captionEl) {
                        captionEl.textContent = view === 'days'
                            ? 'Paso 1: elige el día'
                            : (view === 'months' ? 'Paso 2: elige el mes' : 'Paso 3: elige el año');
                    }
                };

                const viewDateParaPaso = (view) => {
                    if (view === 'days') return new Date(2001, 0, 1); // Lun 1 Ene 2001: 1..31 sin espacios vacíos
                    if (view === 'months') return new Date(pickedYear || 2001, 0, 1);
                    return new Date(pickedYear || 1995, pickedMonth ?? 0, 1);
                };

                const dp = new window.AirDatepicker(visibleInput, {
                    locale: window.AirDatepickerLocaleEs,
                    firstDay: 1,
                    dateFormat: 'dd/MM/yyyy',
                    classes: 'spa-bdp-picker',
                    selectedDates: initialDate ? [initialDate] : [],
                    startDate: new Date(2001, 0, 1),
                    showOtherMonths: false,
                    selectOtherMonths: false,
                    toggleSelected: false,
                    autoClose: false,
                    position: 'bottom left',
                    buttons: isRequired ? [] : ['clear'],
                    onRenderCell({ date, cellType }) {
                        if (cellType === 'year') {
                            if (date.getFullYear() > hoy.getFullYear()) return { disabled: true };
                            if (pickedYear !== null && date.getFullYear() === pickedYear) return { classes: '-spa-picked-' };
                        }
                        if (cellType === 'month' && pickedMonth !== null && date.getMonth() === pickedMonth) {
                            return { classes: '-spa-picked-' };
                        }
                        if (cellType === 'day' && pickedDay !== null && date.getMonth() === 0 && date.getDate() === pickedDay) {
                            return { classes: '-spa-picked-' };
                        }
                        return {};
                    },
                    onShow(isFinished) {
                        if (isFinished) return;
                        const cur = parseIsoDateLocal(hiddenInput.value);
                        pickedDay = cur ? cur.getDate() : null;
                        pickedMonth = cur ? cur.getMonth() : null;
                        pickedYear = cur ? cur.getFullYear() : null;
                        dp.setViewDate(viewDateParaPaso('days'));
                        dp.setCurrentView('days');
                        syncStepUI(dp);
                    },
                    onChangeView() {
                        syncStepUI(dp);
                    },
                    onSelect({ date }) {
                        if (finalizing) {
                            hiddenInput.value = date ? formatIsoDateLocal(date) : '';
                            hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                        } else if (!date) {
                            pickedDay = null;
                            pickedMonth = null;
                            pickedYear = null;
                            hiddenInput.value = '';
                            hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                            dp.setViewDate(viewDateParaPaso('days'));
                            dp.setCurrentView('days');
                            syncStepUI(dp);
                        }
                    },
                });
                wrapper._spaDp = dp;

                if (dp.$datepicker) {
                    const header = document.createElement('div');
                    header.innerHTML = `
                        <div class="spa-bdp-steps" role="tablist" aria-label="Pasos de fecha de nacimiento">
                            <button type="button" class="spa-bdp-step is-active" data-view="days">1 Día <span class="val"></span></button>
                            <button type="button" class="spa-bdp-step" data-view="months">2 Mes <span class="val"></span></button>
                            <button type="button" class="spa-bdp-step" data-view="years">3 Año <span class="val"></span></button>
                        </div>
                        <div class="spa-bdp-caption">Paso 1: elige el día</div>
                    `;
                    stepsBar = header.querySelector('.spa-bdp-steps');
                    captionEl = header.querySelector('.spa-bdp-caption');
                    dp.$datepicker.insertBefore(header, dp.$datepicker.firstChild);

                    // Interceptar en fase capture para controlar Día -> Mes -> Año sin cerrar el calendario
                    dp.$datepicker.addEventListener('click', (e) => {
                        const stepBtn = e.target.closest('.spa-bdp-step');
                        if (stepBtn) {
                            e.preventDefault();
                            e.stopPropagation();
                            const targetView = stepBtn.dataset.view;
                            if (targetView) {
                                dp.setViewDate(viewDateParaPaso(targetView));
                                dp.setCurrentView(targetView);
                                syncStepUI(dp);
                            }
                            return;
                        }

                        const cell = e.target.closest('.air-datepicker-cell');
                        if (!cell || cell.classList.contains('-disabled-')) return;

                        if (dp.currentView === 'days' && cell.classList.contains('-day-') && !cell.classList.contains('-other-month-')) {
                            e.preventDefault();
                            e.stopPropagation();
                            pickedDay = parseInt(cell.dataset.date, 10);
                            dp.setViewDate(viewDateParaPaso('months'));
                            dp.setCurrentView('months');
                            syncStepUI(dp);
                            return;
                        }

                        if (dp.currentView === 'months' && cell.classList.contains('-month-')) {
                            e.preventDefault();
                            e.stopPropagation();
                            pickedMonth = parseInt(cell.dataset.month, 10);
                            dp.setViewDate(viewDateParaPaso('years'));
                            dp.setCurrentView('years');
                            syncStepUI(dp);
                            return;
                        }

                        if (dp.currentView === 'years' && cell.classList.contains('-year-')) {
                            e.preventDefault();
                            e.stopPropagation();
                            const y = parseInt(cell.dataset.year, 10);
                            pickedYear = y;
                            if (pickedDay === null) {
                                dp.setViewDate(viewDateParaPaso('days'));
                                dp.setCurrentView('days');
                                syncStepUI(dp);
                                return;
                            }
                            if (pickedMonth === null) {
                                dp.setViewDate(viewDateParaPaso('months'));
                                dp.setCurrentView('months');
                                syncStepUI(dp);
                                return;
                            }
                            const maxD = new Date(y, pickedMonth + 1, 0).getDate();
                            const finalD = Math.min(pickedDay, maxD);
                            const candidate = new Date(y, pickedMonth, finalD);
                            if (candidate > hoy) {
                                if (typeof toast === 'function') {
                                    toast('La fecha de nacimiento no puede ser futura.', 'warn', 2600);
                                }
                                return;
                            }
                            if (finalD !== pickedDay && typeof toast === 'function') {
                                toast(`Día ajustado a ${finalD} para ${MESES_CORTOS[pickedMonth]} ${y}`, 'info', 2200);
                            }
                            pickedDay = finalD;
                            finalizing = true;
                            dp.selectDate(candidate);
                            finalizing = false;
                            hiddenInput.value = formatIsoDateLocal(candidate);
                            hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
                            if (dp.visible) dp.hide();
                        }
                    }, true);

                    syncStepUI(dp);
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
                return;
            }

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

    // ===== Client Picker reutilizable (idéntico a /citas/create) =====
    function inicialesPersona(nombre) {
        const parts = String(nombre || '').trim().split(/\s+/).filter(Boolean);
        if (parts.length === 0) return '—';
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }

    function initClientPicker(opts = {}) {
        const root = typeof opts.root === 'string' ? document.querySelector(opts.root) : opts.root;
        if (!root) return null;

        const clientes = Array.isArray(opts.clientes) ? opts.clientes : [];
        const hiddenInput = root.querySelector('[data-cp-input]');
        const searchArea = root.querySelector('[data-cp-search-area]');
        const searchInput = root.querySelector('[data-cp-search]');
        const clearBtn = root.querySelector('[data-cp-clear]');
        const dropdown = root.querySelector('[data-cp-dropdown]');
        const ddCount = root.querySelector('[data-cp-count]');
        const ddList = root.querySelector('[data-cp-list]');
        const selCard = root.querySelector('[data-cp-selected]');
        const selAvatar = root.querySelector('[data-cp-avatar]');
        const selName = root.querySelector('[data-cp-name]');
        const selMeta = root.querySelector('[data-cp-meta]');
        const changeBtn = root.querySelector('[data-cp-change]');
        const removeBtn = root.querySelector('[data-cp-remove]');
        const allergyNote = root.querySelector('[data-cp-allergy]');
        const allergyText = root.querySelector('[data-cp-allergy-text]');
        const locked = Boolean(opts.locked);
        const allowEmpty = opts.allowEmpty !== false;
        const onSelect = typeof opts.onSelect === 'function' ? opts.onSelect : null;

        const map = new Map();
        clientes.forEach((c) => map.set(String(c.id), c));

        let filtered = [];
        let activeIdx = -1;
        let isOpen = false;

        function setDropdownOpen(open) {
            if (locked || !dropdown || !searchInput) return;
            isOpen = open;
            dropdown.classList.toggle('d-none', !open);
            searchInput.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (clearBtn) {
                clearBtn.classList.toggle('d-none', !open && searchInput.value.trim() === '');
            }
        }

        function renderOptions() {
            if (!ddList) return;
            const q = normalizarTexto(searchInput ? searchInput.value : '');
            filtered = clientes.filter((c) => {
                if (!q) return true;
                const hay = normalizarTexto(`${c.nombre || ''} ${c.telefono || ''} ${c.email || ''}`);
                return hay.includes(q);
            });
            if (ddCount) {
                ddCount.textContent = filtered.length === 1 ? '1 cliente' : `${filtered.length} clientes`;
            }
            ddList.innerHTML = '';
            const currentId = hiddenInput ? String(hiddenInput.value || '') : '';

            if (filtered.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'spa-client-empty';
                empty.textContent = q ? 'Sin clientes que coincidan.' : 'No hay clientes registrados.';
                ddList.appendChild(empty);
                activeIdx = -1;
                return;
            }

            const slice = filtered.slice(0, 60);
            slice.forEach((c, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'spa-client-opt';
                if (String(c.id) === currentId) btn.classList.add('is-selected');
                if (idx === activeIdx) btn.classList.add('is-active');
                btn.setAttribute('role', 'option');

                const av = document.createElement('span');
                av.className = 'spa-client-avatar';
                av.textContent = inicialesPersona(c.nombre);

                const main = document.createElement('div');
                main.className = 'spa-client-opt-main';
                const nm = document.createElement('div');
                nm.className = 'spa-client-opt-name';
                nm.textContent = c.nombre || '—';
                const meta = document.createElement('div');
                meta.className = 'spa-client-opt-meta';
                const parts = [];
                if (c.telefono) parts.push(c.telefono);
                if (c.email) parts.push(c.email);
                if (c.alergias) parts.push('⚠ Alergias');
                meta.textContent = parts.join(' · ') || 'Sin datos de contacto';
                main.appendChild(nm);
                main.appendChild(meta);

                btn.appendChild(av);
                btn.appendChild(main);
                btn.addEventListener('click', () => selectClient(c, true));
                ddList.appendChild(btn);
            });
        }

        function updateAllergy(cliente) {
            if (!allergyNote) return;
            const txt = cliente && cliente.alergias ? String(cliente.alergias).trim() : '';
            if (txt) {
                if (allergyText) allergyText.textContent = txt;
                allergyNote.classList.remove('d-none');
            } else {
                allergyNote.classList.add('d-none');
            }
        }

        function showSelectedCard(cliente) {
            if (!selCard) return;
            if (!cliente) {
                selCard.classList.add('d-none');
                if (searchArea && !locked) searchArea.classList.remove('d-none');
                updateAllergy(null);
                return;
            }
            if (selAvatar) selAvatar.textContent = inicialesPersona(cliente.nombre);
            if (selName) selName.textContent = cliente.nombre || '—';
            if (selMeta) {
                selMeta.innerHTML = '';
                const parts = [];
                if (cliente.telefono) parts.push(cliente.telefono);
                if (cliente.email) parts.push(cliente.email);
                (parts.length ? parts : ['Cliente registrado']).forEach((p) => {
                    const s = document.createElement('span');
                    s.textContent = p;
                    selMeta.appendChild(s);
                });
            }
            selCard.classList.remove('d-none');
            if (searchArea) searchArea.classList.add('d-none');
            updateAllergy(cliente);
        }

        function selectClient(cliente, notify = false) {
            if (hiddenInput) {
                hiddenInput.value = cliente ? String(cliente.id) : '';
                hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
            showSelectedCard(cliente);
            setDropdownOpen(false);
            if (searchInput) searchInput.value = '';
            activeIdx = -1;
            if (notify && cliente) {
                toast(`Cliente: ${cliente.nombre}`, 'client', 2200);
            }
            if (onSelect) onSelect(cliente);
        }

        if (searchInput && !locked) {
            searchInput.addEventListener('focus', () => {
                renderOptions();
                setDropdownOpen(true);
            });
            searchInput.addEventListener('input', () => {
                activeIdx = -1;
                renderOptions();
                setDropdownOpen(true);
            });
            searchInput.addEventListener('keydown', (e) => {
                const max = Math.min(filtered.length, 60);
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (!isOpen) { renderOptions(); setDropdownOpen(true); }
                    if (max > 0) {
                        activeIdx = (activeIdx + 1) % max;
                        renderOptions();
                        ddList?.querySelectorAll('.spa-client-opt')[activeIdx]?.scrollIntoView({ block: 'nearest' });
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (max > 0) {
                        activeIdx = activeIdx <= 0 ? max - 1 : activeIdx - 1;
                        renderOptions();
                        ddList?.querySelectorAll('.spa-client-opt')[activeIdx]?.scrollIntoView({ block: 'nearest' });
                    }
                } else if (e.key === 'Enter' && isOpen && activeIdx >= 0 && filtered[activeIdx]) {
                    e.preventDefault();
                    selectClient(filtered[activeIdx], true);
                } else if (e.key === 'Escape') {
                    setDropdownOpen(false);
                    searchInput.blur();
                }
            });
        }

        if (clearBtn && searchInput && !locked) {
            clearBtn.addEventListener('click', () => {
                if (searchInput.value.trim() !== '') {
                    searchInput.value = '';
                    activeIdx = -1;
                    renderOptions();
                    searchInput.focus();
                } else {
                    setDropdownOpen(false);
                    searchInput.blur();
                }
            });
        }

        if (changeBtn && !locked) {
            changeBtn.addEventListener('click', () => {
                if (selCard) selCard.classList.add('d-none');
                if (searchArea) searchArea.classList.remove('d-none');
                if (searchInput) {
                    searchInput.value = '';
                    renderOptions();
                    setDropdownOpen(true);
                    searchInput.focus();
                }
            });
        }

        if (removeBtn && !locked && allowEmpty) {
            removeBtn.addEventListener('click', () => {
                selectClient(null, false);
                toast('Cliente eventual', 'info', 1600);
            });
        }

        document.addEventListener('click', (e) => {
            if (isOpen && !root.contains(e.target)) {
                setDropdownOpen(false);
            }
        });

        // Estado inicial
        const initialId = hiddenInput ? String(hiddenInput.value || '') : '';
        if (initialId && map.has(initialId)) {
            showSelectedCard(map.get(initialId));
        } else {
            showSelectedCard(null);
        }

        return {
            selectById: (id, notify = false) => selectClient(id ? map.get(String(id)) || null : null, notify),
            getSelected: () => (hiddenInput && hiddenInput.value ? map.get(String(hiddenInput.value)) || null : null),
        };
    }

    // ===== Barra flotante de navegación de secciones (scroll-spy + hide con pickers) =====
    function initFloatNav(navSelector, extraHideSelectors = []) {
        const nav = typeof navSelector === 'string' ? document.querySelector(navSelector) : navSelector;
        if (!nav) return null;

        const buttons = Array.from(nav.querySelectorAll('[data-spa-jump]'));
        const extraEls = extraHideSelectors.map((s) => document.querySelector(s)).filter(Boolean);

        function pickerAbierto() {
            const adpOpen = document.querySelector('.air-datepicker.-active-');
            const cpOpen = Array.from(document.querySelectorAll('.clockpicker-popover')).some(
                (el) => window.getComputedStyle(el).display !== 'none'
            );
            return Boolean(adpOpen || cpOpen);
        }

        function sync() {
            const hide = pickerAbierto();
            nav.classList.toggle('is-hidden', hide);
            extraEls.forEach((el) => el.classList.toggle('is-hidden', hide));

            const tb = document.querySelector('.spa-topbar');
            const probeY = (tb ? tb.getBoundingClientRect().height : 50) + 110;
            let activeIdx = 0;
            buttons.forEach((btn, idx) => {
                const target = document.querySelector(btn.dataset.spaJump || '');
                if (target && target.getBoundingClientRect().top <= probeY) {
                    activeIdx = idx;
                }
            });
            buttons.forEach((btn, idx) => {
                btn.classList.toggle('is-active', idx === activeIdx);
            });
        }

        let raf = null;
        const schedule = () => {
            if (!raf) raf = requestAnimationFrame(() => { raf = null; sync(); });
        };

        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', schedule, { passive: true });
        document.addEventListener('click', () => {
            setTimeout(schedule, 80);
            setTimeout(schedule, 260);
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') setTimeout(schedule, 220);
        });
        if (window.jQuery) {
            window.jQuery('.clockpicker').on('clockpicker.afterShow clockpicker.afterHide clockpicker.afterDone', schedule);
        }
        sync();
        return { sync };
    }

    // ===== Radio pills desmarcables al volver a pulsar =====
    function initRadioPillToggle(selector) {
        document.querySelectorAll(selector).forEach((radio) => {
            let wasChecked = false;
            const mark = () => { wasChecked = radio.checked; };
            radio.addEventListener('pointerdown', mark);
            const lbl = radio.closest('label');
            if (lbl) lbl.addEventListener('pointerdown', mark);
            radio.addEventListener('click', () => {
                if (wasChecked) {
                    radio.checked = false;
                    radio.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });
    }

    window.SpaUI = {
        formatearDuracion,
        normalizarTexto,
        scrollAlTope,
        toast,
        resaltar,
        usarFechaHoraActual,
        initBuscadorRapido,
        initClientPicker,
        initFloatNav,
        initRadioPillToggle,
    };

    // Inicializar barras flotantes declarativas
    document.querySelectorAll('[data-spa-float-nav]').forEach((nav) => {
        const extra = nav.dataset.spaExtraHide ? nav.dataset.spaExtraHide.split(',').map((s) => s.trim()) : [];
        initFloatNav(nav, extra);
    });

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

    // Delegación declarativa para paneles de filtro desplegables (cierra con botón, Escape o clic fuera)
    const spaFilterControls = [];
    document.querySelectorAll('[data-spa-filter-toggle]').forEach((btn) => {
        const panel = document.querySelector(btn.dataset.spaFilterToggle);
        if (!panel) return;
        const setOpen = (open) => {
            panel.hidden = !open;
            btn.classList.toggle('is-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        btn.addEventListener('click', () => setOpen(panel.hidden));
        spaFilterControls.push({ btn, panel, setOpen });
    });
    if (spaFilterControls.length > 0) {
        document.addEventListener('keydown', (e) => {
            if (e.key !== 'Escape') return;
            spaFilterControls.forEach(({ panel, setOpen }) => {
                if (!panel.hidden) setOpen(false);
            });
        });
        document.addEventListener('click', (e) => {
            spaFilterControls.forEach(({ btn, panel, setOpen }) => {
                if (!panel.hidden && !panel.contains(e.target) && !btn.contains(e.target)) {
                    setOpen(false);
                }
            });
        });
    }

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

    // Toggle rápido de estado Activo / Inactivo con un clic
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-spa-toggle-estado]');
        if (!btn || btn.disabled) return;
        const url = btn.dataset.spaToggleEstado;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        if (!url) return;

        btn.disabled = true;
        btn.classList.add('is-loading');
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.ok) {
                toast(data.message || 'No se pudo actualizar el estado.', 'error', 3000);
                return;
            }
            const activo = Boolean(data.activo);
            const fem = btn.dataset.femenino === '1';
            btn.classList.toggle('success', activo);
            btn.classList.toggle('danger', !activo);
            btn.dataset.activo = activo ? '1' : '0';
            btn.setAttribute('aria-pressed', activo ? 'true' : 'false');
            btn.setAttribute('title', activo ? 'Clic para desactivar' : 'Clic para activar');
            const ico = btn.querySelector('i');
            if (ico) {
                ico.classList.toggle('bi-toggle-on', activo);
                ico.classList.toggle('bi-toggle-off', !activo);
            }
            const lbl = btn.querySelector('span');
            if (lbl) {
                lbl.textContent = data.label || (fem ? (activo ? 'Activa' : 'Inactiva') : (activo ? 'Activo' : 'Inactivo'));
            }
            toast(data.message || (activo ? 'Activado.' : 'Desactivado.'), activo ? 'ok' : 'warn', 2400);
        } catch (err) {
            toast('Error de conexión al cambiar el estado.', 'error', 3000);
        } finally {
            btn.disabled = false;
            btn.classList.remove('is-loading');
        }
    });
})();
