@if(! empty($items))
    <div class="spa-stat-branches">
        @foreach($items as $suc)
            <div class="spa-stat-branch-item {{ ($suc['cantidad'] ?? 0) === 0 ? 'is-zero' : '' }}">
                <span class="branch-name">
                    <span class="branch-dot" style="background: {{ $suc['color'] }};"></span>
                    {{ $suc['nombre'] }}
                </span>
                <span class="branch-qty tabular-nums">
                    <strong>{{ $suc['cantidad'] }}</strong>
                    @if(! empty($mostrarMonto) && ($suc['monto'] ?? 0) > 0)
                        <span class="branch-amount">({{ $simbolo }} {{ number_format($suc['monto'], 2) }})</span>
                    @endif
                </span>
            </div>
        @endforeach
    </div>
@endif
