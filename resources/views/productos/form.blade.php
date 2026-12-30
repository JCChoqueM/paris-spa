@extends('layouts.app')
@section('titulo', $producto->exists ? 'Editar producto' : 'Nuevo producto')

@push('styles')
<style>
    .pf-section {
        border: 1px solid var(--spa-border-soft);
        border-radius: 12px;
        padding: .95rem 1.05rem;
        background: #fff;
        margin-bottom: .9rem;
    }
    .pf-section-title {
        font-size: .88rem;
        font-weight: 700;
        color: var(--spa-secondary);
        display: flex;
        align-items: center;
        gap: .45rem;
        margin: 0 0 .8rem;
        padding-bottom: .45rem;
        border-bottom: 1px solid var(--spa-border-soft);
    }
    .pf-section-title i { color: var(--spa-primary); }
    .pf-margin-box {
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: .55rem .85rem;
        border-radius: 10px;
        background: var(--spa-surface-tint);
        border: 1px dashed var(--spa-border);
        font-variant-numeric: tabular-nums;
    }
    .pf-margin-box .lbl { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: var(--spa-muted); }
    .pf-margin-box .val { font-size: 1.05rem; font-weight: 800; color: var(--spa-secondary-dark); line-height: 1.2; }
    .pf-toggle-card {
        display: flex;
        align-items: flex-start;
        gap: .65rem;
        padding: .75rem .85rem;
        border-radius: 11px;
        border: 1.5px solid var(--spa-border-soft);
        background: #faf7f9;
        cursor: pointer;
        height: 100%;
        transition: all .14s ease;
    }
    .pf-toggle-card:hover { border-color: var(--spa-primary); background: #fff; }
    .pf-toggle-card .form-check-input { margin-top: .22rem; cursor: pointer; }
    .pf-toggle-card strong { display: block; font-size: .86rem; color: var(--spa-secondary-dark); }
    .pf-toggle-card small { display: block; font-size: .74rem; color: var(--spa-muted); line-height: 1.25; }
    .pf-toggle-card:has(input:checked) {
        border-color: var(--spa-primary-dark);
        background: linear-gradient(135deg, #fff 0%, #f8eef4 100%);
    }
</style>
@endpush

@section('contenido')
@php $sim = $configEmpresa?->simbolo_moneda ?? 'Bs'; @endphp

<form method="POST" action="{{ $producto->exists ? route('productos.update', $producto) : route('productos.store') }}">
    @csrf @if($producto->exists) @method('PUT') @endif

    <div class="spa-card">
        <div class="spa-card-header flex-wrap gap-2">
            <div>
                <h3><i class="bi bi-box-seam text-spa-primary"></i> {{ $producto->exists ? 'Editar producto' : 'Nuevo producto' }}</h3>
                <small class="text-spa-muted">{{ $producto->exists ? 'Actualiza los datos, precios y disponibilidad del producto.' : 'Registra un producto para venta en TPV y/o uso interno en citas.' }}</small>
            </div>
            <div class="d-flex gap-2">
                @if($producto->exists)
                    <a href="{{ route('productos.movimientos', $producto) }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-clock-history"></i> Movimientos</a>
                @endif
                <a href="{{ route('productos.index') }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-arrow-left"></i> Volver</a>
            </div>
        </div>

        {{-- Sección 1: Identificación --}}
        <div class="pf-section" id="pf-sec-id">
            <h5 class="pf-section-title"><i class="bi bi-info-circle"></i> Identificación</h5>
            <div class="row g-3">
                <div class="col-12 col-md-3">
                    <label class="form-label">Código</label>
                    <input type="text" name="codigo" class="form-control" value="{{ old('codigo', $producto->codigo) }}" placeholder="PRD-001">
                </div>
                <div class="col-12 col-md-9">
                    <label class="form-label">Nombre *</label>
                    <input type="text" name="nombre" class="form-control" required value="{{ old('nombre', $producto->nombre) }}" placeholder="Nombre comercial del producto">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label">Categoría</label>
                    <select name="categoria_id" class="form-select">
                        <option value="">— Sin categoría —</option>
                        @foreach($categorias as $c)
                            <option value="{{ $c->id }}" {{ (string) old('categoria_id', $producto->categoria_id) === (string) $c->id ? 'selected' : '' }}>{{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label">Proveedor</label>
                    <select name="proveedor_id" class="form-select">
                        <option value="">— Sin proveedor —</option>
                        @foreach($proveedores as $p)
                            <option value="{{ $p->id }}" {{ (string) old('proveedor_id', $producto->proveedor_id) === (string) $p->id ? 'selected' : '' }}>{{ $p->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Descripción</label>
                    <textarea name="descripcion" class="form-control" rows="2" placeholder="Detalles, presentación o indicaciones...">{{ old('descripcion', $producto->descripcion) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Sección 2: Precios y margen --}}
        <div class="pf-section" id="pf-sec-precios">
            <h5 class="pf-section-title"><i class="bi bi-cash-coin"></i> Precios y margen</h5>
            <div class="row g-3 align-items-stretch">
                <div class="col-6 col-md-4">
                    <label class="form-label">Precio compra ({{ $sim }}) *</label>
                    <input type="number" step="0.01" id="pfCompra" name="precio_compra" class="form-control" required min="0" value="{{ old('precio_compra', $producto->precio_compra) }}" oninput="calcularMargen()">
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label">Precio venta ({{ $sim }}) *</label>
                    <input type="number" step="0.01" id="pfVenta" name="precio_venta" class="form-control" required min="0" value="{{ old('precio_venta', $producto->precio_venta) }}" oninput="calcularMargen()">
                </div>
                <div class="col-12 col-md-4">
                    <div class="pf-margin-box">
                        <span class="lbl">Ganancia estimada</span>
                        <span class="val" id="pfMargenVal">—</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sección 3: Inventario y sucursales --}}
        <div class="pf-section" id="pf-sec-stock">
            <h5 class="pf-section-title"><i class="bi bi-building"></i> Inventario y sucursales</h5>
            <div class="row g-3">
                <div class="col-6 col-md-3">
                    <label class="form-label">{{ $producto->exists ? 'Stock total' : 'Stock inicial' }}</label>
                    <input type="number" name="stock_actual" class="form-control" min="0" value="{{ old('stock_actual', $producto->stock_actual) }}" {{ $producto->exists ? 'readonly' : '' }}>
                    @if($producto->exists)
                        <small class="form-text">Usa "Mover stock" o "Traspasar" en el listado.</small>
                    @endif
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Stock mínimo</label>
                    <input type="number" name="stock_minimo" class="form-control" min="0" value="{{ old('stock_minimo', $producto->stock_minimo) }}">
                    <small class="form-text">Alerta de reposición.</small>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">Unidad</label>
                    <input type="text" name="unidad" class="form-control" value="{{ old('unidad', $producto->unidad ?? 'unidad') }}" placeholder="unidad, ml, frasco...">
                </div>
                @if(!$producto->exists && $sucursales->isNotEmpty())
                    <div class="col-12 col-md-6">
                        <label class="form-label d-block">Sucursal inicial</label>
                        @if($sucursales->count() <= 6)
                            <div class="spa-pill-group">
                                @foreach($sucursales as $s)
                                    @php $sc = $s->color ?: '#7a3d5e'; @endphp
                                    <label class="spa-radio-pill" style="--pill-color: {{ $sc }}">
                                        <input type="radio" name="cabina_inicial_id" value="{{ $s->id }}" {{ (string) old('cabina_inicial_id', $sucursales->first()?->id) === (string) $s->id ? 'checked' : '' }}>
                                        <span><span class="spa-branch-dot" style="--branch-color: {{ $sc }}"></span>{{ $s->nombre }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <select name="cabina_inicial_id" class="form-select">
                                @foreach($sucursales as $s)
                                    <option value="{{ $s->id }}" {{ (string) old('cabina_inicial_id') === (string) $s->id ? 'selected' : '' }}>{{ $s->nombre }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                @elseif($producto->exists && $sucursales->isNotEmpty())
                    <div class="col-12">
                        <label class="form-label d-block mb-1" style="font-size:.82rem;color:var(--spa-muted)">Distribución actual por sucursal</label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($sucursales as $s)
                                @php $qty = (int) ($producto->stocks->firstWhere('cabina_id', $s->id)?->stock_actual ?? 0); $sc = $s->color ?: '#7a3d5e'; @endphp
                                <span class="spa-branch-pill" style="--branch-color: {{ $sc }}; font-size:.8rem">
                                    <span class="spa-branch-dot"></span>
                                    {{ $s->nombre }}: <strong class="{{ $qty <= 0 ? 'text-danger' : ($qty <= $producto->stock_minimo ? 'text-warning' : 'text-success') }} tabular-nums">{{ $qty }} {{ $producto->unidad }}</strong>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Sección 4: Disponibilidad y estado --}}
        <div class="pf-section mb-0" id="pf-sec-estado">
            <h5 class="pf-section-title"><i class="bi bi-toggles"></i> Disponibilidad y estado</h5>
            <div class="row g-2">
                <div class="col-12 col-md-4">
                    <label class="pf-toggle-card form-check-label" for="pv">
                        <input type="checkbox" name="para_venta" id="pv" class="form-check-input" value="1" {{ old('para_venta', $producto->para_venta ?? true) ? 'checked' : '' }}>
                        <span>
                            <strong><i class="bi bi-bag text-info"></i> Disponible para venta</strong>
                            <small>Aparece en el Punto de Venta (TPV) para cobrar a clientes.</small>
                        </span>
                    </label>
                </div>
                <div class="col-12 col-md-4">
                    <label class="pf-toggle-card form-check-label" for="pu">
                        <input type="checkbox" name="para_uso_interno" id="pu" class="form-check-input" value="1" {{ old('para_uso_interno', $producto->para_uso_interno) ? 'checked' : '' }}>
                        <span>
                            <strong><i class="bi bi-droplet-half text-spa-primary"></i> Uso interno</strong>
                            <small>Disponible para descontar en citas y tratamientos.</small>
                        </span>
                    </label>
                </div>
                <div class="col-12 col-md-4">
                    <label class="pf-toggle-card form-check-label" for="ac">
                        <input type="checkbox" name="activo" id="ac" class="form-check-input" value="1" {{ old('activo', $producto->activo ?? true) ? 'checked' : '' }}>
                        <span>
                            <strong><i class="bi bi-check-circle text-success"></i> Producto activo</strong>
                            <small>Visible en listados y operaciones del sistema.</small>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <hr style="border-color:var(--spa-border-soft)">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('productos.index') }}" class="btn btn-spa-secondary">Cancelar</a>
            <button type="submit" class="btn btn-spa-primary"><i class="bi bi-save"></i> {{ $producto->exists ? 'Guardar cambios' : 'Crear producto' }}</button>
        </div>
    </div>
</form>

<nav class="spa-float-nav" id="pf-float-nav" data-spa-float-nav>
    <button type="button" class="spa-float-step is-active" data-spa-jump="#pf-sec-id">
        <span class="num">1</span> Datos
    </button>
    <button type="button" class="spa-float-step" data-spa-jump="#pf-sec-precios">
        <span class="num">2</span> Precios
    </button>
    <button type="button" class="spa-float-step" data-spa-jump="#pf-sec-stock">
        <span class="num">3</span> Stock
    </button>
    <button type="button" class="spa-float-step" data-spa-jump="#pf-sec-estado">
        <span class="num">4</span> Estado
    </button>
</nav>
@endsection

@push('scripts')
<script>
const PF_SIM = @json($sim);
function calcularMargen() {
    const compra = parseFloat(document.getElementById('pfCompra')?.value) || 0;
    const venta = parseFloat(document.getElementById('pfVenta')?.value) || 0;
    const el = document.getElementById('pfMargenVal');
    if (!el) return;
    if (venta <= 0) {
        el.innerHTML = '<span class="text-spa-muted">Define precio de venta</span>';
        return;
    }
    const diff = venta - compra;
    const pct = Math.round((diff / venta) * 100);
    const cls = diff >= 0 ? 'text-success' : 'text-danger';
    const sign = diff > 0 ? '+' : '';
    el.innerHTML = `<span class="${cls}">${sign}${PF_SIM} ${diff.toFixed(2)} (${sign}${pct}%)</span>`;
}
document.addEventListener('DOMContentLoaded', calcularMargen);
</script>
@endpush
