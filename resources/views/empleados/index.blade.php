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
    @php $rolesFiltro = ['admin'=>'Administrador','recepcionista'=>'Recepcionista','profesional'=>'Profesional','cajero'=>'Cajero']; @endphp
    <form method="GET" class="mb-3">
        <input type="hidden" name="rol" value="{{ $rol }}">
        <div class="spa-filter-toolbar">
            <div class="spa-search-box">
                <i class="bi bi-search spa-search-ico"></i>
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Buscar por nombre o correo..."
                       data-spa-quick-search="#tabla-empleados tbody tr" data-spa-clear="#clear-emp-q" data-spa-empty="#emp-q-empty">
                <button type="button" id="clear-emp-q" class="spa-search-clear {{ $q ? '' : 'd-none' }}" aria-label="Limpiar búsqueda"
                        onclick="const inp=this.previousElementSibling; inp.value=''; inp.dispatchEvent(new Event('input')); @if($q) window.location='{{ route('empleados.index', array_filter(['rol' => $rol])) }}'; @endif"><i class="bi bi-x-lg"></i></button>
            </div>
            <button type="button" class="spa-filter-btn {{ $rol ? 'is-active' : '' }}" data-spa-filter-toggle="#emp-filter-panel" aria-expanded="false">
                <i class="bi bi-funnel"></i> {{ $rolesFiltro[$rol] ?? 'Roles' }}
                <i class="bi bi-chevron-down spa-filter-chev"></i>
            </button>
            @if($rol || $q)
                <a href="{{ route('empleados.index') }}" class="spa-filter-clear text-decoration-none" title="Quitar filtros"><i class="bi bi-x-lg"></i></a>
            @endif
            <button class="btn btn-spa-secondary"><i class="bi bi-search"></i></button>
        </div>
        <div id="emp-filter-panel" class="spa-filter-panel" hidden>
            <div class="spa-pill-group">
                <a href="{{ route('empleados.index', array_filter(['q' => $q])) }}" class="spa-radio-pill text-decoration-none" style="--pill-color: var(--spa-secondary)">
                    <span style="{{ !$rol ? 'border-color:var(--spa-secondary);background:var(--spa-surface-soft);font-weight:700' : '' }}">Todos</span>
                </a>
                @foreach($rolesFiltro as $v => $l)
                    @php $act = $rol === $v; @endphp
                    <a href="{{ route('empleados.index', array_filter(['q' => $q, 'rol' => $v])) }}" class="spa-radio-pill text-decoration-none" style="--pill-color: var(--spa-primary-dark)">
                        <span style="{{ $act ? 'border-color:var(--spa-primary-dark);background:color-mix(in srgb,var(--spa-primary-dark) 14%,#fff);font-weight:700' : '' }}">{{ $l }}@if($act) <i class="bi bi-check2"></i>@endif</span>
                    </a>
                @endforeach
            </div>
        </div>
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
                            @include('layouts.partials.estado_toggle', ['recurso' => 'empleados', 'id' => $e->id, 'activo' => $e->activo, 'puede' => true, 'selfLocked' => $e->id === auth()->id()])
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
