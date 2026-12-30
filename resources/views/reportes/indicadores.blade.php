@extends('layouts.app')
@section('titulo', 'Indicadores')

@section('contenido')
@php $sim = $configEmpresa?->simbolo_moneda ?? 'Bs'; @endphp

<div class="spa-welcome" style="margin-bottom:1.5rem">
    <h2 style="color:#fff"><i class="bi bi-bar-chart"></i> Indicadores generales</h2>
    <p style="opacity:.9;margin:0">KPIs del mes en curso ({{ now()->locale('es')->isoFormat('MMMM YYYY') }})</p>
</div>

<div class="row g-3 mb-2">
    <div class="col-md-3"><div class="spa-stat"><div class="icon"><i class="bi bi-people"></i></div><div class="label">Clientes totales</div><div class="value">{{ $kpis['clientes_total'] }}</div><div class="meta">{{ $kpis['clientes_activos'] }} activos</div></div></div>
    <div class="col-md-3"><div class="spa-stat info"><div class="icon"><i class="bi bi-person-plus"></i></div><div class="label">Nuevos del mes</div><div class="value">{{ $kpis['clientes_mes'] }}</div></div></div>
    <div class="col-md-3"><div class="spa-stat success"><div class="icon"><i class="bi bi-cash-coin"></i></div><div class="label">Ventas del mes</div><div class="value">{{ $sim }} {{ number_format($kpis['ventas_mes'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="spa-stat warning"><div class="icon"><i class="bi bi-calendar-check"></i></div><div class="label">Citas del mes</div><div class="value">{{ $kpis['citas_mes'] }}</div><div class="meta">{{ $kpis['citas_realizadas'] }} asistidos</div></div></div>
</div>

<div class="row g-3 mb-2">
    <div class="col-md-3"><div class="spa-stat"><div class="icon"><i class="bi bi-box-seam"></i></div><div class="label">Productos activos</div><div class="value">{{ $kpis['productos_total'] }}</div></div></div>
    <div class="col-md-3"><div class="spa-stat danger"><div class="icon"><i class="bi bi-exclamation-triangle"></i></div><div class="label">Stock bajo</div><div class="value">{{ $kpis['productos_bajo'] }}</div></div></div>
    <div class="col-md-3"><div class="spa-stat danger"><div class="icon"><i class="bi bi-x-circle"></i></div><div class="label">Citas canceladas</div><div class="value">{{ $kpis['citas_canceladas'] }}</div></div></div>
    <div class="col-md-3"><div class="spa-stat danger"><div class="icon"><i class="bi bi-person-x"></i></div><div class="label">No asistieron</div><div class="value">{{ $kpis['citas_no_show'] }}</div></div></div>
    <div class="col-md-3"><div class="spa-stat success"><div class="icon"><i class="bi bi-check-circle"></i></div><div class="label">% Realización</div>
        @php $tot = $kpis['citas_mes'] ?: 1; @endphp
        <div class="value">{{ round(($kpis['citas_realizadas'] / $tot) * 100) }}%</div>
    </div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-xl-7">
        <div class="spa-card h-100">
            <h4 style="color:var(--spa-secondary)"><i class="bi bi-graph-up"></i> Ventas últimos 6 meses</h4>
            <div style="height:300px"><canvas id="cMes"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-xl-5">
        <div class="spa-card h-100">
            <h4 style="color:var(--spa-secondary)"><i class="bi bi-exclamation-triangle text-spa-warning"></i> Productos con stock bajo</h4>
            @if($stockBajo->isEmpty())
                <div class="alert alert-success"><i class="bi bi-check-circle"></i><div>¡Todos los productos están con stock adecuado!</div></div>
            @else
                <div class="table-responsive">
                    <table class="spa-table">
                        <thead><tr><th>Producto</th><th>Stock</th><th>Mín</th></tr></thead>
                        <tbody>
                        @foreach($stockBajo as $p)
                            <tr>
                                <td>{{ $p->nombre }}<br><small class="text-spa-muted">{{ $p->categoria?->nombre }}</small></td>
                                <td><strong style="color:{{ $p->stock_actual <= 0 ? 'var(--spa-danger)' : 'var(--spa-warning)' }}">{{ $p->stock_actual }}</strong></td>
                                <td>{{ $p->stock_minimo }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Rango de año de nacimiento de clientes --}}
<div class="row g-3">
    <div class="col-12">
        <div class="spa-card">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h4 class="mb-0" style="color:var(--spa-secondary)"><i class="bi bi-calendar-heart text-spa-primary"></i> Rango de año de nacimiento de clientes</h4>
                    <small class="text-spa-muted">Distribución por tramos de 5 años según fecha de nacimiento registrada</small>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    @if($resumenNacimiento['min_anio'] && $resumenNacimiento['max_anio'])
                        <span class="spa-badge dark tabular-nums">{{ $resumenNacimiento['min_anio'] }} – {{ $resumenNacimiento['max_anio'] }}</span>
                    @endif
                    @if($resumenNacimiento['edad_prom'] !== null)
                        <span class="spa-badge info tabular-nums">Prom. {{ number_format($resumenNacimiento['edad_prom'], 1) }} años</span>
                    @endif
                    <span class="spa-badge success tabular-nums">{{ $resumenNacimiento['con_fecha'] }} con fecha</span>
                    @if($resumenNacimiento['sin_fecha'] > 0)
                        <span class="spa-badge warning tabular-nums">{{ $resumenNacimiento['sin_fecha'] }} sin fecha</span>
                    @endif
                </div>
            </div>

            @if($rangosNacimiento->isEmpty())
                <div class="text-center py-4 text-spa-muted">
                    <i class="bi bi-calendar-x" style="font-size:2rem;opacity:.4"></i>
                    <p class="mt-2 mb-0">Aún no hay clientes con fecha de nacimiento registrada.</p>
                </div>
            @else
                <div class="row g-3 align-items-center">
                    <div class="col-12 col-lg-7">
                        <div style="height:260px"><canvas id="cNac"></canvas></div>
                    </div>
                    <div class="col-12 col-lg-5">
                        <div class="d-flex flex-column gap-2">
                            @foreach($rangosNacimiento as $r)
                                <div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1" style="font-size:.82rem">
                                        <span class="d-inline-flex align-items-center gap-2 fw-semibold" style="color:var(--spa-secondary)">
                                            <span style="width:10px;height:10px;border-radius:50%;background:{{ $r['color'] }};flex-shrink:0"></span>
                                            <span class="tabular-nums">{{ $r['label'] }}</span>
                                            @if($resumenNacimiento['rango_mayor'] && $resumenNacimiento['rango_mayor']['label'] === $r['label'])
                                                <span class="spa-badge info" style="font-size:.64rem;padding:1px 6px">Mayoría</span>
                                            @endif
                                        </span>
                                        <span class="tabular-nums">
                                            <span class="text-spa-muted me-1">{{ $r['cantidad'] }} {{ $r['cantidad'] === 1 ? 'cliente' : 'clientes' }}</span>
                                            <strong style="color:var(--spa-secondary-dark)">{{ number_format($r['porcentaje'], 1) }}%</strong>
                                        </span>
                                    </div>
                                    <div style="height:7px;border-radius:999px;background:var(--spa-border-soft);overflow:hidden">
                                        <div style="height:100%;width:{{ $r['porcentaje'] }}%;border-radius:999px;background:{{ $r['color'] }};transition:width .3s ease"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.font.family = "'Poppins', sans-serif";
Chart.defaults.color = '#5d4858';

const ctx = document.getElementById('cMes');
if (ctx) {
    const grad = ctx.getContext('2d').createLinearGradient(0, 0, 0, 300);
    grad.addColorStop(0, 'rgba(163, 88, 128, .45)');
    grad.addColorStop(1, 'rgba(163, 88, 128, .03)');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @json($ventasMes->pluck('mes')),
            datasets: [{
                label: 'Ventas',
                data: @json($ventasMes->pluck('total')),
                borderColor: '#a35880', backgroundColor: grad,
                borderWidth: 3, fill: true, tension: 0.36,
                pointRadius: 5, pointBackgroundColor: '#fff', pointBorderColor: '#7a3d5e', pointBorderWidth: 2,
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { backgroundColor:'rgba(46,28,51,.95)', titleColor:'#fff', bodyColor:'#fff' } }, scales: { y: { beginAtZero: true } } }
    });
}

@if($rangosNacimiento->isNotEmpty())
const ctxNac = document.getElementById('cNac');
if (ctxNac) {
    const rangos = @json($rangosNacimiento);
    new Chart(ctxNac, {
        type: 'bar',
        data: {
            labels: rangos.map(r => r.label),
            datasets: [{
                label: 'Clientes',
                data: rangos.map(r => r.cantidad),
                backgroundColor: rangos.map(r => r.color),
                borderRadius: 8,
                maxBarThickness: 56,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(46,28,51,.95)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    callbacks: {
                        label: (item) => {
                            const r = rangos[item.dataIndex];
                            return ` ${r.cantidad} ${r.cantidad === 1 ? 'cliente' : 'clientes'} (${r.porcentaje.toFixed(1)}%)`;
                        }
                    }
                }
            },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },
                x: { grid: { display: false } }
            }
        }
    });
}
@endif
</script>
@endpush
