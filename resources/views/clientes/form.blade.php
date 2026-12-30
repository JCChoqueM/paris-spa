@extends('layouts.app')
@section('titulo', $cliente->exists ? 'Editar cliente' : 'Nuevo cliente')

@section('contenido')
@php
    $volverAVal = !$cliente->exists ? old('volver_a', $volverA ?? null) : null;
    $rutaVolver = $volverAVal && in_array($volverAVal, ['citas.index', 'citas.lista', 'citas.create'], true)
        ? route($volverAVal)
        : route('clientes.index');
@endphp

<form method="POST" action="{{ $cliente->exists ? route('clientes.update', $cliente) : route('clientes.store') }}">
    @csrf @if($cliente->exists) @method('PUT') @endif
    @if($volverAVal)
        <input type="hidden" name="volver_a" value="{{ $volverAVal }}">
    @endif

    <div class="spa-card">
        <div class="spa-card-header">
            <h3><i class="bi bi-person-vcard text-spa-primary"></i> {{ $cliente->exists ? 'Editar cliente' : 'Nuevo cliente' }}</h3>
            <a href="{{ $rutaVolver }}" class="btn btn-spa-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>

        <h5 id="cf-cli-datos" style="color:var(--spa-secondary);margin-bottom:1rem">Datos personales</h5>
        <div class="row g-3 mb-3">
            <div class="col-md-6"><label class="form-label">Nombre *</label><input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror" required value="{{ old('nombre', $cliente->nombre) }}"></div>
            <div class="col-md-6">
                <label class="form-label">Apellido *</label>
                <input type="text" name="apellido" class="form-control @error('apellido') is-invalid @enderror" required value="{{ old('apellido', $cliente->apellido) }}">
                @error('apellido')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4"><label class="form-label">Teléfono</label><input type="text" name="telefono" class="form-control" value="{{ old('telefono', $cliente->telefono) }}"></div>
            <div class="col-md-5"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $cliente->email) }}"></div>
            <div class="col-md-3"><label class="form-label">Documento</label><input type="text" name="documento" class="form-control" value="{{ old('documento', $cliente->documento) }}"></div>
            <div class="col-md-6">
                @php $fnacVal = old('fecha_nacimiento', $cliente->fecha_nacimiento?->format('Y-m-d')); @endphp
                <div class="spa-label-row">
                    <label class="form-label mb-0" for="fnac-visible">Fecha de nacimiento</label>
                    <small id="fnac-edad-badge" class="badge bg-light text-dark border tabular-nums d-none"></small>
                </div>
                <div class="input-group spa-datepicker" data-birthdate-flow="1">
                    <input type="text" id="fnac-visible" class="form-control air-datepicker-input @error('fecha_nacimiento') is-invalid @enderror" readonly
                           placeholder="Día / Mes / Año"
                           value="{{ $fnacVal ? \Carbon\Carbon::parse($fnacVal)->format('d/m/Y') : '' }}">
                    <input type="hidden" id="fnac-iso" name="fecha_nacimiento" value="{{ $fnacVal }}">
                    <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label d-block">Género</label>
                <div class="spa-pill-group">
                    @foreach(['F' => 'Femenino', 'M' => 'Masculino', 'O' => 'Otro'] as $gv => $gl)
                        <label class="spa-radio-pill" style="--pill-color: var(--spa-primary-dark)">
                            <input type="radio" name="genero" value="{{ $gv }}" {{ old('genero', $cliente->genero) === $gv ? 'checked' : '' }}>
                            <span>{{ $gl }}</span>
                        </label>
                    @endforeach
                </div>
                <script>document.addEventListener('DOMContentLoaded', () => window.SpaUI?.initRadioPillToggle('input[name="genero"]'));</script>
            </div>
            <div class="col-12">
                @php
                    $canalesPresets = [
                        'Instagram'   => ['label' => 'Instagram', 'ico' => 'bi-instagram'],
                        'Facebook'    => ['label' => 'Facebook', 'ico' => 'bi-facebook'],
                        'TikTok'      => ['label' => 'TikTok', 'ico' => 'bi-tiktok'],
                        'WhatsApp'    => ['label' => 'WhatsApp', 'ico' => 'bi-whatsapp'],
                        'Google Maps' => ['label' => 'Google Maps', 'ico' => 'bi-geo-alt'],
                        'Referido'    => ['label' => 'Recomendación', 'ico' => 'bi-people'],
                        'Walk-in'     => ['label' => 'Pasó por el local', 'ico' => 'bi-shop'],
                    ];
                    $comoRaw = trim((string) old('como_nos_conocio', $cliente->como_nos_conocio));
                    $comoPartes = $comoRaw !== '' ? array_values(array_filter(array_map('trim', explode(',', $comoRaw)))) : [];
                    $comoMarcados = [];
                    $comoOtros = [];
                    foreach ($comoPartes as $cp) {
                        if (array_key_exists($cp, $canalesPresets)) {
                            $comoMarcados[] = $cp;
                        } else {
                            $comoOtros[] = $cp;
                        }
                    }
                    $comoOtroTxt = implode(', ', $comoOtros);
                    $comoOtroChk = $comoOtroTxt !== '';
                @endphp
                <label class="form-label d-block">¿Cómo nos conoció?</label>
                <input type="hidden" name="como_nos_conocio" id="cli-como-hidden" value="{{ $comoRaw }}">
                <div class="spa-pill-group" id="cli-como-group">
                    @foreach($canalesPresets as $val => $meta)
                        <label class="spa-radio-pill" style="--pill-color: var(--spa-primary-dark)">
                            <input type="checkbox" class="cli-como-chk" value="{{ $val }}" {{ in_array($val, $comoMarcados, true) ? 'checked' : '' }}>
                            <span><i class="bi {{ $meta['ico'] }}"></i> {{ $meta['label'] }}</span>
                        </label>
                    @endforeach
                    <label class="spa-radio-pill" style="--pill-color: var(--spa-secondary)">
                        <input type="checkbox" id="cli-como-otro-chk" value="__otro__" {{ $comoOtroChk ? 'checked' : '' }}>
                        <span><i class="bi bi-plus-circle"></i> Otro</span>
                    </label>
                </div>
                <div id="cli-como-otro-wrap" class="mt-2 {{ $comoOtroChk ? '' : 'd-none' }}" style="max-width:340px">
                    <input type="text" id="cli-como-otro-txt" class="form-control form-control-sm" maxlength="100"
                           placeholder="Especifica cómo nos conoció..." value="{{ $comoOtroTxt }}">
                </div>
            </div>
        </div>

        <h5 id="cf-cli-dir" style="color:var(--spa-secondary);margin-bottom:1rem">Dirección</h5>
        <div class="row g-3 mb-3">
            <div class="col-12"><label class="form-label">Dirección</label><input type="text" name="direccion" class="form-control" value="{{ old('direccion', $cliente->direccion) }}"></div>
            <div class="col-12">
                @php
                    $ciudadesBo = [
                        'La Paz', 'Santa Cruz de la Sierra', 'Cochabamba', 'El Alto',
                        'Sucre', 'Oruro', 'Potosí', 'Tarija', 'Trinidad', 'Cobija',
                    ];
                    $ciudadRaw = trim((string) old('ciudad', $cliente->ciudad));
                    $ciudadEsPreset = $ciudadRaw !== '' && in_array($ciudadRaw, $ciudadesBo, true);
                    $ciudadOtraChk = $ciudadRaw !== '' && !$ciudadEsPreset;
                    $ciudadOtraTxt = $ciudadOtraChk ? $ciudadRaw : '';
                @endphp
                <label class="form-label d-block">Ciudad (Bolivia)</label>
                <input type="hidden" name="ciudad" id="cli-ciudad-hidden" value="{{ $ciudadRaw }}">
                <div class="spa-pill-group" id="cli-ciudad-group">
                    @foreach($ciudadesBo as $cb)
                        <label class="spa-radio-pill" style="--pill-color: var(--spa-primary-dark)">
                            <input type="checkbox" class="cli-ciudad-chk" value="{{ $cb }}" {{ $ciudadRaw === $cb ? 'checked' : '' }}>
                            <span><i class="bi bi-geo-alt-fill"></i> {{ $cb }}</span>
                        </label>
                    @endforeach
                    <label class="spa-radio-pill" style="--pill-color: var(--spa-secondary)">
                        <input type="checkbox" id="cli-ciudad-otra-chk" class="cli-ciudad-chk" value="__otra__" {{ $ciudadOtraChk ? 'checked' : '' }}>
                        <span><i class="bi bi-plus-circle"></i> Otra</span>
                    </label>
                </div>
                <div id="cli-ciudad-otra-wrap" class="mt-2 {{ $ciudadOtraChk ? '' : 'd-none' }}" style="max-width:340px">
                    <input type="text" id="cli-ciudad-otra-txt" class="form-control form-control-sm" maxlength="100"
                           placeholder="Escribe la ciudad..." value="{{ $ciudadOtraTxt }}">
                </div>
            </div>
        </div>

        <h5 id="cf-cli-notas" style="color:var(--spa-secondary);margin-bottom:1rem">Información médica y notas</h5>
        <div class="row g-3 mb-3">
            <div class="col-md-6"><label class="form-label">Alergias / contraindicaciones</label><textarea name="alergias" class="form-control" rows="3" placeholder="Productos, sustancias, condiciones médicas...">{{ old('alergias', $cliente->alergias) }}</textarea></div>
            <div class="col-md-6"><label class="form-label">Notas internas</label><textarea name="notas" class="form-control" rows="3">{{ old('notas', $cliente->notas) }}</textarea></div>
        </div>

        <div class="d-flex gap-3 flex-wrap">
            <div class="form-check"><input type="checkbox" name="acepta_marketing" id="am" class="form-check-input" value="1" {{ old('acepta_marketing', $cliente->acepta_marketing) ? 'checked' : '' }}><label for="am" class="form-check-label">Acepta recibir promociones</label></div>
            <div class="form-check"><input type="checkbox" name="activo" id="ac" class="form-check-input" value="1" {{ old('activo', $cliente->activo ?? true) ? 'checked' : '' }}><label for="ac" class="form-check-label">Cliente activo</label></div>
        </div>

        <hr style="border-color:var(--spa-border-soft)">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ $rutaVolver }}" class="btn btn-spa-secondary">Cancelar</a>
            <button class="btn btn-spa-primary"><i class="bi bi-save"></i> Guardar</button>
        </div>
    </div>
</form>

<nav class="spa-float-nav d-lg-none" id="cli-form-float-nav" data-spa-float-nav>
    <button type="button" class="spa-float-step is-active" data-spa-jump="#cf-cli-datos"><span class="num">1</span> Datos</button>
    <button type="button" class="spa-float-step" data-spa-jump="#cf-cli-dir"><span class="num">2</span> Dirección</button>
    <button type="button" class="spa-float-step" data-spa-jump="#cf-cli-notas"><span class="num">3</span> Notas</button>
</nav>
@endsection

@push('scripts')
<script>
(function () {
    const hidden = document.getElementById('fnac-iso');
    const badge = document.getElementById('fnac-edad-badge');
    if (!hidden || !badge) return;
    const syncEdad = () => {
        const val = hidden.value || '';
        if (!/^\d{4}-\d{2}-\d{2}$/.test(val)) {
            badge.classList.add('d-none');
            return;
        }
        const [y, m, d] = val.split('-').map(Number);
        const hoy = new Date();
        let edad = hoy.getFullYear() - y;
        const mm = hoy.getMonth() + 1;
        if (mm < m || (mm === m && hoy.getDate() < d)) edad--;
        badge.textContent = edad === 1 ? '1 año' : `${edad} años`;
        badge.classList.remove('d-none');
    };
    hidden.addEventListener('change', syncEdad);
    syncEdad();

    // Sincronización de ¿Cómo nos conoció? (múltiples redes sociales + Otro)
    const comoHidden = document.getElementById('cli-como-hidden');
    const comoChks = Array.from(document.querySelectorAll('.cli-como-chk'));
    const comoOtroChk = document.getElementById('cli-como-otro-chk');
    const comoOtroWrap = document.getElementById('cli-como-otro-wrap');
    const comoOtroTxt = document.getElementById('cli-como-otro-txt');
    const syncComo = () => {
        if (!comoHidden) return;
        const vals = comoChks.filter((c) => c.checked).map((c) => c.value);
        const showOtro = Boolean(comoOtroChk && comoOtroChk.checked);
        if (comoOtroWrap) comoOtroWrap.classList.toggle('d-none', !showOtro);
        if (showOtro && comoOtroTxt) {
            const extra = comoOtroTxt.value.trim();
            if (extra) vals.push(extra);
        }
        comoHidden.value = vals.join(', ').slice(0, 100);
    };
    comoChks.forEach((c) => c.addEventListener('change', syncComo));
    if (comoOtroChk) {
        comoOtroChk.addEventListener('change', () => {
            syncComo();
            if (comoOtroChk.checked && comoOtroTxt) comoOtroTxt.focus();
        });
    }
    if (comoOtroTxt) comoOtroTxt.addEventListener('input', syncComo);

    // Sincronización de Ciudad (checkboxes de Bolivia, selección única desmarcable + Otra)
    const ciudadHidden = document.getElementById('cli-ciudad-hidden');
    const ciudadChks = Array.from(document.querySelectorAll('.cli-ciudad-chk'));
    const ciudadOtraChk = document.getElementById('cli-ciudad-otra-chk');
    const ciudadOtraWrap = document.getElementById('cli-ciudad-otra-wrap');
    const ciudadOtraTxt = document.getElementById('cli-ciudad-otra-txt');
    const syncCiudad = (activeChk = null) => {
        if (!ciudadHidden) return;
        if (activeChk && activeChk.checked) {
            ciudadChks.forEach((c) => {
                if (c !== activeChk) c.checked = false;
            });
        }
        const checked = ciudadChks.find((c) => c.checked) || null;
        const showOtra = Boolean(checked && checked === ciudadOtraChk);
        if (ciudadOtraWrap) ciudadOtraWrap.classList.toggle('d-none', !showOtra);
        if (!checked) {
            ciudadHidden.value = '';
        } else if (showOtra) {
            ciudadHidden.value = (ciudadOtraTxt?.value || '').trim().slice(0, 100);
        } else {
            ciudadHidden.value = checked.value;
        }
    };
    ciudadChks.forEach((c) => {
        c.addEventListener('change', () => {
            syncCiudad(c);
            if (c === ciudadOtraChk && c.checked && ciudadOtraTxt) ciudadOtraTxt.focus();
        });
    });
    if (ciudadOtraTxt) ciudadOtraTxt.addEventListener('input', () => syncCiudad(null));
})();
</script>
@endpush
