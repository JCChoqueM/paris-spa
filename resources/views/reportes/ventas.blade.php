@extends('layouts.app')
@section('titulo', 'Reporte de ventas')

@section('contenido')
@php $sim = $configEmpresa?->simbolo_moneda ?? 'Bs'; @endphp

<form method="GET" class="spa-card">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Desde</label>
            <div class="input-group spa-datepicker">
                <input type="text" class="form-control air-datepicker-input" readonly placeholder="dd/mm/aaaa" value="{{ $desde ? \Carbon\Carbon::parse($desde)->format('d/m/Y') : '' }}">
                <input type="hidden" name="desde" value="{{ $desde }}">
                <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label">Hasta</label>
            <div class="input-group spa-datepicker">
                <input type="text" class="form-control air-datepicker-input" readonly placeholder="dd/mm/aaaa" value="{{ $hasta ? \Carbon\Carbon::parse($hasta)->format('d/m/Y') : '' }}">
                <input type="hidden" name="hasta" value="{{ $hasta }}">
                <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
            </div>
        </div>
        <div class="col-md-4"><button class="btn btn-spa-primary btn-block"><i class="bi bi-arrow-clockwise"></i> Actualizar</button></div>
    </div>
</form>

<div class="row g-3 mb-2">
    <div class="col-md-3"><div class="spa-stat success"><div class="icon"><i class="bi bi-cash-coin"></i></div><div class="label">Total facturado</div><div class="value">{{ $sim }} {{ number_format($resumen['total'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="spa-stat info"><div class="icon"><i class="bi bi-receipt"></i></div><div class="label">Ventas</div><div class="value">{{ $resumen['cantidad'] }}</div></div></div>
    <div class="col-md-3"><div class="spa-stat"><div class="icon"><i class="bi bi-graph-up"></i></div><div class="label">Ticket promedio</div><div class="value">{{ $sim }} {{ number_format($resumen['ticket_promedio'], 2) }}</div></div></div>
    <div class="col-md-3"><div class="spa-stat warning"><div class="icon"><i class="bi bi-tag"></i></div><div class="label">Descuentos</div><div class="value">{{ $sim }} {{ number_format($resumen['descuentos'], 2) }}</div></div></div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="spa-card">
            <h4 style="color:var(--spa-secondary)"><i class="bi bi-bar-chart"></i> Ventas por día</h4>
            @if($porDia->isEmpty())
                <p class="text-spa-muted">Sin ventas en este período.</p>
            @else
                <div style="height:280px"><canvas id="cVentasDia"></canvas></div>
            @endif
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="spa-card h-100">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                <h4 class="mb-0" style="color:var(--spa-secondary)"><i class="bi bi-credit-card"></i> Por método de pago</h4>
                <span class="spa-badge dark tabular-nums">{{ $sim }} {{ number_format($totalPorMetodo, 2) }}</span>
            </div>
            @if($totalPorMetodo <= 0)
                <p class="text-spa-muted mb-2">Sin datos en este período.</p>
            @else
                <div style="height:190px"><canvas id="cMetodos"></canvas></div>
            @endif
            <div class="mt-3 pt-2" style="border-top:1px solid var(--spa-border-soft);display:flex;flex-direction:column;gap:.45rem">
                @foreach($porMetodo as $m)
                    <div>
                        <div class="d-flex justify-content-between align-items-center" style="font-size:.82rem">
                            <span class="d-inline-flex align-items-center gap-2 fw-semibold" style="color:var(--spa-secondary)">
                                <span style="width:9px;height:9px;border-radius:999px;background:{{ $m->color }};display:inline-block"></span>
                                {{ $m->label }}
                            </span>
                            <span class="tabular-nums d-inline-flex align-items-center gap-2">
                                <span class="text-spa-muted" style="font-size:.76rem">{{ $sim }} {{ number_format($m->total, 2) }}</span>
                                <strong style="min-width:46px;text-align:right">{{ number_format($m->porcentaje, 1) }}%</strong>
                            </span>
                        </div>
                        <div style="height:5px;border-radius:999px;background:var(--spa-border-soft);overflow:hidden;margin-top:3px">
                            <div style="height:100%;width:{{ $m->porcentaje }}%;background:{{ $m->color }};border-radius:999px"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="spa-card">
            <h4 style="color:var(--spa-secondary)"><i class="bi bi-flower2"></i> Top servicios</h4>
            @if($topServicios->isEmpty())<p class="text-spa-muted">Sin datos.</p>@else
                <div class="table-responsive">
                    <table class="spa-table">
                        <thead><tr><th>Servicio</th><th>Cantidad</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        @foreach($topServicios as $s)
                            <tr><td>{{ $s->descripcion }}</td><td>{{ rtrim(rtrim($s->cantidad, '0'), '.') }}</td><td class="text-end"><strong>{{ $sim }} {{ number_format($s->total, 2) }}</strong></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col-12 col-xl-6">
        <div class="spa-card">
            <h4 style="color:var(--spa-secondary)"><i class="bi bi-box-seam"></i> Top productos</h4>
            @if($topProductos->isEmpty())<p class="text-spa-muted">Sin datos.</p>@else
                <div class="table-responsive">
                    <table class="spa-table">
                        <thead><tr><th>Producto</th><th>Cant.</th><th class="text-end">Total</th></tr></thead>
                        <tbody>
                        @foreach($topProductos as $p)
                            <tr><td>{{ $p->descripcion }}</td><td>{{ rtrim(rtrim($p->cantidad, '0'), '.') }}</td><td class="text-end"><strong>{{ $sim }} {{ number_format($p->total, 2) }}</strong></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="col-12">
        <div class="spa-card">
            <h4 style="color:var(--spa-secondary)"><i class="bi bi-trophy"></i> Top profesionales (por citas con asistencia)</h4>
            @if($topProfesionales->isEmpty())<p class="text-spa-muted">Sin datos.</p>@else
                <div class="table-responsive table-cards-wrap">
                    <table class="spa-table table-cards-mobile">
                        <thead><tr><th>#</th><th>Profesional</th><th>Citas</th><th class="text-end">Ingresos generados</th></tr></thead>
                        <tbody>
                        @foreach($topProfesionales as $i => $p)
                            <tr>
                                <td data-label="#"><strong>{{ $i + 1 }}</strong></td>
                                <td class="tc-head"><strong>{{ $p->profesional?->name ?? '—' }}</strong></td>
                                <td data-label="Citas">{{ $p->citas }}</td>
                                <td data-label="Ingresos" class="text-end"><strong>{{ $sim }} {{ number_format($p->total, 2) }}</strong></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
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

const tooltipCommon = { backgroundColor: 'rgba(46,28,51,.95)', titleColor:'#fff', bodyColor:'#fff', cornerRadius: 8, padding: 10 };

@if(! $porDia->isEmpty())
new Chart(document.getElementById('cVentasDia'), {
    type: 'bar',
    data: {
        labels: @json($porDia->pluck('dia')),
        datasets: [{ label: 'Ventas', data: @json($porDia->pluck('total')), backgroundColor: '#a35880', borderRadius: 8 }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: tooltipCommon }, scales: { y: { beginAtZero: true } } }
});
@endif

@if($totalPorMetodo > 0)
@php $porMetodoConValor = $porMetodo->filter(fn ($m) => $m->total > 0)->values(); @endphp
new Chart(document.getElementById('cMetodos'), {
    type: 'doughnut',
    data: {
        labels: @json($porMetodoConValor->pluck('label')->values()),
        datasets: [{
            data: @json($porMetodoConValor->pluck('total')->values()),
            backgroundColor: @json($porMetodoConValor->pluck('color')->values()),
            borderColor: '#fff',
            borderWidth: 3
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '58%',
        plugins: {
            legend: { display: false },
            tooltip: {
                ...tooltipCommon,
                callbacks: {
                    label: ctx => {
                        const tot = ctx.dataset.data.reduce((s, v) => s + Number(v || 0), 0);
                        const pct = tot > 0 ? ((ctx.parsed / tot) * 100).toFixed(1) : '0.0';
                        return '  ' + ctx.label + ': {{ $sim }} ' + Number(ctx.parsed).toFixed(2) + ' (' + pct + '%)';
                    }
                }
            }
        }
    }
});
@endif
</script>
@endpush
