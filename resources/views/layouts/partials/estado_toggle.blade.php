@php
    $etq = ($femenino ?? false)
        ? ($activo ? 'Activa' : 'Inactiva')
        : ($activo ? 'Activo' : 'Inactivo');
    $extra = $extraClass ?? '';
    $bloqueado = !($puede ?? false) || ($selfLocked ?? false);
@endphp
@if(!$bloqueado)
    <button type="button"
            class="spa-badge spa-estado-toggle {{ $activo ? 'success' : 'danger' }} {{ $extra }}"
            data-spa-toggle-estado="{{ route('estado.toggle', [$recurso, $id]) }}"
            data-estado-key="{{ $recurso }}:{{ $id }}"
            data-activo="{{ $activo ? '1' : '0' }}"
            data-femenino="{{ ($femenino ?? false) ? '1' : '0' }}"
            aria-pressed="{{ $activo ? 'true' : 'false' }}"
            title="{{ $activo ? 'Clic para desactivar' : 'Clic para activar' }}">
        <i class="bi {{ $activo ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
        <span>{{ $etq }}</span>
    </button>
@else
    <span class="spa-badge {{ $activo ? 'success' : 'danger' }} {{ $extra }}"
          @if($selfLocked ?? false) title="No puedes desactivar tu propia cuenta" @endif>{{ $etq }}</span>
@endif
