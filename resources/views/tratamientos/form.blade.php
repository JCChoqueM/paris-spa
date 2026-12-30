@extends('layouts.app')
@section('titulo', $tratamiento->exists ? 'Editar tratamiento' : 'Nuevo tratamiento')

@section('contenido')
<form method="POST" action="{{ $tratamiento->exists ? route('tratamientos.update', $tratamiento) : route('tratamientos.store') }}">
    @csrf
    @if($tratamiento->exists) @method('PUT') @endif

    <div class="spa-card">
        <div class="spa-card-header">
            <h3><i class="bi bi-flower2 text-spa-primary"></i> {{ $tratamiento->exists ? 'Editar tratamiento' : 'Nuevo tratamiento' }}</h3>
            <a href="{{ route('tratamientos.index') }}" class="btn btn-spa-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label">Nombre *</label>
                <input type="text" name="nombre" class="form-control" required maxlength="191"
                       value="{{ old('nombre', $tratamiento->nombre) }}">
            </div>
            <div class="col-12">
                <label class="form-label">Categoría</label>
                @if($categorias->count() <= 12)
                    <div class="spa-pill-group">
                        @foreach($categorias as $c)
                            @php $cc = $c->color ?: '#7a3d5e'; @endphp
                            <label class="spa-radio-pill" style="--pill-color: {{ $cc }}">
                                <input type="radio" name="categoria_id" value="{{ $c->id }}" {{ (string) old('categoria_id', $tratamiento->categoria_id) === (string) $c->id ? 'checked' : '' }}>
                                <span><span class="spa-branch-dot" style="--branch-color: {{ $cc }}"></span>{{ $c->nombre }}</span>
                            </label>
                        @endforeach
                    </div>
                    <script>document.addEventListener('DOMContentLoaded', () => window.SpaUI?.initRadioPillToggle('input[name="categoria_id"]'));</script>
                @else
                    <select name="categoria_id" class="form-select">
                        <option value="">— Sin categoría —</option>
                        @foreach($categorias as $c)
                            <option value="{{ $c->id }}" {{ (string) old('categoria_id', $tratamiento->categoria_id) === (string) $c->id ? 'selected' : '' }}>{{ $c->nombre }}</option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="col-md-3">
                <div class="spa-label-row">
                    <label class="form-label mb-0" for="trat-duracion-min">Duración (min) *</label>
                    <small class="badge bg-light text-dark border tabular-nums" id="trat-duracion-preview">{{ \App\Support\Formato::duracion(old('duracion_min', $tratamiento->duracion_min)) }}</small>
                </div>
                <input type="number" id="trat-duracion-min" name="duracion_min" class="form-control @error('duracion_min') is-invalid @enderror" required min="5" max="480"
                       value="{{ old('duracion_min', $tratamiento->duracion_min) }}"
                       oninput="const el=document.getElementById('trat-duracion-preview'); if(el&&window.SpaUI) el.textContent=window.SpaUI.formatearDuracion(this.value);">
            </div>
            <div class="col-md-3">
                <label class="form-label">Precio *</label>
                <input type="number" step="0.01" name="precio" class="form-control" required min="0"
                       value="{{ old('precio', $tratamiento->precio) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Comisión (%)</label>
                <input type="number" step="0.01" name="comision_porcentaje" class="form-control" min="0" max="100"
                       value="{{ old('comision_porcentaje', $tratamiento->comision_porcentaje) }}">
            </div>
            <div class="col-md-3 d-flex align-items-end gap-3">
                <div class="form-check">
                    <input type="checkbox" name="requiere_cabina" id="rc" class="form-check-input" value="1"
                           {{ old('requiere_cabina', $tratamiento->requiere_cabina) ? 'checked' : '' }}>
                    <label for="rc" class="form-check-label">Requiere sucursal</label>
                </div>
                <div class="form-check">
                    <input type="checkbox" name="activo" id="act" class="form-check-input" value="1"
                           {{ old('activo', $tratamiento->activo ?? true) ? 'checked' : '' }}>
                    <label for="act" class="form-check-label">Activo</label>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="3">{{ old('descripcion', $tratamiento->descripcion) }}</textarea>
            </div>
        </div>

        <hr style="border-color:var(--spa-border-soft)">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('tratamientos.index') }}" class="btn btn-spa-secondary">Cancelar</a>
            <button type="submit" class="btn btn-spa-primary"><i class="bi bi-save"></i> Guardar</button>
        </div>
    </div>
</form>
@endsection
