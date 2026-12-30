@extends('layouts.app')
@section('titulo', 'Proveedores')

@section('contenido')
<div class="spa-card">
    <div class="spa-card-header">
        <div>
            <h3><i class="bi bi-truck text-spa-primary"></i> Proveedores</h3>
            <small class="text-spa-muted">Empresas e individuos que abastecen tus productos.</small>
        </div>
        <a href="{{ route('proveedores.create') }}" class="btn btn-spa-primary"><i class="bi bi-plus-lg"></i> Nuevo proveedor</a>
    </div>

    <form method="GET" class="spa-filter-toolbar mb-3">
        <div class="spa-search-box">
            <i class="bi bi-search spa-search-ico"></i>
            <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Buscar proveedor, contacto o correo..."
                   data-spa-quick-search="#tabla-proveedores tbody tr" data-spa-clear="#clear-prov-q" data-spa-empty="#prov-q-empty">
            <button type="button" id="clear-prov-q" class="spa-search-clear {{ $q ? '' : 'd-none' }}" aria-label="Limpiar búsqueda"
                    onclick="const inp=this.previousElementSibling; inp.value=''; inp.dispatchEvent(new Event('input')); @if($q) window.location='{{ route('proveedores.index') }}'; @endif"><i class="bi bi-x-lg"></i></button>
        </div>
        @if($q)
            <a href="{{ route('proveedores.index') }}" class="spa-filter-clear text-decoration-none" title="Quitar filtro"><i class="bi bi-x-lg"></i></a>
        @endif
        <button class="btn btn-spa-secondary"><i class="bi bi-search"></i> Filtrar</button>
    </form>

    @if($proveedores->isEmpty())
        <div class="text-center py-4 text-spa-muted"><i class="bi bi-truck" style="font-size:2.5rem;opacity:.4"></i><p>Sin proveedores.</p></div>
    @else
        <div id="prov-q-empty" class="text-center py-3 text-spa-muted d-none">Sin coincidencias en esta página.</div>
        <div class="table-responsive table-cards-wrap">
            <table class="spa-table table-cards-mobile" id="tabla-proveedores">
                <thead><tr><th>Nombre</th><th>Contacto</th><th>Teléfono</th><th>Email</th><th>Productos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                @foreach($proveedores as $p)
                    <tr data-search="{{ $p->nombre }} {{ $p->contacto ?? '' }} {{ $p->telefono ?? '' }} {{ $p->email ?? '' }}">
                        <td class="tc-head"><strong>{{ $p->nombre }}</strong></td>
                        <td data-label="Contacto">{{ $p->contacto ?? '—' }}</td>
                        <td data-label="Teléfono">{{ $p->telefono ?? '—' }}</td>
                        <td data-label="Email"><small>{{ $p->email ?? '—' }}</small></td>
                        <td data-label="Productos"><span class="spa-badge">{{ $p->productos_count }}</span></td>
                        <td data-label="Estado">@include('layouts.partials.estado_toggle', ['recurso' => 'proveedores', 'id' => $p->id, 'activo' => $p->activo, 'puede' => true])</td>
                        <td class="text-end tc-actions">
                            <a href="{{ route('proveedores.edit', $p) }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('proveedores.destroy', $p) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm" style="background:var(--spa-danger);color:#fff"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $proveedores->links() }}</div>
    @endif
</div>
@endsection
