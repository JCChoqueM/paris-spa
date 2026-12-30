@extends('layouts.app')
@section('titulo', 'Empleados')

@section('contenido')
<div class="spa-card">
    <div class="spa-card-header">
        <div>
            <h3><i class="bi bi-person-badge text-spa-primary"></i> Empleados</h3>
            <small class="text-spa-muted">Personal del centro: profesionales, recepción, caja y administración.</small>
        </div>
        <a href="{{ route('empleados.create') }}" class="btn btn-spa-primary">
            <i class="bi bi-plus-lg"></i> Nuevo empleado
        </a>
    </div>

    {{-- Filtros --}}
    <form method="GET" class="spa-filter-toolbar mb-3">
        <div class="spa-search-box">
            <i class="bi bi-search spa-search-ico"></i>
            <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Buscar por nombre o correo..."
                   data-spa-quick-search="#tabla-empleados tbody tr" data-spa-clear="#clear-emp-q" data-spa-empty="#emp-q-empty">
            <button type="button" id="clear-emp-q" class="spa-search-clear {{ $q ? '' : 'd-none' }}" aria-label="Limpiar búsqueda"
                    onclick="const inp=this.previousElementSibling; inp.value=''; inp.dispatchEvent(new Event('input')); @if($q) window.location='{{ route('empleados.index', array_filter(['rol' => $rol])) }}'; @endif"><i class="bi bi-x-lg"></i></button>
        </div>
        <select name="rol" class="form-select" style="width:auto;min-width:190px" onchange="this.form.submit()">
            <option value="">— Todos los roles —</option>
            @foreach(['admin'=>'Administrador','recepcionista'=>'Recepcionista','profesional'=>'Profesional','cajero'=>'Cajero'] as $v=>$l)
                <option value="{{ $v }}" {{ $rol === $v ? 'selected' : '' }}>{{ $l }}</option>
            @endforeach
        </select>
        @if($rol || $q)
            <a href="{{ route('empleados.index') }}" class="spa-filter-clear text-decoration-none" title="Quitar filtros"><i class="bi bi-x-lg"></i></a>
        @endif
        <button class="btn btn-spa-secondary"><i class="bi bi-search"></i> Filtrar</button>
    </form>

    @if($empleados->isEmpty())
        <div class="text-center py-4 text-spa-muted">
            <i class="bi bi-person-x" style="font-size:2.5rem;opacity:.4"></i>
            <p class="mt-2">Sin empleados que coincidan con los filtros.</p>
        </div>
    @else
        <div id="emp-q-empty" class="text-center py-3 text-spa-muted d-none">Sin coincidencias en esta página.</div>
        <div class="table-responsive table-cards-wrap">
            <table class="spa-table table-cards-mobile" id="tabla-empleados">
                <thead>
                    <tr><th>Nombre</th><th>Rol</th><th>Email</th><th>Teléfono</th><th>Estado</th><th class="text-end">Acciones</th></tr>
                </thead>
                <tbody>
                @foreach($empleados as $e)
                    <tr data-search="{{ $e->name }} {{ $e->email }} {{ $e->rol_nombre }} {{ $e->telefono ?? '' }}">
                        <td class="tc-head">
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--spa-primary),var(--spa-accent));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0">
                                    {{ strtoupper(substr($e->name, 0, 1)) }}
                                </div>
                                <strong>{{ $e->name }}</strong>
                            </div>
                        </td>
                        <td data-label="Rol"><span class="spa-badge">{{ $e->rol_nombre }}</span></td>
                        <td data-label="Email"><small>{{ $e->email }}</small></td>
                        <td data-label="Teléfono">{{ $e->telefono ?? '—' }}</td>
                        <td data-label="Estado">
                            @if($e->activo)
                                <span class="spa-badge success">Activo</span>
                            @else
                                <span class="spa-badge danger">Inactivo</span>
                            @endif
                        </td>
                        <td class="text-end tc-actions">
                            <a href="{{ route('empleados.edit', $e) }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-pencil"></i></a>
                            @if($e->id !== auth()->id())
                                <form action="{{ route('empleados.destroy', $e) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('¿Eliminar a {{ $e->name }}?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm" style="background:var(--spa-danger);color:#fff"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $empleados->links() }}</div>
    @endif
</div>
@endsection
