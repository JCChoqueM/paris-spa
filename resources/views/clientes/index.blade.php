@extends('layouts.app')
@section('titulo', 'Clientes')

@section('contenido')
<div class="spa-card">
    <div class="spa-card-header">
        <div>
            <h3><i class="bi bi-people text-spa-primary"></i> Clientes</h3>
            <small class="text-spa-muted">Base de datos de clientes del centro.</small>
        </div>
        @if(auth()->user()?->tieneRol(['admin', 'recepcionista', 'cajero']))
            <a href="{{ route('clientes.create') }}" class="btn btn-spa-primary"><i class="bi bi-person-plus"></i> Nuevo cliente</a>
        @endif
    </div>

    <form method="GET" class="spa-filter-toolbar mb-3">
        <div class="spa-search-box">
            <i class="bi bi-search spa-search-ico"></i>
            <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Buscar por nombre, apellido, teléfono o email..."
                   data-spa-quick-search="#tabla-clientes tbody tr" data-spa-clear="#clear-cli-q" data-spa-empty="#cli-q-empty">
            <button type="button" id="clear-cli-q" class="spa-search-clear {{ $q ? '' : 'd-none' }}" aria-label="Limpiar búsqueda"
                    onclick="const inp=this.previousElementSibling; inp.value=''; inp.dispatchEvent(new Event('input')); @if($q) window.location='{{ route('clientes.index') }}'; @endif"><i class="bi bi-x-lg"></i></button>
        </div>
        @if($q)
            <a href="{{ route('clientes.index') }}" class="spa-filter-clear text-decoration-none" title="Quitar filtro"><i class="bi bi-x-lg"></i></a>
        @endif
        <button class="btn btn-spa-secondary"><i class="bi bi-search"></i> Buscar</button>
    </form>

    @if($clientes->isEmpty())
        <div class="text-center py-4 text-spa-muted"><i class="bi bi-people" style="font-size:2.5rem;opacity:.4"></i><p>Sin clientes.</p></div>
    @else
        <div id="cli-q-empty" class="text-center py-3 text-spa-muted d-none">Sin coincidencias en esta página.</div>
        <div class="table-responsive table-cards-wrap">
            <table class="spa-table table-cards-mobile" id="tabla-clientes">
                <thead><tr><th>Cliente</th><th>Contacto</th><th>Citas</th>@if(auth()->user()?->rol !== 'profesional')<th>Ventas</th>@endif<th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                @foreach($clientes as $c)
                    <tr data-search="{{ $c->nombre_completo }} {{ $c->telefono ?? '' }} {{ $c->email ?? '' }}">
                        <td class="tc-head">
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--spa-primary),var(--spa-accent));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0">
                                    {{ strtoupper(substr($c->nombre, 0, 1)) }}
                                </div>
                                <div>
                                    <strong>{{ $c->nombre_completo }}</strong>
                                    @if(!empty($c->alergias))
                                        <span class="spa-badge warning ms-1" style="font-size:.66rem" title="{{ $c->alergias }}"><i class="bi bi-exclamation-triangle-fill"></i> Alergias</span>
                                    @endif
                                    @if($c->fecha_nacimiento)<div style="font-size:.78rem;color:var(--spa-muted)">{{ $c->edad }} años</div>@endif
                                </div>
                            </div>
                        </td>
                        <td data-label="Contacto">
                            <div class="tc-stack">
                                @if($c->telefono)<div><i class="bi bi-telephone"></i> {{ $c->telefono }}</div>@endif
                                @if($c->email)<small class="text-spa-muted"><i class="bi bi-envelope"></i> {{ $c->email }}</small>@endif
                                @if(!$c->telefono && !$c->email)<span class="text-spa-muted">—</span>@endif
                            </div>
                        </td>
                        <td data-label="Citas"><span class="spa-badge">{{ $c->citas_count }}</span></td>
                        @if(auth()->user()?->rol !== 'profesional')
                        <td data-label="Ventas"><span class="spa-badge success">{{ $c->ventas_count }}</span></td>
                        @endif
                        <td data-label="Estado">@include('layouts.partials.estado_toggle', ['recurso' => 'clientes', 'id' => $c->id, 'activo' => $c->activo, 'puede' => auth()->user()?->tieneRol(['admin', 'recepcionista', 'cajero']) ?? false])</td>
                        <td class="text-end tc-actions" style="white-space:nowrap">
                            <a href="{{ route('clientes.show', $c) }}" class="btn btn-sm" style="background:var(--spa-info);color:#fff" title="Ficha"><i class="bi bi-eye"></i></a>
                            @if(auth()->user()?->tieneRol(['admin', 'recepcionista', 'cajero']))
                                <a href="{{ route('clientes.edit', $c) }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-pencil"></i></a>
                            @endif
                            @if(auth()->user()?->esAdmin())
                                <form action="{{ route('clientes.destroy', $c) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar?')">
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
        <div class="mt-3">{{ $clientes->links() }}</div>
    @endif
</div>
@endsection
