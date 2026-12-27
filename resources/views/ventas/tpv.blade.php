@extends('layouts.app')
@section('titulo', 'Punto de Venta')

@push('styles')
<style>
    .tpv-grid { display: grid; grid-template-columns: 1fr 400px; gap: 1rem; }
    @media (max-width: 1200px) { .tpv-grid { grid-template-columns: 1fr; } }

    .tpv-tabs { display: flex; gap: .25rem; margin-bottom: 1rem; flex-wrap: wrap; }
    .tpv-tabs .tpv-tab {
        padding: .55rem 1rem;
        border: 1px solid var(--spa-border);
        background: var(--spa-surface);
        border-radius: var(--spa-radius-sm);
        cursor: pointer;
        color: var(--spa-muted);
        font-weight: 500;
        font-size: .9rem;
    }
    .tpv-tabs .tpv-tab.active {
        background: var(--spa-secondary);
        color: #fff;
        border-color: var(--spa-secondary);
    }

    .tpv-search { margin-bottom: .85rem; }

    .tpv-products { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: .65rem; max-height: 520px; overflow-y: auto; padding: .25rem; }
    .tpv-prod {
        background: var(--spa-surface);
        border: 1px solid var(--spa-border);
        border-radius: var(--spa-radius-sm);
        padding: .85rem .7rem;
        text-align: center;
        cursor: pointer;
        transition: all .15s ease;
        font-size: .85rem;
    }
    .tpv-prod:hover {
        border-color: var(--spa-primary);
        transform: translateY(-2px);
        box-shadow: var(--spa-shadow-soft);
    }
    .tpv-prod .nombre { font-weight: 600; color: var(--spa-secondary); margin-bottom: .25rem; min-height: 2.4em; line-height: 1.2; }
    .tpv-prod .precio { color: var(--spa-primary-dark); font-weight: 700; }
    .tpv-prod .meta { font-size: .72rem; color: var(--spa-muted); }
    .tpv-prod .stock-bajo { color: var(--spa-danger); }

    .cart {
        background: var(--spa-surface);
        border: 1px solid var(--spa-border);
        border-radius: var(--spa-radius);
        padding: 1.25rem;
        position: sticky;
        top: 90px;
        box-shadow: var(--spa-shadow);
    }
    .cart-items { max-height: 260px; overflow-y: auto; margin-bottom: .85rem; }
    .cart-item {
        display: flex; align-items: center; gap: .5rem;
        padding: .55rem;
        border-bottom: 1px solid var(--spa-border-soft);
        font-size: .85rem;
    }
    .cart-item .info { flex: 1; min-width: 0; }
    .cart-item .info strong { color: var(--spa-secondary); display: block; line-height: 1.2; }
    .cart-item .info small { color: var(--spa-muted); }
    .cart-item .controls { display: flex; align-items: center; gap: .25rem; flex-shrink: 0; }
    .cart-item input[type=number] { width: 56px; text-align: center; padding: 2px 4px; font-size: .85rem; border: 1px solid var(--spa-border); border-radius: 4px; }
    .cart-item .btn-x { background: var(--spa-danger); color: #fff; border: none; width: 24px; height: 24px; border-radius: 6px; font-size: .75rem; }

    .mixto-panel {
        background: var(--spa-bg-light);
        border: 1px solid var(--spa-border);
        border-radius: var(--spa-radius-sm);
        padding: .65rem;
        margin-bottom: .65rem;
    }
    .mixto-row {
        display: grid;
        grid-template-columns: 1fr 90px 26px;
        gap: .35rem;
        margin-bottom: .35rem;
        align-items: center;
    }
    .mixto-row-ref {
        grid-column: 1 / -1;
        margin-top: -2px;
        margin-bottom: .25rem;
    }
    .mixto-resumen {
        display: flex;
        justify-content: space-between;
        font-size: .76rem;
        padding-top: .35rem;
        border-top: 1px dashed var(--spa-border);
    }
    .mixto-ok { color: #198754; font-weight: 600; }
    .mixto-err { color: var(--spa-danger); font-weight: 600; }

    .totales { background: var(--spa-bg-light); border-radius: var(--spa-radius-sm); padding: .9rem 1rem; }
    .totales .line { display: flex; justify-content: space-between; font-size: .9rem; color: var(--spa-muted); padding: .15rem 0; }
    .totales .line.grand { border-top: 2px solid var(--spa-border); margin-top: .5rem; padding-top: .55rem; font-size: 1.4rem; font-weight: 800; color: var(--spa-secondary); }
</style>
@endpush

@section('contenido')
@php $sim = $configImpuesto['simbolo']; @endphp
<div class="tpv-grid">
    {{-- Catálogo --}}
    <div class="spa-card" style="margin-bottom:0">
        <div class="spa-card-header">
            <h3><i class="bi bi-cash-stack text-spa-primary"></i> Punto de Venta</h3>
            <a href="{{ route('ventas.index') }}" class="btn btn-spa-secondary"><i class="bi bi-list"></i> Historial</a>
        </div>

        <div class="tpv-tabs">
            <button type="button" class="tpv-tab active" onclick="cambiarTab('servicios', this)"><i class="bi bi-flower2"></i> Servicios</button>
            <button type="button" class="tpv-tab" onclick="cambiarTab('productos', this)"><i class="bi bi-box-seam"></i> Productos</button>
            <button type="button" class="tpv-tab" onclick="cambiarTab('bonos', this)"><i class="bi bi-gift"></i> Bonos</button>
        </div>

        <div class="tpv-search">
            <input type="text" id="busqueda" class="form-control" placeholder="Buscar...">
        </div>

        <div id="tab-servicios">
            <div class="tpv-products" id="grid-servicios">
                @foreach($tratamientos as $t)
                    @php
                        $itemServ = ['tipo' => 'servicio', 'id' => $t->id, 'descripcion' => $t->nombre, 'precio' => (float) $t->precio];
                    @endphp
                    <div class="tpv-prod" data-nombre="{{ strtolower($t->nombre) }}"
                         onclick='agregarItem(@json($itemServ))'>
                        <div class="nombre">{{ $t->nombre }}</div>
                        <div class="meta">{{ $t->duracion_min }} min</div>
                        <div class="precio">{{ $sim }} {{ number_format($t->precio, 2) }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div id="tab-productos" style="display:none">
            <div class="tpv-products" id="grid-productos">
                @foreach($productos as $p)
                    @php
                        $itemProd = ['tipo' => 'producto', 'id' => $p->id, 'descripcion' => $p->nombre, 'precio' => (float) $p->precio_venta, 'stock' => (int) $p->stock_actual];
                    @endphp
                    <div class="tpv-prod" data-nombre="{{ strtolower($p->nombre) }}"
                         onclick='agregarItem(@json($itemProd))'>
                        <div class="nombre">{{ $p->nombre }}</div>
                        <div class="meta {{ $p->stock_actual <= 0 ? 'stock-bajo' : '' }}">
                            {{ $p->stock_actual }} {{ $p->unidad }} disp.
                        </div>
                        <div class="precio">{{ $sim }} {{ number_format($p->precio_venta, 2) }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div id="tab-bonos" style="display:none">
            @if($bonosPlantillas->isEmpty())
                <div class="text-center py-4 text-spa-muted">
                    <i class="bi bi-gift" style="font-size:2rem;opacity:.4"></i>
                    <p class="mt-2 mb-0">No hay plantillas de bonos activas.</p>
                </div>
            @else
                <div class="tpv-products" id="grid-bonos">
                    @foreach($bonosPlantillas as $bp)
                        @php
                            $itemBono = ['tipo' => 'bono', 'id' => $bp->id, 'descripcion' => $bp->nombre, 'precio' => (float) $bp->precio, 'sesiones' => (int) $bp->sesiones_total];
                        @endphp
                        <div class="tpv-prod" data-nombre="{{ strtolower($bp->nombre) }}"
                             onclick='agregarItem(@json($itemBono))'>
                            <div class="nombre">{{ $bp->nombre }}</div>
                            <div class="meta">{{ $bp->sesiones_total }} sesiones · {{ $bp->validez_dias }} días</div>
                            <div class="precio">{{ $sim }} {{ number_format($bp->precio, 2) }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Carrito --}}
    <div>
        <form method="POST" action="{{ route('ventas.store') }}" id="formVenta">
            @csrf
            @if(!empty($citaCobro))
                <input type="hidden" name="cita_id" value="{{ $citaCobro->id }}">
            @endif
            <div class="cart">
                <h4 style="color:var(--spa-secondary);margin:0 0 .85rem"><i class="bi bi-cart3"></i> Carrito <span id="contador" class="spa-badge">0</span></h4>

                @if(!empty($citaCobro))
                    <div class="alert {{ !empty($bonoCita) ? 'alert-warning' : 'alert-info' }} py-2 px-3 mb-2" style="font-size:.82rem">
                        <i class="bi {{ !empty($bonoCita) ? 'bi-gift-fill' : 'bi-calendar-check' }}"></i>
                        <div>
                            <strong>Cobrando cita #{{ $citaCobro->id }}</strong> · {{ $citaCobro->fecha->format('d/m/Y') }} {{ substr((string) $citaCobro->hora_inicio, 0, 5) }}
                            @if(!empty($bonoCita))
                                <div class="mt-1">
                                    Cubierta por bono <code>{{ $bonoCita->codigo }}</code> ({{ $bonoCita->sesiones_restantes }}/{{ $bonoCita->sesiones_total }} disp.).
                                    Servicio cargado en <strong>{{ $sim }} 0.00</strong>; puedes agregar productos o extras.
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="mb-2">
                    @php $clientePreseleccionado = old('cliente_id', $citaCobro?->cliente_id); @endphp
                    <select name="cliente_id" id="cliente_id" class="form-select form-select-sm" onchange="actualizarAvisoBono()">
                        <option value="">— Cliente eventual —</option>
                        @foreach($clientes as $cl)
                            <option value="{{ $cl->id }}" {{ (string) $clientePreseleccionado === (string) $cl->id ? 'selected' : '' }}>
                                {{ $cl->nombre }} {{ $cl->apellido }}
                            </option>
                        @endforeach
                    </select>
                    <small id="aviso-bono-cliente" class="text-danger d-none" style="font-size:.75rem">
                        <i class="bi bi-exclamation-circle"></i> Debes seleccionar un cliente para emitir el bono.
                    </small>
                </div>

                <div class="cart-items" id="cart-items">
                    <div id="vacio" style="text-align:center;color:var(--spa-muted);padding:2rem 1rem;font-size:.9rem">
                        <i class="bi bi-cart-x" style="font-size:2rem;opacity:.4"></i>
                        <p style="margin-top:.5rem">Selecciona servicios, productos o bonos</p>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label" style="font-size:.78rem;margin-bottom:.2rem">Descuento</label>
                    <input type="number" name="descuento" id="descuento" class="form-control form-control-sm" step="0.01" min="0" value="{{ old('descuento', 0) }}" oninput="calcular()">
                </div>

                <div class="mb-2">
                    <label class="form-label" style="font-size:.78rem;margin-bottom:.2rem">Método de pago</label>
                    <select name="metodo_pago" id="metodo_pago" class="form-select form-select-sm" required onchange="togglePagoMixto()">
                        <option value="efectivo">Efectivo</option>
                        <option value="tarjeta">Tarjeta</option>
                        <option value="transferencia">Transferencia</option>
                        <option value="mixto">Mixto</option>
                        <option value="otro">Otro</option>
                    </select>
                </div>

                <div id="pagos-mixtos-panel" class="mixto-panel" style="display:none">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small style="font-weight:600;color:var(--spa-secondary)">Desglose pago mixto</small>
                        <button type="button" class="btn btn-sm btn-spa-secondary py-0 px-2" style="font-size:.75rem" onclick="agregarFilaPago()">
                            <i class="bi bi-plus"></i> Agregar
                        </button>
                    </div>
                    <div id="mixto-rows"></div>
                    <div class="mixto-resumen">
                        <span>Asignado: <strong id="mixto-asignado">{{ $sim }} 0.00</strong></span>
                        <span id="mixto-restante" class="mixto-err">Falta: {{ $sim }} 0.00</span>
                    </div>
                </div>

                <div class="totales">
                    <div class="line"><span>Subtotal</span><strong id="t-sub">{{ $sim }} 0.00</strong></div>
                    <div class="line"><span>Descuento</span><strong id="t-desc">{{ $sim }} 0.00</strong></div>
                    @if(!$configImpuesto['incluido'] && $configImpuesto['porcentaje'] > 0)
                        <div class="line">
                            <span>{{ $configImpuesto['nombre'] }} ({{ rtrim(rtrim(number_format($configImpuesto['porcentaje'], 2, '.', ''), '0'), '.') }}%)</span>
                            <strong id="t-imp">{{ $sim }} 0.00</strong>
                        </div>
                    @endif
                    <div class="line grand"><span>Total</span><strong id="t-total">{{ $sim }} 0.00</strong></div>
                    @if($configImpuesto['incluido'] && $configImpuesto['porcentaje'] > 0)
                        <div style="font-size:.72rem;color:var(--spa-muted);text-align:right;margin-top:.2rem">
                            Incluye {{ $configImpuesto['nombre'] }} ({{ rtrim(rtrim(number_format($configImpuesto['porcentaje'], 2, '.', ''), '0'), '.') }}%)
                        </div>
                    @endif
                </div>

                <button type="submit" class="btn btn-spa-primary btn-block mt-3" id="btnCobrar" disabled>
                    <i class="bi bi-check-circle"></i> Cobrar
                </button>
            </div>

            <div id="items-container"></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const CONFIG_IMP = @json($configImpuesto);
    const ITEMS_INICIALES = @json($itemsIniciales ?? []);
    const SIM = CONFIG_IMP.simbolo;
    let carrito = Array.isArray(ITEMS_INICIALES) ? [...ITEMS_INICIALES] : [];
    let pagosMixtos = [
        { metodo: 'efectivo', monto: '', referencia: '' },
        { metodo: 'tarjeta', monto: '', referencia: '' },
    ];
    let totalActual = 0;

    function cambiarTab(tab, btn) {
        document.querySelectorAll('.tpv-tab').forEach(t => t.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('tab-servicios').style.display  = tab === 'servicios' ? '' : 'none';
        document.getElementById('tab-productos').style.display  = tab === 'productos' ? '' : 'none';
        document.getElementById('tab-bonos').style.display      = tab === 'bonos' ? '' : 'none';
        document.getElementById('busqueda').value = '';
        filtrarProductos();
    }

    document.getElementById('busqueda').addEventListener('input', filtrarProductos);
    function filtrarProductos() {
        const q = document.getElementById('busqueda').value.toLowerCase();
        document.querySelectorAll('.tpv-prod').forEach(el => {
            el.style.display = el.dataset.nombre.includes(q) ? '' : 'none';
        });
    }

    function iconoTipo(tipo) {
        if (tipo === 'servicio') return '🌸';
        if (tipo === 'producto') return '📦';
        if (tipo === 'bono') return '🎁';
        return '•';
    }

    function agregarItem(it) {
        const existente = carrito.find(c => c.tipo === it.tipo && c.id === it.id);
        if (existente) existente.cantidad++;
        else carrito.push({ ...it, cantidad: 1 });
        render();
    }

    function quitarItem(idx) {
        carrito.splice(idx, 1);
        render();
    }

    function cambiarCantidad(idx, val) {
        let v = parseFloat(val) || 0;
        if (carrito[idx].tipo === 'bono' || carrito[idx].tipo === 'producto') {
            v = Math.round(v);
        }
        if (v <= 0) quitarItem(idx);
        else { carrito[idx].cantidad = v; render(); }
    }

    function hayBonoEnCarrito() {
        return carrito.some(c => c.tipo === 'bono');
    }

    function actualizarAvisoBono() {
        const aviso = document.getElementById('aviso-bono-cliente');
        const clienteId = document.getElementById('cliente_id').value;
        const mostrar = hayBonoEnCarrito() && !clienteId;
        aviso.classList.toggle('d-none', !mostrar);
    }

    function render() {
        const cont = document.getElementById('cart-items');
        cont.innerHTML = '';

        if (carrito.length === 0) {
            cont.innerHTML = `
                <div id="vacio" style="text-align:center;color:var(--spa-muted);padding:2rem 1rem;font-size:.9rem">
                    <i class="bi bi-cart-x" style="font-size:2rem;opacity:.4"></i>
                    <p style="margin-top:.5rem">Selecciona servicios, productos o bonos</p>
                </div>
            `;
        } else {
            carrito.forEach((it, idx) => {
                const esEntero = it.tipo === 'producto' || it.tipo === 'bono';
                const el = document.createElement('div');
                el.className = 'cart-item';
                const extra = it.tipo === 'bono' && it.sesiones ? ` · ${it.sesiones} ses.` : '';
                el.innerHTML = `
                    <div class="info">
                        <strong>${it.descripcion}</strong>
                        <small>${iconoTipo(it.tipo)} ${SIM} ${it.precio.toFixed(2)} c/u${extra}</small>
                    </div>
                    <div class="controls">
                        <input type="number" min="${esEntero ? '1' : '0.01'}" step="${esEntero ? '1' : '0.01'}" value="${it.cantidad}"
                               onchange="cambiarCantidad(${idx}, this.value)">
                        <button type="button" class="btn-x" onclick="quitarItem(${idx})">×</button>
                    </div>
                `;
                cont.appendChild(el);
            });
        }
        document.getElementById('contador').textContent = carrito.length;
        document.getElementById('btnCobrar').disabled = carrito.length === 0;
        actualizarAvisoBono();
        calcular();
        sincronizarItems();
    }

    function calcular() {
        const sub = carrito.reduce((s, it) => s + (it.precio * it.cantidad), 0);
        const desc = Math.max(0, parseFloat(document.getElementById('descuento').value) || 0);
        const base = Math.max(0, sub - desc);
        const imp = CONFIG_IMP.incluido ? 0 : Math.round((base * (CONFIG_IMP.porcentaje / 100)) * 100) / 100;
        const total = Math.round((base + imp) * 100) / 100;
        totalActual = total;

        document.getElementById('t-sub').textContent = SIM + ' ' + sub.toFixed(2);
        document.getElementById('t-desc').textContent = SIM + ' ' + desc.toFixed(2);
        const elImp = document.getElementById('t-imp');
        if (elImp) elImp.textContent = SIM + ' ' + imp.toFixed(2);
        document.getElementById('t-total').textContent = SIM + ' ' + total.toFixed(2);

        actualizarResumenMixto();
    }

    function sincronizarItems() {
        const cont = document.getElementById('items-container');
        cont.innerHTML = '';
        carrito.forEach((it, idx) => {
            cont.innerHTML += `
                <input type="hidden" name="items[${idx}][tipo]" value="${it.tipo}">
                <input type="hidden" name="items[${idx}][referencia_id]" value="${it.id}">
                <input type="hidden" name="items[${idx}][profesional_id]" value="${it.profesional_id || ''}">
                <input type="hidden" name="items[${idx}][descripcion]" value="${it.descripcion.replace(/"/g, '&quot;')}">
                <input type="hidden" name="items[${idx}][cantidad]" value="${it.cantidad}">
                <input type="hidden" name="items[${idx}][precio_unitario]" value="${it.precio}">
            `;
        });
    }

    function togglePagoMixto() {
        const esMixto = document.getElementById('metodo_pago').value === 'mixto';
        const panel = document.getElementById('pagos-mixtos-panel');
        panel.style.display = esMixto ? '' : 'none';
        if (esMixto) {
            renderFilasPago();
        } else {
            document.getElementById('mixto-rows').innerHTML = '';
        }
    }

    function agregarFilaPago() {
        pagosMixtos.push({ metodo: 'transferencia', monto: '', referencia: '' });
        renderFilasPago();
    }

    function quitarFilaPago(idx) {
        if (pagosMixtos.length <= 2) return;
        pagosMixtos.splice(idx, 1);
        renderFilasPago();
    }

    function actualizarPago(idx, campo, valor) {
        pagosMixtos[idx][campo] = valor;
        actualizarResumenMixto();
    }

    function renderFilasPago() {
        const esMixto = document.getElementById('metodo_pago').value === 'mixto';
        if (!esMixto) return;

        const cont = document.getElementById('mixto-rows');
        cont.innerHTML = '';
        pagosMixtos.forEach((p, idx) => {
            const row = document.createElement('div');
            row.className = 'mixto-row';
            const disabledDel = pagosMixtos.length <= 2 ? 'disabled style="opacity:.4"' : '';
            row.innerHTML = `
                <select name="pagos[${idx}][metodo]" class="form-select form-select-sm" onchange="actualizarPago(${idx}, 'metodo', this.value)" required>
                    <option value="efectivo" ${p.metodo === 'efectivo' ? 'selected' : ''}>Efectivo</option>
                    <option value="tarjeta" ${p.metodo === 'tarjeta' ? 'selected' : ''}>Tarjeta</option>
                    <option value="transferencia" ${p.metodo === 'transferencia' ? 'selected' : ''}>Transferencia</option>
                    <option value="otro" ${p.metodo === 'otro' ? 'selected' : ''}>Otro</option>
                </select>
                <input type="number" name="pagos[${idx}][monto]" class="form-control form-control-sm" step="0.01" min="0.01"
                       placeholder="0.00" value="${p.monto}" oninput="actualizarPago(${idx}, 'monto', this.value)" required>
                <button type="button" class="btn-x" style="width:24px;height:24px;background:var(--spa-danger);color:#fff;border:none;border-radius:6px"
                        onclick="quitarFilaPago(${idx})" ${disabledDel}>×</button>
                <input type="text" name="pagos[${idx}][referencia]" class="form-control form-control-sm mixto-row-ref"
                       placeholder="Referencia (opcional, ej. nº voucher)" value="${(p.referencia || '').replace(/"/g, '&quot;')}"
                       oninput="actualizarPago(${idx}, 'referencia', this.value)">
            `;
            cont.appendChild(row);
        });
        actualizarResumenMixto();
    }

    function actualizarResumenMixto() {
        const esMixto = document.getElementById('metodo_pago').value === 'mixto';
        if (!esMixto) return;

        const asignado = Math.round(pagosMixtos.reduce((s, p) => s + (parseFloat(p.monto) || 0), 0) * 100) / 100;
        const diff = Math.round((totalActual - asignado) * 100) / 100;

        document.getElementById('mixto-asignado').textContent = SIM + ' ' + asignado.toFixed(2);
        const elRest = document.getElementById('mixto-restante');
        if (Math.abs(diff) < 0.01 && totalActual > 0) {
            elRest.className = 'mixto-ok';
            elRest.textContent = '✓ Completo';
        } else if (diff > 0) {
            elRest.className = 'mixto-err';
            elRest.textContent = 'Falta: ' + SIM + ' ' + diff.toFixed(2);
        } else {
            elRest.className = 'mixto-err';
            elRest.textContent = 'Excede: ' + SIM + ' ' + Math.abs(diff).toFixed(2);
        }
    }

    document.getElementById('formVenta').addEventListener('submit', function (e) {
        if (hayBonoEnCarrito() && !document.getElementById('cliente_id').value) {
            e.preventDefault();
            actualizarAvisoBono();
            document.getElementById('cliente_id').focus();
            alert('Debes seleccionar un cliente para vender un bono.');
            return;
        }

        if (document.getElementById('metodo_pago').value === 'mixto') {
            const asignado = Math.round(pagosMixtos.reduce((s, p) => s + (parseFloat(p.monto) || 0), 0) * 100) / 100;
            const diff = Math.abs(totalActual - asignado);
            if (diff >= 0.01) {
                e.preventDefault();
                alert('La suma de los pagos mixtos (' + SIM + ' ' + asignado.toFixed(2) + ') debe coincidir con el total (' + SIM + ' ' + totalActual.toFixed(2) + ').');
            }
        }
    });

    if (carrito.length > 0) {
        render();
    }
</script>
@endpush
