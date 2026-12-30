@extends('layouts.app')
@section('titulo', 'Tratamientos')

@section('contenido')
<div class="spa-card">
    <div class="spa-card-header">
        <div>
            <h3><i class="bi bi-flower2 text-spa-primary"></i> Tratamientos</h3>
            <small class="text-spa-muted">Catálogo de servicios con duración, precio y comisión.</small>
        </div>
        @if(auth()->user()?->esAdmin())
        <div class="d-flex gap-2">
            <a href="{{ route('categorias-tratamientos.index') }}" class="btn btn-spa-secondary">
                <i class="bi bi-tags"></i> Categorías
            </a>
            <a href="{{ route('tratamientos.create') }}" class="btn btn-spa-primary">
                <i class="bi bi-plus-lg"></i> Nuevo tratamiento
            </a>
        </div>
        @endif
    </div>

    <form method="GET" class="spa-filter-toolbar mb-3">
        <div class="spa-search-box">
            <i class="bi bi-search spa-search-ico"></i>
            <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Buscar tratamiento por nombre..."
                   data-spa-quick-search="#tabla-tratamientos tbody tr" data-spa-clear="#clear-trat-q" data-spa-empty="#trat-q-empty">
            <button type="button" id="clear-trat-q" class="spa-search-clear {{ $q ? '' : 'd-none' }}" aria-label="Limpiar búsqueda"
                    onclick="const inp=this.previousElementSibling; inp.value=''; inp.dispatchEvent(new Event('input')); @if($q) window.location='{{ route('tratamientos.index', array_filter(['categoria_id' => $categoriaId])) }}'; @endif"><i class="bi bi-x-lg"></i></button>
        </div>
        <select name="categoria_id" class="form-select" style="width:auto;min-width:210px" onchange="this.form.submit()">
            <option value="">— Todas las categorías —</option>
            @foreach($categorias as $cat)
                <option value="{{ $cat->id }}" {{ (string) $categoriaId === (string) $cat->id ? 'selected' : '' }}>{{ $cat->nombre }}</option>
            @endforeach
        </select>
        @if($categoriaId || $q)
            <a href="{{ route('tratamientos.index') }}" class="spa-filter-clear text-decoration-none" title="Quitar filtros"><i class="bi bi-x-lg"></i></a>
        @endif
        <button class="btn btn-spa-secondary"><i class="bi bi-search"></i> Filtrar</button>
    </form>

    @if($tratamientos->isEmpty())
        <div class="text-center py-4 text-spa-muted">
            <i class="bi bi-flower3" style="font-size:2.5rem;opacity:.4"></i>
            <p class="mt-2">No hay tratamientos.</p>
        </div>
    @else
        @php $sim = $configEmpresa?->simbolo_moneda ?? 'Bs'; @endphp
        <div id="trat-q-empty" class="text-center py-3 text-spa-muted d-none">Sin coincidencias en esta página.</div>
        <div class="table-responsive table-cards-wrap">
            <table class="spa-table table-cards-mobile" id="tabla-tratamientos">
                <thead>
                    <tr><th>Categoría</th><th>Nombre</th><th>Duración</th><th>Precio</th><th>Comisión</th><th>Estado</th>@if(auth()->user()?->esAdmin())<th class="text-end">Acciones</th>@endif</tr>
                </thead>
                <tbody>
                @foreach($tratamientos as $t)
                    <tr data-search="{{ $t->nombre }} {{ $t->categoria?->nombre ?? '' }}">
                        <td data-label="Categoría">
                            @if($t->categoria)
                                <span class="spa-badge" style="background:{{ $t->categoria->color }};color:#fff">
                                    {{ $t->categoria->nombre }}
                                </span>
                            @else
                                <span class="text-spa-muted">—</span>
                            @endif
                        </td>
                        <td class="tc-head"><strong>{{ $t->nombre }}</strong></td>
                        <td data-label="Duración" class="tabular-nums">{{ \App\Support\Formato::duracion($t->duracion_min) }}</td>
                        <td data-label="Precio"><strong>{{ $sim }} {{ number_format($t->precio, 2) }}</strong></td>
                        <td data-label="Comisión">{{ $t->comision_porcentaje }}%</td>
                        <td data-label="Estado">
                            @if($t->activo)<span class="spa-badge success">Activo</span>
                            @else<span class="spa-badge danger">Inactivo</span>@endif
                        </td>
                        @if(auth()->user()?->esAdmin())
                        <td class="text-end tc-actions">
                            <a href="{{ route('tratamientos.edit', $t) }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('tratamientos.destroy', $t) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar el tratamiento {{ $t->nombre }}?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm" style="background:var(--spa-danger);color:#fff"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $tratamientos->links() }}</div>
    @endif
</div>
@endsection
