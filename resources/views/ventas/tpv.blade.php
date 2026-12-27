@extends('layouts.app')
@section('titulo', 'Punto de Venta')

@push('styles')
<style>
    .tpv-grid {
        display: grid;
        grid-template-columns: 1fr 390px;
        gap: 1rem;
        height: calc(100vh - var(--spa-topbar-h) - 34px);
        min-height: 460px;
    }
    .tpv-catalog {
        height: 100%;
        min-height: 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        padding: .9rem 1rem;
        margin-bottom: 0;
    }
    .tpv-catalog .spa-card-header {
        flex-shrink: 0;
        margin-bottom: .65rem;
        padding-bottom: .5rem;
    }
    .tpv-catalog .spa-card-header h3 { font-size: 1.05rem; margin: 0; }
    .tpv-tab-panel {
        flex: 1 1 auto;
        min-height: 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .tpv-tabs { display: flex; gap: .25rem; margin-bottom: .55rem; flex-wrap: wrap; flex-shrink: 0; }
    .tpv-tabs .tpv-tab {
        padding: .42rem .85rem;
        border: 1px solid var(--spa-border);
        background: var(--spa-surface);
        border-radius: var(--spa-radius-sm);
        cursor: pointer;
        color: var(--spa-muted);
        font-weight: 500;
        font-size: .85rem;
    }
    .tpv-tabs .tpv-tab.active {
        background: var(--spa-secondary);
        color: #fff;
        border-color: var(--spa-secondary);
    }

    .tpv-search { margin-bottom: .6rem; flex-shrink: 0; }

    .tpv-products {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(148px, 1fr));
        align-content: start;
        gap: .55rem;
        padding: .2rem;
    }
    .tpv-prod {
        background: var(--spa-surface);
        border: 1px solid var(--spa-border);
        border-radius: var(--spa-radius-sm);
        padding: .65rem .6rem;
        text-align: center;
        cursor: pointer;
        transition: all .15s ease;
        font-size: .82rem;
    }
    .tpv-prod:hover {
        border-color: var(--spa-primary);
        transform: translateY(-2px);
        box-shadow: var(--spa-shadow-soft);
    }
    .tpv-prod .nombre { font-weight: 600; color: var(--spa-secondary); margin-bottom: .2rem; min-height: 2.3em; line-height: 1.18; }
    .tpv-prod .precio { color: var(--spa-primary-dark); font-weight: 700; }
    .tpv-prod .meta { font-size: .71rem; color: var(--spa-muted); }
    .tpv-prod .stock-bajo { color: var(--spa-danger); }

    .tpv-cart-col {
        min-height: 0;
        height: 100%;
    }
    #formVenta {
        position: sticky;
        top: calc(var(--spa-topbar-h) + 6px);
        height: 100%;
        min-height: 0;
        display: flex;
        flex-direction: column;
        scroll-margin-top: calc(var(--spa-topbar-h) + 6px);
    }
    .cart {
        background: var(--spa-surface);
        border: 1px solid var(--spa-border);
        border-radius: var(--spa-radius);
        padding: .85rem .95rem;
        flex: 1 1 auto;
        min-height: 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: var(--spa-shadow);
    }
    .cart-header-fixed { flex-shrink: 0; }
    .cart-items {
        flex: 1 1 auto;
        min-height: 64px;
        overflow-y: auto;
        margin-bottom: .45rem;
    }
    .cart-footer {
        flex-shrink: 0;
        border-top: 1px solid var(--spa-border-soft);
        padding-top: .45rem;
    }
    .cart-pay-row {
        display: grid;
        grid-template-columns: 105px 1fr;
        gap: .45rem;
        margin-bottom: .4rem;
    }
    @media (max-width: 1200px) {
        .tpv-grid { grid-template-columns: 1fr 340px; }
    }
    @media (max-width: 992px) {
        .tpv-grid {
            grid-template-columns: 1fr;
            height: auto;
            min-height: 0;
            padding-bottom: 74px;
        }
        .tpv-catalog {
            height: auto;
            overflow: visible;
            padding: .85rem;
        }
        .tpv-tab-panel {
            overflow: visible;
        }
        .tpv-products {
            max-height: 250px;
            flex: none;
        }
        .tpv-cart-col { height: auto; }
        #formVenta {
            position: static;
            height: auto;
        }
        .cart {
            overflow: visible;
        }
        .cart-items {
            max-height: 220px;
            flex: none;
        }
    }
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

    .totales { background: var(--spa-bg-light); border-radius: var(--spa-radius-sm); padding: .55rem .75rem; }
    .totales .line { display: flex; justify-content: space-between; font-size: .82rem; color: var(--spa-muted); padding: .08rem 0; }
    .totales .line.grand { border-top: 2px solid var(--spa-border); margin-top: .35rem; padding-top: .35rem; font-size: 1.2rem; font-weight: 800; color: var(--spa-secondary); }

    .tpv-mobile-bar {
        display: none;
    }
    @media (max-width: 992px) {
        .tpv-mobile-bar {
            position: fixed;
            left: 0; right: 0; bottom: 0;
            z-index: 1030;
            background: var(--spa-surface);
            border-top: 2px solid var(--spa-border);
            box-shadow: 0 -4px 16px rgba(46, 28, 51, 0.14);
            padding: .55rem .85rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .6rem;
        }
    }
</style>
@endpush

@section('contenido')
@php $sim = $configImpuesto['simbolo']; @endphp
<div class="tpv-grid">
    {{-- Catálogo --}}
    <div class="spa-card tpv-catalog">
        <div class="spa-card-header">
            <h3><i class="bi bi-cash-stack text-spa-primary"></i> Punto de Venta</h3>
            <a href="{{ route('ventas.index') }}" class="btn btn-sm btn-spa-secondary"><i class="bi bi-list"></i> Historial</a>
        </div>

        <div class="tpv-tabs">
            <button type="button" class="tpv-tab active" onclick="cambiarTab('servicios', this)"><i class="bi bi-flower2"></i> Servicios</button>
            <button type="button" class="tpv-tab" onclick="cambiarTab('productos', this)"><i class="bi bi-box-seam"></i> Productos</button>
            <button type="button" class="tpv-tab" onclick="cambiarTab('bonos', this)"><i class="bi bi-gift"></i> Bonos</button>
        </div>

        <div class="tpv-search">
            <input type="text" id="busqueda" class="form-control form-control-sm" placeholder="Buscar servicio, producto o bono...">
        </div>

        <div id="tab-servicios" class="tpv-tab-panel">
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

        <div id="tab-productos" class="tpv-tab-panel" style="display:none">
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

        <div id="tab-bonos" class="tpv-tab-panel" style="display:none">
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
    <div class="tpv-cart-col">
        <form method="POST" action="{{ route('ventas.store') }}" id="formVenta">
            @csrf
            @if(!empty($citaCobro))
                <input type="hidden" name="cita_id" value="{{ $citaCobro->id }}">
            @endif
            <div class="cart">
                <div class="cart-header-fixed">
                    <h4 style="color:var(--spa-secondary);margin:0 0 .45rem;font-size:1rem"><i class="bi bi-cart3"></i> Carrito <span id="contador" class="spa-badge">0</span></h4>

                    @if(!empty($citaCobro))
                        <div class="alert {{ !empty($bonoCita) ? 'alert-warning' : 'alert-info' }} py-1 px-2 mb-2" style="font-size:.75rem">
                            <i class="bi {{ !empty($bonoCita) ? 'bi-gift-fill' : 'bi-calendar-check' }}"></i>
                            <div>
                                <strong>Cobrando cita #{{ $citaCobro->id }}</strong> · {{ $citaCobro->fecha->format('d/m/Y') }} {{ substr((string) $citaCobro->hora_inicio, 0, 5) }}
                                @if(!empty($bonoCita))
                                    <div class="mt-1">
                                        Cubierta por bono <code>{{ $bonoCita->codigo }}</code> ({{ $bonoCita->sesiones_restantes }}/{{ $bonoCita->sesiones_total }} disp.).
                                        Servicio en <strong>{{ $sim }} 0.00</strong>.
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
                        <small id="aviso-bono-cliente" class="text-danger d-none" style="font-size:.73rem">
                            <i class="bi bi-exclamation-circle"></i> Debes seleccionar un cliente para emitir el bono.
                        </small>
                    </div>
                </div>

                <div class="cart-items" id="cart-items">
                    <div id="vacio" style="text-align:center;color:var(--spa-muted);padding:1.5rem 1rem;font-size:.88rem">
                        <i class="bi bi-cart-x" style="font-size:1.75rem;opacity:.4"></i>
                        <p style="margin:.4rem 0 0">Selecciona servicios, productos o bonos</p>
                    </div>
                </div>

                <div class="cart-footer">
                    <div class="cart-pay-row">
                        <div>
                            <label class="form-label" style="font-size:.74rem;margin-bottom:.15rem">Descuento</label>
                            <input type="number" name="descuento" id="descuento" class="form-control form-control-sm" step="0.01" min="0" value="{{ old('descuento', 0) }}" oninput="calcular()">
                        </div>
                        <div>
                            <label class="form-label" style="font-size:.74rem;margin-bottom:.15rem">Método de pago</label>
                            <select name="metodo_pago" id="metodo_pago" class="form-select form-select-sm" required onchange="togglePagoMixto()">
                                <option value="efectivo">Efectivo</option>
                                <option value="tarjeta">Tarjeta</option>
                                <option value="transferencia">Transferencia</option>
                                <option value="mixto">Mixto</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                    </div>

                    <div id="pagos-mixtos-panel" class="mixto-panel" style="display:none;max-height:115px;overflow-y:auto">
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
                            <div style="font-size:.7rem;color:var(--spa-muted);text-align:right;margin-top:.15rem">
                                Incluye {{ $configImpuesto['nombre'] }} ({{ rtrim(rtrim(number_format($configImpuesto['porcentaje'], 2, '.', ''), '0'), '.') }}%)
                            </div>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-spa-primary btn-block mt-2" id="btnCobrar" disabled>
                        <i class="bi bi-check-circle"></i> <span id="btnCobrarTexto">Cobrar</span>
                    </button>
                </div>
            </div>

            <div id="items-container"></div>
        </form>
    </div>
</div>

{{-- Barra fija inferior en móvil/tablet para cobrar sin scroll --}}
<div class="tpv-mobile-bar">
    <div style="min-width:0">
        <div style="font-size:.72rem;color:var(--spa-muted);line-height:1.1">
            <span id="mobile-contador">0</span> ítem(s)
        </div>
        <div class="tabular-nums" style="font-weight:800;font-size:1.05rem;color:var(--spa-secondary);line-height:1.2" id="mobile-total">
            {{ $sim }} 0.00
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-spa-secondary" onclick="document.getElementById('formVenta').scrollIntoView({behavior:'smooth',block:'start'})">
            <i class="bi bi-cart3"></i> Ver carrito
        </button>
        <button type="button" class="btn btn-sm btn-spa-primary" id="btnCobrarMobile" disabled onclick="document.getElementById('formVenta').requestSubmit()">
            <i class="bi bi-check-circle"></i> Cobrar
        </button>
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
        const mobCont = document.getElementById('mobile-contador');
        const mobBtn = document.getElementById('btnCobrarMobile');
        if (mobCont) mobCont.textContent = carrito.length;
        if (mobBtn) mobBtn.disabled = carrito.length === 0;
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
        const mobTotal = document.getElementById('mobile-total');
        if (mobTotal) mobTotal.textContent = SIM + ' ' + total.toFixed(2);
        const btnTxt = document.getElementById('btnCobrarTexto');
        if (btnTxt) btnTxt.textContent = carrito.length > 0 ? ('Cobrar · ' + SIM + ' ' + total.toFixed(2)) : 'Cobrar';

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
            const cliEl = document.getElementById('cliente_id');
            cliEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            cliEl.focus();
            alert('Debes seleccionar un cliente para vender un bono.');
            return;
        }

        if (document.getElementById('metodo_pago').value === 'mixto') {
            const asignado = Math.round(pagosMixtos.reduce((s, p) => s + (parseFloat(p.monto) || 0), 0) * 100) / 100;
            const diff = Math.abs(totalActual - asignado);
            if (diff >= 0.01) {
                e.preventDefault();
                document.getElementById('pagos-mixtos-panel').scrollIntoView({ behavior: 'smooth', block: 'center' });
                alert('La suma de los pagos mixtos (' + SIM + ' ' + asignado.toFixed(2) + ') debe coincidir con el total (' + SIM + ' ' + totalActual.toFixed(2) + ').');
            }
        }
    });

    if (carrito.length > 0) {
        render();
    }
</script>
@endpush
