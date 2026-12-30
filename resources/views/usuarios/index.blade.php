@extends('layouts.app')
@section('titulo', 'Usuarios del sistema')

@section('contenido')
<div class="spa-card">
    <div class="spa-card-header">
        <div>
            <h3><i class="bi bi-shield-lock text-spa-primary"></i> Usuarios del sistema</h3>
            <small class="text-spa-muted">Personas con acceso al panel administrativo.</small>
        </div>
        <a href="{{ route('usuarios.create') }}" class="btn btn-spa-primary"><i class="bi bi-plus-lg"></i> Nuevo usuario</a>
    </div>

    @if($usuarios->isEmpty())
        <div class="text-center py-4 text-spa-muted"><p>Sin usuarios.</p></div>
    @else
        <div class="spa-search-box mb-3" style="max-width:340px">
            <i class="bi bi-search spa-search-ico"></i>
            <input type="text" class="form-control form-control-sm" placeholder="Buscar usuario por nombre, correo o rol..."
                   data-spa-quick-search="#tabla-usuarios tbody tr" data-spa-clear="#clear-usr-q" data-spa-empty="#usr-q-empty">
            <button type="button" id="clear-usr-q" class="spa-search-clear d-none" aria-label="Limpiar búsqueda"><i class="bi bi-x-lg"></i></button>
        </div>
        <div id="usr-q-empty" class="text-center py-3 text-spa-muted d-none">Sin coincidencias en esta página.</div>
        <div class="table-responsive table-cards-wrap">
            <table class="spa-table table-cards-mobile" id="tabla-usuarios">
                <thead><tr><th>Nombre</th><th>Email</th><th>Rol</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                @foreach($usuarios as $u)
                    <tr data-search="{{ $u->name }} {{ $u->email }} {{ $u->rol_nombre }}">
                        <td class="tc-head">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--spa-primary),var(--spa-accent));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0">{{ strtoupper(substr($u->name, 0, 1)) }}</div>
                                <strong>{{ $u->name }}</strong>
                                @if($u->id === auth()->id())<span class="spa-badge info">Tú</span>@endif
                            </div>
                        </td>
                        <td data-label="Email">{{ $u->email }}</td>
                        <td data-label="Rol"><span class="spa-badge dark">{{ $u->rol_nombre }}</span></td>
                        <td data-label="Estado">@include('layouts.partials.estado_toggle', ['recurso' => 'usuarios', 'id' => $u->id, 'activo' => $u->activo, 'puede' => true, 'selfLocked' => $u->id === auth()->id()])</td>
                        <td class="text-end tc-actions">
                            <a href="{{ route('usuarios.edit', $u) }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-pencil"></i></a>
                            @if($u->id !== auth()->id())
                                <form action="{{ route('usuarios.destroy', $u) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este usuario?')">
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
        <div class="mt-3">{{ $usuarios->links() }}</div>
    @endif
</div>
@endsection
