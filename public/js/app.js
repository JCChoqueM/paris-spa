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
            document.documentElement.style.setProperty('--spa-vvh', `${Math.round(vv.height)}px`);
            if (topbarEl) {
                const offsetTop = Math.max(0, vv.offsetTop);
                topbarEl.style.transform = offsetTop > 0.5 ? `translate3d(0, ${offsetTop}px, 0)` : '';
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
})();
