@extends('layouts.app')
@php
    $esEdicion = $cita->exists;
    $esSinCita = ! $esEdicion && (request()->boolean('sin_cita') || (bool) old('sin_cita'));
    $tituloPagina = $esEdicion ? 'Editar cita #' . $cita->id : ($esSinCita ? 'Atención sin cita' : 'Nueva cita');
@endphp
@section('titulo', $tituloPagina)

@push('styles')
<style>
    /* ===== Header compacto y selector de modo ===== */
    .cf-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .5rem .85rem;
        margin-bottom: .65rem;
    }
    .cf-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: .83rem;
        font-weight: 600;
        color: var(--spa-secondary);
        text-decoration: none;
        padding: .34rem .7rem;
        border-radius: 9px;
        background: rgba(255, 255, 255, .82);
        border: 1px solid var(--spa-border-soft);
        transition: all .14s ease;
    }
    .cf-back:hover {
        color: var(--spa-primary-dark);
        background: #fff;
        border-color: var(--spa-primary);
    }

    /* Switch segmentado Agendar / Sin cita */
    .cf-mode-switch {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px;
        border-radius: 12px;
        background: rgba(255, 255, 255, .9);
        border: 1px solid var(--spa-border);
        box-shadow: 0 2px 10px rgba(46, 28, 51, .08);
    }
    .cf-mode-tab {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: .46rem .88rem;
        border-radius: 9px;
        font-size: .83rem;
        font-weight: 600;
        color: var(--spa-muted);
        text-decoration: none;
        white-space: nowrap;
        transition: all .16s ease;
    }
    .cf-mode-tab:hover {
        color: var(--spa-secondary-dark);
        background: var(--spa-surface-tint);
    }
    .cf-mode-tab.active {
        background: linear-gradient(135deg, var(--spa-primary-dark), var(--spa-secondary));
        color: #fff;
        box-shadow: 0 3px 10px rgba(74, 48, 80, .28);
    }
    .cf-mode-tab.active.is-walkin {
        background: linear-gradient(135deg, var(--spa-accent-dark), var(--spa-accent));
        box-shadow: 0 3px 10px rgba(125, 93, 51, .3);
    }

    /* ===== Grid principal 2 columnas ===== */
    .cf-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 316px;
        gap: .78rem;
        align-items: start;
    }
    @media (max-width: 1120px) {
        .cf-layout { grid-template-columns: minmax(0, 1fr) 288px; }
    }
    @media (max-width: 991.98px) {
        .cf-layout { grid-template-columns: minmax(0, 1fr); }
    }

    /* ===== Tarjetas de sección ===== */
    .cf-section,
    .cf-sel-anchor,
    .cf-summary,
    #client-search-area,
    #trat-toolbar-wrap {
        scroll-margin-top: calc(var(--spa-topbar-h) + 8px);
    }
    .cf-section {
        background: #fff;
        border: 1px solid var(--spa-border);
        border-radius: var(--spa-radius);
        padding: .78rem .95rem;
        margin-bottom: .68rem;
        box-shadow: 0 4px 16px rgba(46, 28, 51, .07);
    }
    .cf-section:last-child { margin-bottom: 0; }
    /* ===== Barra flotante adaptativa de pasos ===== */
    #form-cita {
        padding-bottom: 58px;
    }
    .cf-float-nav {
        position: fixed;
        bottom: calc(10px + var(--cf-kb-gap, 0px));
        left: calc(var(--spa-sidebar-w) + (100% - var(--spa-sidebar-w)) / 2);
        transform: translateX(-50%);
        z-index: 1038;
        display: flex;
        align-items: center;
        width: min(460px, calc(100vw - var(--spa-sidebar-w) - 140px));
        padding: 3px;
        border-radius: 999px;
        background: rgba(46, 28, 51, .94);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, .18);
        box-shadow: 0 8px 22px rgba(26, 13, 31, .32);
        transition: opacity .18s ease, transform .18s ease;
    }
    @media (max-width: 991.98px) {
        .cf-float-nav {
            left: 50%;
            width: min(540px, calc(100vw - 14px));
        }
    }
    .cf-float-nav.is-hidden {
        opacity: 0;
        pointer-events: none;
        transform: translateX(-50%) translateY(14px);
    }
    .cf-float-steps {
        flex: 1 1 auto;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        align-items: center;
        gap: 3px;
        min-width: 0;
    }
    @media (max-width: 991.98px) {
        .cf-float-steps {
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 2px;
        }
    }
    .cf-float-step {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        width: 100%;
        min-width: 0;
        padding: 5px 10px;
        border-radius: 999px;
        border: 1px solid transparent;
        background: transparent;
        color: rgba(255, 255, 255, .84);
        font-size: .75rem;
        font-weight: 600;
        line-height: 1.05;
        white-space: nowrap;
        cursor: pointer;
        transition: all .14s ease;
    }
    .cf-float-step:hover {
        color: #fff;
        background: rgba(255, 255, 255, .12);
    }
    .cf-float-step.is-active {
        background: linear-gradient(135deg, var(--spa-primary), var(--spa-accent));
        color: #fff;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .2);
    }
    .cf-fs-lbl {
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }
    .cf-fs-num {
        width: 17px;
        height: 17px;
        border-radius: 50%;
        background: rgba(255, 255, 255, .18);
        color: #fff;
        font-size: .64rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .cf-float-step.is-active .cf-fs-num {
        background: rgba(255, 255, 255, .3);
    }
    .cf-fs-dot {
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background: #5de08d;
        flex-shrink: 0;
        display: none;
    }
    .cf-float-step.is-done .cf-fs-dot {
        display: inline-block;
    }
    .cf-fs-lbl-short { display: none; }
    @media (max-width: 991.98px) {
        .cf-float-step {
            padding: 5px 6px;
            font-size: .72rem;
            gap: 4px;
        }
        .cf-fs-num {
            width: 16px;
            height: 16px;
            font-size: .62rem;
        }
    }
    @media (max-width: 576px) {
        .cf-float-nav {
            bottom: calc(max(8px, env(safe-area-inset-bottom)) + var(--cf-kb-gap, 0px));
            padding: 3px;
        }
        .cf-float-step {
            padding: 5px 4px;
            font-size: .71rem;
            gap: 3px;
        }
        .cf-fs-lbl-full { display: none; }
        .cf-fs-lbl-short { display: inline; }
    }
    /* Mini botón flotante discreto con el contador de tratamientos seleccionados */
    .cf-mini-sel {
        position: fixed;
        right: 16px;
        bottom: calc(14px + var(--cf-kb-gap, 0px));
        z-index: 1037;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 1.5px solid var(--spa-primary);
        background: rgba(255, 255, 255, .96);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        color: var(--spa-secondary-dark);
        font-size: 1.02rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 18px rgba(46, 28, 51, .2);
        cursor: pointer;
        padding: 0;
        transition: opacity .18s ease, transform .18s ease, background .15s ease, border-color .15s ease, color .15s ease;
    }
    .cf-mini-sel:hover {
        background: var(--spa-surface-tint);
        border-color: var(--spa-primary-dark);
    }
    .cf-mini-sel.has-items {
        background: var(--spa-success);
        border-color: #1f8241;
        color: #fff;
        box-shadow: 0 6px 18px rgba(21, 93, 44, .32);
    }
    .cf-mini-sel.is-hidden {
        opacity: 0;
        pointer-events: none;
        transform: translateY(12px) scale(.92);
    }
    .cf-mini-sel.is-pop {
        transform: scale(1.16);
    }
    .cf-mini-sel-cnt {
        position: absolute;
        top: -5px;
        right: -5px;
        min-width: 19px;
        height: 19px;
        padding: 0 5px;
        border-radius: 999px;
        background: var(--spa-secondary-dark);
        color: #fff;
        border: 1.5px solid #fff;
        font-size: .66rem;
        font-weight: 800;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-variant-numeric: tabular-nums;
    }
    .cf-mini-sel.has-items .cf-mini-sel-cnt {
        background: var(--spa-accent-dark);
    }
    @media (max-width: 991.98px) {
        .cf-mini-sel {
            right: 12px;
            bottom: calc(10px + 44px + var(--cf-kb-gap, 0px));
            width: 38px;
            height: 38px;
            font-size: .96rem;
        }
    }
    @media (max-width: 576px) {
        .cf-mini-sel {
            bottom: calc(max(8px, env(safe-area-inset-bottom)) + 42px + var(--cf-kb-gap, 0px));
        }
    }
    /* Toast temporal de selección (cliente / tratamiento) a la altura del header */
    .cf-toast {
        position: fixed;
        top: calc(var(--cf-vv-top, 0px) + var(--spa-topbar-h) / 2);
        left: calc(var(--spa-sidebar-w) + (100vw - var(--spa-sidebar-w)) / 2);
        right: auto;
        z-index: 1055;
        display: inline-flex;
        align-items: center;
        gap: .42rem;
        max-width: min(360px, calc(100vw - var(--spa-sidebar-w) - 24px));
        max-height: calc(var(--spa-topbar-h) - 8px);
        padding: .34rem .78rem;
        border-radius: 999px;
        background: rgba(46, 28, 51, .95);
        color: #fff;
        font-size: .78rem;
        font-weight: 600;
        line-height: 1.2;
        box-shadow: 0 6px 18px rgba(26, 13, 31, .28);
        border: 1px solid rgba(255, 255, 255, .18);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        pointer-events: none;
        opacity: 0;
        transform: translate(-50%, calc(-50% - 8px));
        transition: opacity .18s ease, transform .18s ease;
    }
    .cf-toast.is-show {
        opacity: 1;
        transform: translate(-50%, -50%);
    }
    .cf-toast i { font-size: .92rem; flex-shrink: 0; }
    .cf-toast.is-ok i { color: #5de08d; }
    .cf-toast.is-client i { color: #f1c6dd; }
    .cf-toast.is-del i { color: #ffb4b4; }
    .cf-toast span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    @media (max-width: 992px) {
        .cf-toast {
            left: 50%;
            max-width: min(320px, calc(100vw - 24px));
            padding: .3rem .7rem;
            font-size: .76rem;
        }
    }
    .cf-sec-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .45rem;
        margin-bottom: .62rem;
        padding-bottom: .42rem;
        border-bottom: 1px solid var(--spa-border-soft);
    }
    .cf-sec-head-left {
        display: flex;
        align-items: center;
        gap: .58rem;
        flex: 1 1 200px;
        min-width: 0;
    }
    .cf-step-num {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--spa-primary-dark), var(--spa-secondary));
        color: #fff;
        font-size: .78rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .cf-sec-head h5 {
        margin: 0;
        font-size: .98rem;
        font-weight: 700;
        color: var(--spa-secondary-dark);
    }
    .cf-sec-head small {
        font-size: .76rem;
        color: var(--spa-muted);
        display: block;
        line-height: 1.2;
    }

    /* ===== Combobox de clientes ===== */
    .cf-client-wrap { position: relative; }
    .cf-search-box {
        position: relative;
        display: flex;
        align-items: center;
    }
    .cf-search-box > i.cf-search-ic {
        position: absolute;
        left: 12px;
        color: var(--spa-muted);
        font-size: .95rem;
        pointer-events: none;
    }
    .cf-search-box input.form-control {
        padding-left: 2.3rem;
        padding-right: 2.1rem;
    }
    .cf-search-clear {
        position: absolute;
        right: 8px;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        border: none;
        background: transparent;
        color: var(--spa-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
    }
    .cf-search-clear:hover {
        background: var(--spa-surface-soft);
        color: var(--spa-secondary-dark);
    }
    .cf-client-dropdown {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        z-index: 1045;
        background: #fff;
        border: 1px solid var(--spa-border);
        border-radius: 11px;
        box-shadow: 0 14px 32px rgba(46, 28, 51, .2);
        overflow: hidden;
    }
    .cf-client-dd-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        padding: .36rem .65rem;
        background: var(--spa-surface-tint);
        border-bottom: 1px solid var(--spa-border-soft);
        font-size: .74rem;
        font-weight: 600;
        color: var(--spa-muted);
    }
    .cf-client-dd-list {
        max-height: min(320px, calc(var(--spa-vvh, 100dvh) - var(--spa-topbar-h) - 86px));
        overflow-y: auto;
        padding: 4px;
    }
    @media (max-width: 576px) {
        .cf-client-dd-list {
            max-height: calc(var(--spa-vvh, 100dvh) - var(--spa-topbar-h) - 74px);
        }
    }
    .cf-client-opt {
        display: flex;
        align-items: center;
        gap: .6rem;
        width: 100%;
        border: none;
        background: transparent;
        text-align: left;
        padding: .5rem .65rem;
        border-radius: 8px;
        cursor: pointer;
        color: var(--spa-text);
        transition: background .12s ease;
    }
    .cf-client-opt:hover,
    .cf-client-opt.is-active {
        background: var(--spa-surface-tint);
    }
    .cf-client-opt.is-selected {
        background: var(--spa-surface-soft);
    }
    .cf-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--spa-primary), var(--spa-secondary));
        color: #fff;
        font-size: .78rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        text-transform: uppercase;
    }
    .cf-client-opt-main { min-width: 0; flex: 1; }
    .cf-client-opt-name {
        font-size: .88rem;
        font-weight: 600;
        color: var(--spa-secondary-dark);
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .cf-client-opt-meta {
        font-size: .75rem;
        color: var(--spa-muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .cf-client-empty {
        padding: .85rem .75rem;
        text-align: center;
        font-size: .82rem;
        color: var(--spa-muted);
    }
    .cf-client-selected {
        display: flex;
        align-items: center;
        gap: .7rem;
        padding: .62rem .8rem;
        border-radius: 11px;
        border: 1.5px solid var(--spa-primary);
        background: linear-gradient(135deg, var(--spa-surface-tint), #fff);
    }
    .cf-client-selected .cf-avatar {
        width: 38px;
        height: 38px;
        font-size: .84rem;
    }
    .cf-client-selected-main { min-width: 0; flex: 1; }
    .cf-client-selected-name {
        font-size: .92rem;
        font-weight: 700;
        color: var(--spa-secondary-dark);
        line-height: 1.25;
    }
    .cf-client-selected-meta {
        font-size: .78rem;
        color: var(--spa-muted);
        display: flex;
        flex-wrap: wrap;
        gap: .25rem .7rem;
    }
    .cf-allergy-note {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .5rem .75rem;
        margin-top: .55rem;
        padding: .58rem .78rem;
        border-radius: 10px;
        background: var(--spa-warning-bg);
        border: 1.5px solid var(--spa-warning);
        color: #6e3d00;
        font-size: .82rem;
        line-height: 1.35;
    }
    .cf-allergy-main {
        display: flex;
        align-items: flex-start;
        gap: .45rem;
        flex: 1 1 220px;
    }

    /* ===== Catálogo y lista de tratamientos ===== */
    .cf-trat-toolbar-wrap {
        position: relative;
        margin-bottom: .5rem;
    }
    .cf-trat-toolbar {
        display: flex;
        align-items: stretch;
        gap: .45rem;
    }
    .cf-trat-toolbar .cf-search-box {
        flex: 1 1 auto;
        min-width: 0;
    }
    .cf-filter-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 0 .82rem;
        border-radius: var(--spa-radius-sm);
        border: 1px solid var(--spa-border);
        background: #fff;
        color: var(--spa-secondary);
        font-size: .83rem;
        font-weight: 600;
        white-space: nowrap;
        flex-shrink: 0;
        cursor: pointer;
        transition: all .14s ease;
    }
    .cf-filter-btn:hover {
        border-color: var(--spa-primary);
        background: var(--spa-surface-tint);
        color: var(--spa-primary-dark);
    }
    .cf-filter-btn.is-open {
        border-color: var(--spa-secondary);
        background: var(--spa-surface-soft);
    }
    .cf-filter-btn.is-filtered {
        background: var(--spa-secondary);
        border-color: var(--spa-secondary);
        color: #fff;
    }
    .cf-filter-btn .cf-filter-lbl {
        max-width: 120px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    /* Resaltado temporal para llamar la atención en un campo requerido */
    @keyframes cfInputAttention {
        0%, 100% {
            border-color: var(--spa-warning);
            box-shadow: 0 0 0 0 rgba(201, 122, 22, .48);
        }
        50% {
            border-color: var(--spa-warning);
            box-shadow: 0 0 0 5px rgba(201, 122, 22, .24);
        }
    }
    .cf-attention {
        border-color: var(--spa-warning) !important;
        background-color: #fffdf5 !important;
        animation: cfInputAttention .75s ease-in-out 3;
    }
    .cf-pill-group.cf-attention {
        padding: .35rem;
        border-radius: 12px;
        border: 1.5px solid var(--spa-warning) !important;
    }
    .cf-guide-anchor { position: relative; }
    @keyframes cfGuideBounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-3px); }
    }
    .cf-guide-tip {
        position: absolute;
        right: 6px;
        bottom: calc(100% + 5px);
        z-index: 1036;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: .2rem .56rem;
        border-radius: 999px;
        background: var(--spa-warning);
        color: #fff;
        font-size: .7rem;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
        box-shadow: 0 4px 12px rgba(122, 66, 0, .28);
        pointer-events: none;
        animation: cfGuideBounce .9s ease-in-out infinite;
    }
    /* Fila de etiqueta de campos en Paso 3 para alinear botón junto a Fecha * */
    .cf-label-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .25rem .4rem;
        min-height: 22px;
        margin-bottom: .35rem;
    }
    .cf-filter-clear {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 .62rem;
        border-radius: var(--spa-radius-sm);
        border: 1px solid var(--spa-secondary);
        background: var(--spa-surface-soft);
        color: var(--spa-secondary-dark);
        font-size: .84rem;
        flex-shrink: 0;
        cursor: pointer;
        transition: all .14s ease;
    }
    .cf-filter-clear:hover {
        background: var(--spa-danger);
        border-color: var(--spa-danger);
        color: #fff;
    }
    .cf-filter-btn .cf-filter-chev {
        font-size: .72rem;
        transition: transform .16s ease;
    }
    .cf-filter-btn.is-open .cf-filter-chev {
        transform: rotate(180deg);
    }
    .cf-filter-panel {
        margin-top: .42rem;
        padding: .58rem .68rem .66rem;
        border-radius: 11px;
        background: #fff;
        border: 1px solid var(--spa-border);
        box-shadow: 0 8px 22px rgba(46, 28, 51, .12);
    }
    .cf-filter-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        margin-bottom: .46rem;
        font-size: .74rem;
        font-weight: 700;
        color: var(--spa-muted);
        text-transform: uppercase;
        letter-spacing: .4px;
    }
    .cf-cat-chips {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .32rem;
    }
    .cf-cat-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: .24rem .58rem;
        border-radius: 999px;
        border: 1px solid var(--spa-border-soft);
        background: #fff;
        color: var(--spa-secondary);
        font-size: .73rem;
        font-weight: 600;
        line-height: 1.2;
        white-space: nowrap;
        cursor: pointer;
        transition: all .14s ease;
    }
    .cf-cat-chip .cf-cat-cnt {
        font-size: .65rem;
        font-weight: 700;
        padding: 0 5px;
        border-radius: 999px;
        background: var(--spa-surface-soft);
        color: var(--spa-secondary);
        font-variant-numeric: tabular-nums;
    }
    .cf-cat-chip:hover {
        border-color: var(--spa-primary);
        background: var(--spa-surface-tint);
    }
    .cf-cat-chip.active {
        background: var(--spa-secondary);
        border-color: var(--spa-secondary);
        color: #fff;
    }
    .cf-cat-chip.active .cf-cat-cnt {
        background: rgba(255, 255, 255, .22);
        color: #fff;
    }
    .cf-cat-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .cf-ver-sel-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: .26rem .64rem;
        border-radius: 999px;
        border: 1px solid var(--spa-primary);
        background: var(--spa-surface-tint);
        color: var(--spa-primary-darker);
        font-size: .74rem;
        font-weight: 700;
        cursor: pointer;
        transition: all .14s ease;
    }
    .cf-ver-sel-btn:hover {
        background: var(--spa-primary-dark);
        border-color: var(--spa-primary-dark);
        color: #fff;
    }
    .cf-ver-sel-btn.has-items {
        background: var(--spa-success-bg);
        border-color: var(--spa-success);
        color: #155d2c;
    }
    .cf-ver-sel-btn.has-items:hover {
        background: var(--spa-success);
        color: #fff;
    }
    .cf-catalog {
        border: 1px solid var(--spa-border-soft);
        border-radius: 11px;
        max-height: 440px;
        overflow-y: auto;
        background: #fcf9fb;
        padding: .32rem;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .3rem;
        align-content: start;
    }
    @media (max-width: 1199.98px) {
        .cf-catalog { grid-template-columns: repeat(2, minmax(0, 1fr)); max-height: 390px; }
    }
    @media (max-width: 576px) {
        .cf-catalog {
            grid-template-columns: minmax(0, 1fr);
            max-height: calc(var(--spa-vvh, 100dvh) - var(--spa-topbar-h) - 74px);
            min-height: 180px;
        }
    }
    .cf-trat-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .45rem;
        border: 1px solid var(--spa-border-soft);
        border-radius: 8px;
        background: #fff;
        padding: .38rem .52rem;
        text-align: left;
        cursor: pointer;
        transition: all .12s ease;
        width: 100%;
    }
    .cf-trat-card:hover {
        border-color: var(--spa-primary);
        background: var(--spa-surface-tint);
    }
    .cf-trat-card.is-picked {
        border-color: var(--spa-primary-dark);
        background: var(--spa-surface-soft);
        box-shadow: inset 3px 0 0 var(--spa-primary-dark);
    }
    .cf-trat-card-main { min-width: 0; flex: 1; }
    .cf-trat-card-name {
        font-size: .79rem;
        font-weight: 600;
        color: var(--spa-secondary-dark);
        line-height: 1.18;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .cf-trat-card-meta {
        font-size: .69rem;
        color: var(--spa-muted);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .3rem;
        margin-top: 1px;
        line-height: 1.15;
    }
    .cf-trat-card-right {
        display: flex;
        align-items: center;
        gap: .32rem;
        flex-shrink: 0;
    }
    .cf-trat-card-price {
        font-size: .78rem;
        font-weight: 700;
        color: var(--spa-primary-darker);
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .cf-trat-card-add {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 21px;
        height: 20px;
        padding: 0 5px;
        border-radius: 999px;
        background: var(--spa-surface-tint);
        border: 1px solid var(--spa-border-soft);
        color: var(--spa-primary-dark);
        font-size: .69rem;
        font-weight: 700;
    }
    .cf-btn-ahora {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: .16rem .52rem;
        flex-shrink: 0;
        border-radius: 999px;
        border: 1px solid var(--spa-primary);
        background: #fff;
        color: var(--spa-primary-darker);
        font-size: .7rem;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
        cursor: pointer;
        transition: all .14s ease;
    }
    .cf-btn-ahora:hover {
        background: var(--spa-primary-dark);
        border-color: var(--spa-primary-dark);
        color: #fff;
    }
    .cf-btn-ahora.is-pulse {
        background: var(--spa-success);
        border-color: var(--spa-success);
        color: #fff;
    }
    .cf-trat-card.is-picked .cf-trat-card-add {
        background: var(--spa-primary-dark);
        border-color: var(--spa-primary-dark);
        color: #fff;
    }
    .cf-catalog-empty {
        grid-column: 1 / -1;
        padding: 1rem;
        text-align: center;
        font-size: .82rem;
        color: var(--spa-muted);
    }

    /* Tratamientos seleccionados */
    .cf-sel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .35rem .6rem;
        margin: .78rem 0 .4rem;
        font-size: .79rem;
        font-weight: 700;
        color: var(--spa-secondary);
        text-transform: uppercase;
        letter-spacing: .4px;
    }
    .cf-sel-title-wrap {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .4rem;
    }
    .cf-sel-total-time {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: .14rem .5rem;
        border-radius: 999px;
        background: var(--spa-surface-soft);
        border: 1px solid var(--spa-border-soft);
        color: var(--spa-secondary-dark);
        font-size: .71rem;
        font-weight: 700;
        text-transform: none;
        letter-spacing: 0;
        font-variant-numeric: tabular-nums;
    }
    .cf-sum-branch {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: .14rem .56rem;
        border-radius: 999px;
        background: #fff;
        border: 1.5px solid var(--spa-border);
        color: var(--spa-secondary-dark);
        font-size: .78rem;
        font-weight: 700;
        line-height: 1.25;
    }
    .cf-sel-list {
        display: flex;
        flex-direction: column;
        gap: .38rem;
    }
    .cf-sel-empty {
        border: 1.5px dashed var(--spa-border);
        border-radius: 10px;
        padding: .68rem .85rem;
        font-size: .81rem;
        color: var(--spa-muted);
        background: var(--spa-surface-tint);
        display: flex;
        align-items: center;
        gap: .5rem;
    }
    .cf-sel-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .6rem;
        padding: .5rem .7rem;
        border-radius: 10px;
        border: 1px solid var(--spa-border-soft);
        background: #fff;
        box-shadow: 0 1px 4px rgba(46, 28, 51, .04);
    }
    .cf-sel-item-main { min-width: 0; flex: 1; }
    .cf-sel-item-name {
        font-size: .85rem;
        font-weight: 700;
        color: var(--spa-secondary-dark);
        line-height: 1.25;
    }
    .cf-sel-item-meta {
        font-size: .74rem;
        color: var(--spa-muted);
        font-variant-numeric: tabular-nums;
    }
    .cf-sel-item-right {
        display: flex;
        align-items: center;
        gap: .5rem;
        flex-shrink: 0;
    }
    .cf-qty {
        display: inline-flex;
        align-items: center;
        border: 1px solid var(--spa-border-soft);
        border-radius: 8px;
        overflow: hidden;
        background: #fff;
    }
    .cf-qty button {
        width: 26px;
        height: 26px;
        border: none;
        background: transparent;
        color: var(--spa-secondary);
        font-weight: 700;
        font-size: .9rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
    }
    .cf-qty button:hover { background: var(--spa-surface-soft); }
    .cf-qty span {
        min-width: 24px;
        text-align: center;
        font-size: .81rem;
        font-weight: 700;
        color: var(--spa-secondary-dark);
        font-variant-numeric: tabular-nums;
    }
    .cf-sel-price {
        min-width: 72px;
        text-align: right;
        font-size: .85rem;
        font-weight: 800;
        color: var(--spa-primary-darker);
        font-variant-numeric: tabular-nums;
    }
    .cf-remove-btn {
        width: 26px;
        height: 26px;
        border-radius: 7px;
        border: 1px solid var(--spa-border-soft);
        background: #fff;
        color: var(--spa-danger);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
    }
    .cf-remove-btn:hover {
        background: #fdecec;
        border-color: var(--spa-danger);
    }

    /* ===== Info strip de Sin cita ===== */
    .cf-walkin-banner {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .6rem 1rem;
        padding: .72rem .9rem;
        border-radius: 11px;
        background: linear-gradient(135deg, #fff8eb, #fff);
        border: 1px solid #e6c993;
        border-left: 4px solid var(--spa-accent);
        margin-bottom: .9rem;
    }
    .cf-walkin-chips {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .4rem .8rem;
        font-size: .82rem;
        color: var(--spa-secondary-dark);
    }
    .cf-walkin-chips span {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-weight: 600;
    }
    .cf-walkin-chips i { color: var(--spa-accent-dark); }
    .cf-walkin-note {
        font-size: .75rem;
        color: var(--spa-muted);
    }

    /* ===== Pills seleccionables: sucursal y estado ===== */
    .cf-pill-group {
        display: flex;
        flex-wrap: wrap;
        gap: .42rem;
    }
    .cf-radio-pill {
        position: relative;
        cursor: pointer;
        margin: 0;
    }
    .cf-radio-pill input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .cf-radio-pill span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: .42rem .8rem;
        border-radius: 999px;
        border: 1.5px solid var(--pill-border, var(--spa-border-soft));
        background: #fff;
        color: var(--pill-text, var(--spa-secondary));
        font-size: .81rem;
        font-weight: 600;
        line-height: 1.2;
        transition: all .14s ease;
        user-select: none;
    }
    .cf-radio-pill:hover span {
        border-color: var(--pill-solid, var(--spa-primary));
        background: var(--pill-bg, var(--spa-surface-tint));
    }
    .cf-radio-pill input:checked + span {
        background: var(--pill-solid, var(--spa-primary-dark));
        border-color: var(--pill-solid, var(--spa-primary-dark));
        color: #fff;
        box-shadow: 0 3px 10px rgba(46, 28, 51, .16);
    }
    .cf-radio-pill input:focus-visible + span {
        outline: 2px solid var(--spa-primary);
        outline-offset: 2px;
    }
    .cf-branch-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        flex-shrink: 0;
        box-shadow: 0 0 0 1px rgba(0, 0, 0, .14);
    }
    .cf-radio-pill input:checked + span .cf-branch-dot {
        box-shadow: 0 0 0 1.5px rgba(255, 255, 255, .85);
    }

    /* ===== Panel lateral sticky (Resumen y acciones) ===== */
    .cf-summary {
        position: sticky;
        top: calc(var(--spa-topbar-h) + .85rem);
        background: #fff;
        border: 1px solid var(--spa-border);
        border-radius: var(--spa-radius);
        box-shadow: 0 8px 26px rgba(46, 28, 51, .12);
        overflow: hidden;
    }
    @media (max-width: 991.98px) {
        .cf-summary { position: static; }
    }
    .cf-summary-head {
        background: linear-gradient(135deg, var(--spa-secondary-dark), var(--spa-secondary) 60%, var(--spa-primary-dark));
        color: #fff;
        padding: .68rem .95rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
    }
    .cf-summary-head h5 {
        margin: 0;
        font-size: .92rem;
        font-weight: 700;
        color: #fff;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .cf-summary-badge {
        font-size: .68rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        background: rgba(255, 255, 255, .18);
        color: #fff;
        text-transform: uppercase;
        letter-spacing: .35px;
        white-space: nowrap;
    }
    .cf-summary-body {
        padding: .78rem .95rem .92rem;
    }
    .cf-sum-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: .6rem;
        font-size: .81rem;
        padding: .3rem 0;
        border-bottom: 1px dashed rgba(164, 133, 152, .32);
    }
    .cf-sum-row:last-of-type { border-bottom: none; }
    .cf-sum-lbl {
        color: var(--spa-muted);
        font-size: .78rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        flex-shrink: 0;
    }
    .cf-sum-val {
        text-align: right;
        font-weight: 600;
        color: var(--spa-secondary-dark);
        word-break: break-word;
    }
    .cf-sum-val.is-empty {
        color: var(--spa-muted);
        font-weight: 400;
        font-style: italic;
    }
    .cf-sum-val-wrap {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: .3rem .42rem;
        text-align: right;
    }
    .cf-sum-fix-btn {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: .14rem .48rem;
        border-radius: 999px;
        border: 1px solid var(--spa-warning);
        background: var(--spa-warning-bg);
        color: #7a4200;
        font-size: .69rem;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
        cursor: pointer;
        transition: all .14s ease;
    }
    .cf-sum-fix-btn:hover {
        background: var(--spa-warning);
        color: #fff;
    }
    .cf-sum-trats {
        margin: .5rem 0;
        padding: .5rem .62rem;
        border-radius: 9px;
        background: var(--spa-surface-tint);
        border: 1px solid var(--spa-border-soft);
    }
    .cf-sum-trats.is-missing {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        background: #fffaf0;
        border: 1.5px dashed var(--spa-warning);
        color: #7a4200;
        font-size: .78rem;
        font-weight: 600;
    }
    @media (min-width: 992px) {
        .cf-summary {
            max-height: calc(100dvh - var(--spa-topbar-h) - 1.25rem);
            display: flex;
            flex-direction: column;
        }
        .cf-summary-head { flex-shrink: 0; }
        .cf-summary-body { overflow-y: auto; scrollbar-width: thin; }
        .cf-sum-trats {
            max-height: 215px;
            overflow-y: auto;
            scrollbar-width: thin;
        }
    }
    .cf-sum-trat-line {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: .5rem;
        font-size: .78rem;
        padding: 2px 0;
        color: var(--spa-secondary-dark);
    }
    .cf-sum-trat-line .st-price {
        font-weight: 700;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .cf-sum-total-box {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: .5rem;
        padding: .75rem 0 .85rem;
        margin-top: .35rem;
        border-top: 2px solid var(--spa-border-soft);
    }
    .cf-sum-total-box .lbl {
        font-size: .76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .4px;
        color: var(--spa-muted);
    }
    .cf-sum-total-box .dur {
        font-size: .78rem;
        color: var(--spa-muted);
        font-weight: 600;
        margin-top: 2px;
        font-variant-numeric: tabular-nums;
    }
    .cf-sum-total-box .val {
        font-size: 1.5rem;
        font-weight: 800;
        color: var(--spa-primary-darker);
        line-height: 1;
        font-variant-numeric: tabular-nums;
    }
    .cf-dup-box {
        display: flex;
        align-items: flex-start;
        gap: .55rem;
        padding: .7rem .8rem;
        border-radius: 10px;
        background: var(--spa-warning-bg);
        border: 1.5px solid var(--spa-warning);
        color: #6e3d00;
        font-size: .8rem;
        margin-bottom: .75rem;
        line-height: 1.35;
    }
    .cf-dup-box input[type="checkbox"] {
        width: 17px;
        height: 17px;
        accent-color: var(--spa-warning);
        margin-top: 2px;
        flex-shrink: 0;
        cursor: pointer;
    }
    .cf-actions {
        display: flex;
        flex-direction: column;
        gap: .5rem;
    }
    .cf-actions .btn {
        width: 100%;
        justify-content: center;
        font-weight: 600;
        padding: .62rem 1rem;
    }
    .cf-field-error {
        font-size: .78rem;
        font-weight: 600;
        color: var(--spa-danger);
        margin-top: .35rem;
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .cf-field-warn {
        font-size: .77rem;
        font-weight: 600;
        color: #8a4b00;
        margin-top: .35rem;
        display: flex;
        align-items: center;
        gap: 4px;
    }
    @media (max-width: 576px) {
        .cf-section { padding: .88rem .9rem; }
        .cf-mode-switch { width: 100%; }
        .cf-mode-tab { flex: 1 1 50%; justify-content: center; font-size: .79rem; padding: .44rem .5rem; }
        .cf-sum-total-box .val { font-size: 1.35rem; }
    }
</style>
@endpush

@section('contenido')
@php
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $estaCobrada = ! empty($citaYaCobrada);
    $esCajero = auth()->user()?->rol === 'cajero';

    // Preservar parámetros contextuales al alternar Agendar / Sin cita
    $paramsBase = array_filter([
        'cliente_id' => old('cliente_id', request('cliente_id', $cita->cliente_id)),
        'cabina_id'  => old('cabina_id', request('cabina_id', $cita->cabina_id)),
    ], fn ($v) => $v !== null && $v !== '');
    $paramsAgendar = array_merge($paramsBase, array_filter([
        'fecha' => request('fecha'),
        'hora'  => request('hora'),
    ], fn ($v) => $v !== null && $v !== ''));
    $paramsSinCita = array_merge($paramsBase, ['sin_cita' => 1]);

    $clientesCatalogo = $clientes->map(fn ($cl) => [
        'id'       => (int) $cl->id,
        'nombre'   => $cl->nombre_completo,
        'telefono' => (string) ($cl->telefono ?? ''),
        'email'    => (string) ($cl->email ?? ''),
        'alergias' => trim((string) ($cl->alergias ?? '')),
    ])->values();

    $tratamientosCatalogo = $tratamientos->map(fn ($t) => [
        'id'           => (int) $t->id,
        'nombre'       => $t->nombre,
        'categoria_id' => $t->categoria_id ? (int) $t->categoria_id : 0,
        'categoria'    => $t->categoria?->nombre ?? 'Sin categoría',
        'cat_color'    => $t->categoria?->color ?? '#a35880',
        'duracion_min' => (int) $t->duracion_min,
        'precio'       => (float) $t->precio,
    ])->values();

    $categoriasChips = $tratamientos
        ->groupBy(fn ($t) => $t->categoria_id ? (int) $t->categoria_id : 0)
        ->map(function ($grupo, $catId) {
            $primero = $grupo->first();
            return [
                'id'     => (int) $catId,
                'nombre' => $primero?->categoria?->nombre ?? 'Sin categoría',
                'color'  => $primero?->categoria?->color ?? '#a35880',
                'total'  => $grupo->count(),
            ];
        })
        ->sortBy(fn ($c) => strtolower($c['nombre']))
        ->values();

    $tratamientosIniciales = old('tratamiento_ids');
    if ($tratamientosIniciales === null) {
        $tratamientosIniciales = old('tratamiento_id')
            ? [(int) old('tratamiento_id')]
            : ($esEdicion ? $cita->servicios->pluck('tratamiento_id')->filter()->map(fn ($id) => (int) $id)->values()->all() : []);
    } else {
        $tratamientosIniciales = collect($tratamientosIniciales)->map(fn ($id) => (int) $id)->filter()->values()->all();
    }

    $clienteIdInicial = old('cliente_id', $cita->cliente_id);
    $cabinaIdRaw = old('cabina_id', $cita->cabina_id);
    $cabinaIdInicial = ($cabinaIdRaw !== null && $cabinaIdRaw !== '')
        ? (string) $cabinaIdRaw
        : '';
    $estadoInicial = (string) old('estado', $cita->estado ?? 'pendiente');
    $fechaVal = old('fecha', $cita->fecha instanceof \Carbon\CarbonInterface ? $cita->fecha->format('Y-m-d') : ($cita->fecha ? \Carbon\Carbon::parse($cita->fecha)->format('Y-m-d') : now()->format('Y-m-d')));
    $horaVal = old('hora_inicio', $cita->hora_inicio ? \Carbon\Carbon::parse($cita->hora_inicio)->format('H:i') : '');

    $estadosMeta = $estaCobrada
        ? [
            'pendiente'  => ['label' => 'Pendiente',  'icon' => 'bi-hourglass-split', 'solid' => '#c97a16', 'bg' => '#ffefd6', 'border' => '#ecc383', 'text' => '#8a4b00'],
            'confirmada' => ['label' => 'Confirmada', 'icon' => 'bi-check-circle',    'solid' => '#2577c4', 'bg' => '#dceeff', 'border' => '#9ec7eb', 'text' => '#13497d'],
            'realizada'  => ['label' => 'Asistido',   'icon' => 'bi-patch-check',     'solid' => '#26994d', 'bg' => '#daf5e3', 'border' => '#9adbb0', 'text' => '#155d2c'],
        ]
        : [
            'pendiente'  => ['label' => 'Pendiente',  'icon' => 'bi-hourglass-split', 'solid' => '#c97a16', 'bg' => '#ffefd6', 'border' => '#ecc383', 'text' => '#8a4b00'],
            'confirmada' => ['label' => 'Confirmada', 'icon' => 'bi-check-circle',    'solid' => '#2577c4', 'bg' => '#dceeff', 'border' => '#9ec7eb', 'text' => '#13497d'],
            'realizada'  => ['label' => 'Asistido',   'icon' => 'bi-patch-check',     'solid' => '#26994d', 'bg' => '#daf5e3', 'border' => '#9adbb0', 'text' => '#155d2c'],
            'cancelada'  => ['label' => 'Cancelada',  'icon' => 'bi-x-circle',        'solid' => '#d63638', 'bg' => '#fde2e2', 'border' => '#eba2a3', 'text' => '#841c1d'],
            'no_show'    => ['label' => 'No asistió', 'icon' => 'bi-person-slash',    'solid' => '#7c3aed', 'bg' => '#ede5ff', 'border' => '#c6b0f5', 'text' => '#4c1d95'],
        ];
    if (! array_key_exists($estadoInicial, $estadosMeta)) {
        $estadoInicial = 'pendiente';
    }

    $cabinasCatalogo = $cabinas->map(fn ($c) => [
        'id'     => (string) $c->id,
        'nombre' => $c->nombre,
        'color'  => $c->color ?: '#a35880',
    ])->values();
@endphp

<div class="cf-topbar">
    <a href="{{ $esEdicion ? route('citas.show', $cita) : route('citas.index') }}" class="cf-back">
        <i class="bi bi-arrow-left"></i> {{ $esEdicion ? 'Volver a la cita #' . $cita->id : 'Volver a la agenda' }}
    </a>

    @if(! $esEdicion)
        <nav class="cf-mode-switch" aria-label="Modo de registro">
            @if(! $esCajero)
                <a href="{{ route('citas.create', $paramsAgendar) }}" class="cf-mode-tab {{ ! $esSinCita ? 'active' : '' }}">
                    <i class="bi bi-calendar-event"></i> Agendar siguiente cita
                </a>
            @endif
            <a href="{{ route('citas.create', $paramsSinCita) }}" class="cf-mode-tab is-walkin {{ $esSinCita ? 'active' : '' }}">
                <i class="bi bi-lightning-charge-fill"></i> Sin cita · Ahora
            </a>
        </nav>
    @endif
</div>

@if($estaCobrada)
    <div class="alert alert-info mb-3">
        <i class="bi bi-lock-fill"></i>
        <div>
            Esta cita ya fue cobrada en la venta
            <a href="{{ route('ventas.show', $citaYaCobrada) }}" class="fw-bold">{{ $citaYaCobrada->numero }}</a>.
            Para proteger el recibo, cliente y tratamientos están bloqueados. Si necesitas cambiarlos, anula primero la venta.
        </div>
    </div>
@endif

<form method="POST" action="{{ $esEdicion ? route('citas.update', $cita) : route('citas.store') }}" id="form-cita" novalidate>
    @csrf
    @if($esEdicion) @method('PUT') @endif
    @if($esSinCita)
        <input type="hidden" name="sin_cita" value="1">
    @endif

    <div class="cf-layout">
        {{-- ================= Columna principal (Pasos) ================= --}}
        <div class="cf-main-col">

            {{-- Paso 1: Cliente --}}
            <section class="cf-section" id="sec-cliente">
                <div class="cf-sec-head">
                    <div class="cf-sec-head-left">
                        <span class="cf-step-num">1</span>
                        <div>
                            <h5>Cliente *</h5>
                            <small>Busca por nombre, teléfono o correo</small>
                        </div>
                    </div>
                    @if(! $estaCobrada)
                        <a href="{{ route('clientes.create', ['volver_a' => 'citas.create']) }}" class="btn btn-spa-primary btn-sm">
                            <i class="bi bi-person-plus"></i> Nuevo cliente
                        </a>
                    @endif
                </div>

                <input type="hidden" name="cliente_id" id="cliente_id" value="{{ $clienteIdInicial }}">

                <div class="cf-client-wrap" id="client-picker">
                    {{-- Estado seleccionado --}}
                    <div id="client-selected-card" class="cf-client-selected d-none">
                        <div class="cf-avatar" id="client-sel-avatar">—</div>
                        <div class="cf-client-selected-main">
                            <div class="cf-client-selected-name" id="client-sel-name">—</div>
                            <div class="cf-client-selected-meta" id="client-sel-meta"></div>
                        </div>
                        @if(! $estaCobrada)
                            <button type="button" class="btn btn-spa-secondary btn-sm" id="btn-cambiar-cliente">
                                <i class="bi bi-arrow-repeat"></i> Cambiar
                            </button>
                        @endif
                    </div>

                    {{-- Buscador desplegable --}}
                    <div id="client-search-area" class="{{ $estaCobrada ? 'd-none' : '' }}">
                        <div class="cf-search-box">
                            <i class="bi bi-search cf-search-ic"></i>
                            <input type="text"
                                   id="cliente-search"
                                   class="form-control"
                                   autocomplete="off"
                                   placeholder="Escribe para buscar cliente..."
                                   role="combobox"
                                   aria-expanded="false"
                                   aria-controls="client-dropdown"
                                   aria-autocomplete="list">
                            <button type="button" class="cf-search-clear d-none" id="btn-clear-client-search" aria-label="Limpiar búsqueda">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <div id="client-dropdown" class="cf-client-dropdown d-none" role="listbox">
                            <div class="cf-client-dd-head">
                                <span id="client-dd-count">Clientes</span>
                            </div>
                            <div class="cf-client-dd-list" id="client-dd-list"></div>
                        </div>
                    </div>

                    {{-- Alerta de alergias si el cliente tiene registradas --}}
                    <div id="client-allergy-note" class="cf-allergy-note d-none">
                        <div class="cf-allergy-main">
                            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                            <div><strong>Alergias / contraindicaciones:</strong> <span id="client-allergy-text"></span></div>
                        </div>
                    </div>

                    <div id="aviso-cliente" class="cf-field-error d-none">
                        <i class="bi bi-exclamation-circle-fill"></i> <span>Debes seleccionar un cliente.</span>
                    </div>
                </div>
            </section>

            {{-- Paso 2: Tratamientos --}}
            <section class="cf-section" id="sec-tratamientos">
                <div class="cf-sec-head">
                    <div class="cf-sec-head-left">
                        <span class="cf-step-num">2</span>
                        <div>
                            <h5>Tratamientos *</h5>
                            <small>{{ $estaCobrada ? 'Bloqueados porque la cita ya fue cobrada' : 'Haz clic para agregar; puedes incluir varios o repetirlos' }}</small>
                        </div>
                    </div>
                    <button type="button" class="cf-ver-sel-btn" id="btn-ver-seleccionados" data-jump="#sec-trat-sel">
                        <i class="bi bi-bag-check"></i> <span id="badge-trat-count">Ver seleccionados (0)</span>
                    </button>
                </div>

                @if(! $estaCobrada)
                    <div class="cf-trat-toolbar-wrap" id="trat-toolbar-wrap">
                        <div class="cf-trat-toolbar">
                            <div class="cf-search-box">
                                <i class="bi bi-search cf-search-ic"></i>
                                <input type="text" id="trat-search" class="form-control" placeholder="Buscar tratamiento por nombre..." autocomplete="off">
                                <button type="button" class="cf-search-clear d-none" id="btn-clear-trat-search" aria-label="Limpiar o cerrar búsqueda" title="Limpiar o cerrar">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                            @if($categoriasChips->count() > 1)
                                <button type="button"
                                        class="cf-filter-btn"
                                        id="btn-toggle-filtros"
                                        aria-expanded="false"
                                        aria-controls="cf-filter-panel">
                                    <i class="bi bi-funnel" id="btn-filtros-icon"></i>
                                    <span class="cf-cat-dot d-none" id="btn-filtros-dot"></span>
                                    <span class="cf-filter-lbl" id="btn-filtros-lbl">Filtros</span>
                                    <i class="bi bi-chevron-down cf-filter-chev"></i>
                                </button>
                                <button type="button"
                                        class="cf-filter-clear d-none"
                                        id="btn-clear-filtro"
                                        title="Quitar filtro de categoría"
                                        aria-label="Quitar filtro de categoría">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            @endif
                        </div>

                        @if($categoriasChips->count() > 1)
                            <div class="cf-filter-panel d-none" id="cf-filter-panel">
                                <div class="cf-filter-panel-head">
                                    <span>Filtrar por categoría</span>
                                </div>
                                <div class="cf-cat-chips" id="trat-cat-chips" role="tablist" aria-label="Filtrar por categoría">
                                    <button type="button" class="cf-cat-chip active" data-cat-id="all" data-cat-name="Filtros" data-cat-color="">
                                        Todos <span class="cf-cat-cnt">{{ $tratamientosCatalogo->count() }}</span>
                                    </button>
                                    @foreach($categoriasChips as $cat)
                                        <button type="button" class="cf-cat-chip" data-cat-id="{{ $cat['id'] }}" data-cat-name="{{ $cat['nombre'] }}" data-cat-color="{{ $cat['color'] }}">
                                            <span class="cf-cat-dot" style="background: {{ $cat['color'] }}"></span>
                                            {{ $cat['nombre'] }}
                                            <span class="cf-cat-cnt">{{ $cat['total'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <div id="trat-catalog" class="cf-catalog"></div>
                @endif

                <div id="sec-trat-sel" class="cf-sel-anchor">
                    <div class="cf-sel-header">
                        <span class="cf-sel-title-wrap">
                            <span>Seleccionados en esta cita</span>
                            <span class="cf-sel-total-time d-none" id="sel-total-time">
                                <i class="bi bi-clock"></i> <span id="sel-total-time-txt">0 min</span>
                            </span>
                        </span>
                        <div class="d-inline-flex align-items-center gap-3 ms-auto">
                            @if(! $estaCobrada)
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" data-jump="#sec-tratamientos" style="font-size:.75rem;font-weight:600;color:var(--spa-primary-dark)">
                                    <i class="bi bi-plus-circle"></i> Ver catálogo
                                </button>
                                <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="btn-vaciar-trats" style="font-size:.75rem;font-weight:600">
                                    <i class="bi bi-trash3"></i> Vaciar
                                </button>
                            @endif
                        </div>
                    </div>
                    <div id="tratamientos-lista" class="cf-sel-list"></div>
                    <div id="tratamientos-inputs"></div>
                    <div id="aviso-tratamientos" class="cf-field-error d-none">
                        <i class="bi bi-exclamation-circle-fill"></i> <span id="aviso-tratamientos-text"></span>
                    </div>
                </div>
            </section>

            {{-- Paso 3: Horario, sucursal y notas --}}
            <section class="cf-section" id="sec-horario">
                <div class="cf-sec-head">
                    <div class="cf-sec-head-left">
                        <span class="cf-step-num">3</span>
                        <div>
                            <h5>{{ $esSinCita ? 'Atención, sucursal y notas' : 'Fecha, hora, sucursal y notas' }}</h5>
                            <small>{{ $esSinCita ? 'La atención se registra con la hora actual del sistema' : 'Define cuándo y dónde se atenderá la cita' }}</small>
                        </div>
                    </div>
                </div>

                @if($esSinCita)
                    <div class="cf-walkin-banner">
                        <div class="cf-walkin-chips">
                            <span><i class="bi bi-calendar-check"></i> Hoy, {{ now()->format('d/m/Y') }}</span>
                            <span><i class="bi bi-clock-fill"></i> Hora actual ({{ now()->format('H:i') }})</span>
                            <span><i class="bi bi-check-circle-fill"></i> Estado: Confirmada</span>
                        </div>
                        <span class="cf-walkin-note">Se guardará con la hora exacta al confirmar.</span>
                    </div>

                    <div class="row g-3">
                        @if(auth()->user()?->rol !== 'profesional')
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="profesional_id">
                                    <i class="bi bi-person-badge text-spa-primary"></i> Atiende (opcional)
                                </label>
                                <select name="profesional_id" id="profesional_id" class="form-select">
                                    <option value="">— Sin asignar —</option>
                                    @foreach($profesionales as $p)
                                        <option value="{{ $p->id }}" {{ (string) old('profesional_id') === (string) $p->id ? 'selected' : '' }}>
                                            {{ $p->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="{{ auth()->user()?->rol !== 'profesional' ? 'col-md-6' : 'col-12' }}">
                            <label class="form-label fw-semibold" for="cabina_id">
                                <i class="bi bi-building text-spa-primary"></i> Sucursal *
                            </label>
                            @if($cabinasCatalogo->count() <= 6)
                                <div class="cf-pill-group" id="sucursal-picker">
                                    @foreach($cabinasCatalogo as $c)
                                        <label class="cf-radio-pill">
                                            <input type="radio" name="cabina_id" value="{{ $c['id'] }}" {{ $cabinaIdInicial === $c['id'] ? 'checked' : '' }}>
                                            <span>
                                                <span class="cf-branch-dot" style="background: {{ $c['color'] }}"></span>
                                                {{ $c['nombre'] }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <select name="cabina_id" id="sucursal-picker" class="form-select">
                                    <option value="">— Selecciona una sucursal —</option>
                                    @foreach($cabinasCatalogo as $c)
                                        <option value="{{ $c['id'] }}" {{ $cabinaIdInicial === $c['id'] ? 'selected' : '' }}>{{ $c['nombre'] }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <div id="aviso-sucursal" class="cf-field-error d-none">
                                <i class="bi bi-exclamation-circle-fill"></i> <span>Debes seleccionar una sucursal.</span>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold" for="notas">Notas (opcional)</label>
                            <textarea name="notas" id="notas" class="form-control" rows="2" placeholder="Preferencias del cliente, observaciones o recordatorios...">{{ old('notas', $cita->notas) }}</textarea>
                        </div>
                    </div>
                @else
                    <div class="row g-2">
                        <div class="col-12 col-xl-8">
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <div class="cf-label-row">
                                        <label class="form-label fw-semibold mb-0" for="fecha_visible">Fecha *</label>
                                        <button type="button" class="cf-btn-ahora" id="btn-fecha-hora-ahora" title="Completa Fecha y Hora inicio con hoy y la hora actual (redondeado a 5 min)">
                                            <i class="bi bi-calendar-check"></i> Usar fecha y hora actual
                                        </button>
                                    </div>
                                    <div class="input-group spa-datepicker"
                                         @if(! $esEdicion) data-min-date="today" @endif
                                         @if(! empty($configAgenda['dias_laborales'])) data-dias-laborales="{{ implode(',', $configAgenda['dias_laborales']) }}" @endif>
                                        <input type="text" id="fecha_visible" class="form-control air-datepicker-input" required readonly placeholder="dd/mm/aaaa"
                                               value="{{ $fechaVal ? \Carbon\Carbon::parse($fechaVal)->format('d/m/Y') : '' }}">
                                        <input type="hidden" name="fecha" id="fecha_iso" value="{{ $fechaVal }}">
                                        <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                                    </div>
                                    <small class="text-spa-muted d-block mt-1" style="font-size:.71rem">
                                        Laborales: {{ implode(', ', array_map('ucfirst', $configAgenda['dias_laborales'] ?? [])) }}
                                    </small>
                                </div>

                                <div class="col-sm-6">
                                    <div class="cf-label-row">
                                        <label class="form-label fw-semibold mb-0" for="hora_inicio">Hora inicio *</label>
                                    </div>
                                    <div class="input-group clockpicker"
                                         @if(empty($configAgenda['sin_horario']) && ! empty($configAgenda['hora_apertura']) && ! empty($configAgenda['hora_cierre']))
                                             data-hora-apertura="{{ $configAgenda['hora_apertura'] }}"
                                             data-hora-cierre="{{ $configAgenda['hora_cierre'] }}"
                                         @endif>
                                        <input type="text" name="hora_inicio" id="hora_inicio" class="form-control clockpicker-input" required readonly
                                               pattern="([01]\d|2[0-3]):[0-5]\d" placeholder="Seleccionar hora"
                                               value="{{ $horaVal }}">
                                        <span class="input-group-text input-group-addon"><i class="bi bi-clock"></i></span>
                                    </div>
                                    <small class="text-spa-muted d-block mt-1" style="font-size:.71rem">
                                        @if(! empty($configAgenda['sin_horario']))
                                            Sin límite de horario
                                        @else
                                            Horario: {{ $configAgenda['hora_apertura'] }}–{{ $configAgenda['hora_cierre'] }}
                                        @endif
                                    </small>
                                    <div id="aviso-horario" class="cf-field-error d-none">
                                        <i class="bi bi-exclamation-circle-fill"></i> <span id="aviso-horario-text"></span>
                                    </div>
                                    <div id="aviso-pasado" class="cf-field-warn d-none">
                                        <i class="bi bi-clock-history"></i> <span id="aviso-pasado-text"></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-xl-4">
                            <div class="cf-label-row">
                                <label class="form-label fw-semibold mb-0" for="sucursal-picker">
                                    <i class="bi bi-building text-spa-primary"></i> Sucursal *
                                </label>
                            </div>
                            @if($cabinasCatalogo->count() <= 6)
                                <div class="cf-pill-group" id="sucursal-picker">
                                    @foreach($cabinasCatalogo as $c)
                                        <label class="cf-radio-pill">
                                            <input type="radio" name="cabina_id" value="{{ $c['id'] }}" {{ $cabinaIdInicial === $c['id'] ? 'checked' : '' }}>
                                            <span>
                                                <span class="cf-branch-dot" style="background: {{ $c['color'] }}"></span>
                                                {{ $c['nombre'] }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <select name="cabina_id" id="sucursal-picker" class="form-select">
                                    <option value="">— Selecciona una sucursal —</option>
                                    @foreach($cabinasCatalogo as $c)
                                        <option value="{{ $c['id'] }}" {{ $cabinaIdInicial === $c['id'] ? 'selected' : '' }}>{{ $c['nombre'] }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <div id="aviso-sucursal" class="cf-field-error d-none">
                                <i class="bi bi-exclamation-circle-fill"></i> <span>Debes seleccionar una sucursal.</span>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Estado *</label>
                            <div class="cf-pill-group">
                                @foreach($estadosMeta as $val => $meta)
                                    <label class="cf-radio-pill" style="--pill-solid:{{ $meta['solid'] }};--pill-bg:{{ $meta['bg'] }};--pill-border:{{ $meta['border'] }};--pill-text:{{ $meta['text'] }}">
                                        <input type="radio" name="estado" value="{{ $val }}" {{ $estadoInicial === $val ? 'checked' : '' }}>
                                        <span><i class="bi {{ $meta['icon'] }}"></i> {{ $meta['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold" for="notas">Notas (opcional)</label>
                            <textarea name="notas" id="notas" class="form-control" rows="2" placeholder="Preferencias del cliente, observaciones o recordatorios...">{{ old('notas', $cita->notas) }}</textarea>
                        </div>
                    </div>
                @endif
            </section>
        </div>

        {{-- ================= Columna lateral (Resumen sticky y acciones) ================= --}}
        <aside class="cf-summary" id="cf-summary" aria-label="Resumen de la cita">
            <div class="cf-summary-head">
                <h5><i class="bi bi-receipt"></i> Resumen</h5>
                <span class="cf-summary-badge">
                    {{ $esEdicion ? 'Cita #' . $cita->id : ($esSinCita ? 'Sin cita' : 'Agenda') }}
                </span>
            </div>

            <div class="cf-summary-body">
                <div class="cf-sum-row">
                    <span class="cf-sum-lbl"><i class="bi bi-person"></i> Cliente</span>
                    <span class="cf-sum-val-wrap">
                        <span class="cf-sum-val is-empty" id="sum-cliente">Sin seleccionar</span>
                        @if(! $estaCobrada)
                            <button type="button" class="cf-sum-fix-btn d-none" id="sum-cliente-fix" data-jump="#sec-cliente" data-highlight="#cliente-search" data-highlight-tip="Elige un cliente aquí">Elegir <i class="bi bi-arrow-right"></i></button>
                        @endif
                    </span>
                </div>
                <div class="cf-sum-row">
                    <span class="cf-sum-lbl"><i class="bi bi-calendar3"></i> Fecha</span>
                    <span class="cf-sum-val-wrap">
                        <span class="cf-sum-val" id="sum-fecha">{{ $esSinCita ? 'Hoy, ' . now()->format('d/m/Y') : '—' }}</span>
                        @if(! $esSinCita)
                            <button type="button" class="cf-sum-fix-btn d-none" id="sum-fecha-fix" data-jump="#sec-horario" data-return-summary="fecha" data-highlight="#fecha_visible" data-highlight-tip="Elige la fecha aquí">Elegir <i class="bi bi-arrow-right"></i></button>
                        @endif
                    </span>
                </div>
                <div class="cf-sum-row">
                    <span class="cf-sum-lbl"><i class="bi bi-clock"></i> Horario</span>
                    <span class="cf-sum-val-wrap">
                        <span class="cf-sum-val" id="sum-horario">{{ $esSinCita ? now()->format('H:i') . ' (ahora)' : '—' }}</span>
                        @if(! $esSinCita)
                            <button type="button" class="cf-sum-fix-btn d-none" id="sum-horario-fix" data-jump="#sec-horario" data-return-summary="horario" data-highlight="#hora_inicio" data-highlight-tip="Elige la hora aquí">Elegir <i class="bi bi-arrow-right"></i></button>
                        @endif
                    </span>
                </div>
                <div class="cf-sum-row">
                    <span class="cf-sum-lbl"><i class="bi bi-building"></i> Sucursal</span>
                    <span class="cf-sum-val-wrap">
                        <span class="cf-sum-val is-empty" id="sum-sucursal">Sin seleccionar</span>
                        <button type="button" class="cf-sum-fix-btn d-none" id="sum-sucursal-fix" data-jump="#sec-horario" data-return-summary="sucursal" data-highlight="#sucursal-picker" data-highlight-tip="Elige una sucursal aquí">Elegir <i class="bi bi-arrow-right"></i></button>
                    </span>
                </div>
                <div class="cf-sum-row">
                    <span class="cf-sum-lbl"><i class="bi bi-flag"></i> Estado</span>
                    <span class="cf-sum-val" id="sum-estado">{{ $esSinCita ? 'Confirmada' : ($estadosMeta[$estadoInicial]['label'] ?? 'Pendiente') }}</span>
                </div>
                @if($esSinCita && auth()->user()?->rol !== 'profesional')
                    <div class="cf-sum-row">
                        <span class="cf-sum-lbl"><i class="bi bi-person-badge"></i> Atiende</span>
                        <span class="cf-sum-val is-empty" id="sum-profesional">Sin asignar</span>
                    </div>
                @endif

                <div class="cf-sum-trats d-none" id="sum-trats-box"></div>

                <div class="cf-sum-total-box">
                    <div>
                        <div class="lbl">Total estimado</div>
                        <div class="dur" id="sum-duracion">0 min · 0 servicios</div>
                    </div>
                    <div class="val" id="sum-total">{{ $sim }} 0.00</div>
                </div>

                @error('duplicado')
                    <label class="cf-dup-box" for="confirmar_duplicado">
                        <input type="checkbox" name="confirmar_duplicado" id="confirmar_duplicado" value="1" {{ old('confirmar_duplicado') ? 'checked' : '' }}>
                        <span>
                            <strong>Posible cita duplicada</strong><br>
                            {{ $message }}
                        </span>
                    </label>
                @enderror

                <div class="cf-actions">
                    @if($esSinCita)
                        <button type="submit" name="cobrar" value="1" class="btn btn-spa-primary">
                            <i class="bi bi-cash-coin"></i> Guardar y cobrar
                        </button>
                        <button type="submit" class="btn btn-spa-dark">
                            <i class="bi bi-check2-circle"></i> Solo registrar atención
                        </button>
                    @elseif(! $esEdicion)
                        <button type="submit" class="btn btn-spa-primary">
                            <i class="bi bi-check2-circle"></i> Agendar siguiente cita
                        </button>
                        <button type="submit" name="cobrar" value="1" class="btn btn-spa-dark">
                            <i class="bi bi-cash-coin"></i> Agendar y cobrar
                        </button>
                    @else
                        <button type="submit" class="btn btn-spa-primary">
                            <i class="bi bi-check2-circle"></i> Guardar cambios
                        </button>
                    @endif
                    <a href="{{ $esEdicion ? route('citas.show', $cita) : route('citas.index') }}" class="btn btn-spa-secondary">
                        Cancelar
                    </a>
                </div>
            </div>
        </aside>
    </div>

    {{-- Navegación flotante única con los pasos clickeables --}}
    <nav class="cf-float-nav" id="cf-float-nav" aria-label="Navegación rápida de pasos">
        <div class="cf-float-steps" role="tablist" aria-label="Ir a paso">
            <button type="button" class="cf-float-step is-active" data-step-idx="0" data-jump="#sec-cliente" title="Ir a paso 1: Cliente">
                <span class="cf-fs-num">1</span><span class="cf-fs-lbl">Cliente</span><span class="cf-fs-dot" aria-hidden="true"></span>
            </button>
            <button type="button" class="cf-float-step" data-step-idx="1" data-jump="#sec-tratamientos" title="Ir a paso 2: Tratamientos">
                <span class="cf-fs-num">2</span><span class="cf-fs-lbl cf-fs-lbl-full">Tratamientos</span><span class="cf-fs-lbl cf-fs-lbl-short">Trat.</span><span class="cf-fs-dot" aria-hidden="true"></span>
            </button>
            <button type="button" class="cf-float-step" data-step-idx="2" data-jump="#sec-horario" title="Ir a paso 3: {{ $esSinCita ? 'Sucursal' : 'Horario' }}">
                <span class="cf-fs-num">3</span><span class="cf-fs-lbl">{{ $esSinCita ? 'Sucursal' : 'Horario' }}</span><span class="cf-fs-dot" aria-hidden="true"></span>
            </button>
            <button type="button" class="cf-float-step d-lg-none" data-step-idx="3" data-jump="#cf-summary" title="Ir a paso 4: Cobrar">
                <span class="cf-fs-num">4</span><span class="cf-fs-lbl">Cobrar</span>
            </button>
        </div>
    </nav>

    {{-- Mini flotante discreto con el número de tratamientos seleccionados --}}
    <button type="button" class="cf-mini-sel" id="cf-mini-sel" data-jump="#sec-trat-sel" title="Ir a seleccionados en esta cita (0)" aria-label="Ir a seleccionados en esta cita (0)">
        <i class="bi bi-bag-check"></i>
        <span class="cf-mini-sel-cnt" id="cf-mini-sel-cnt">0</span>
    </button>

    {{-- Toast temporal al seleccionar cliente o tratamiento --}}
    <div class="cf-toast" id="cf-toast" role="status" aria-live="polite" aria-atomic="true">
        <i class="bi bi-check-circle-fill" id="cf-toast-icon"></i>
        <span id="cf-toast-text"></span>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    'use strict';

    const CLIENTES = @json($clientesCatalogo);
    const TRATAMIENTOS = @json($tratamientosCatalogo);
    const CABINAS = @json($cabinasCatalogo);
    const ESTADOS_LABEL = @json(collect($estadosMeta)->map(fn ($m) => $m['label']));
    const SIM = @json($sim);
    const CONFIG_AGENDA = @json($configAgenda);
    const CITA_COBRADA = @json($estaCobrada);
    const ES_EDICION = @json($esEdicion);
    const ES_SIN_CITA = @json($esSinCita);
    const HOY_ISO = @json(now()->format('Y-m-d'));
    const HORA_AHORA_MIN = @json(now()->hour * 60 + now()->minute);
    const FECHA_SIN_CITA_TXT = @json('Hoy, ' . now()->format('d/m/Y'));
    const HORA_SIN_CITA = @json(now()->format('H:i'));

    const CLIENTES_MAP = new Map(CLIENTES.map(c => [String(c.id), c]));
    const TRAT_MAP = new Map(TRATAMIENTOS.map(t => [Number(t.id), t]));
    const CABINAS_MAP = new Map(CABINAS.map(c => [String(c.id), c]));

    // Normalizar texto (sin tildes, minúsculas) para búsquedas rápidas
    function norm(str) {
        return String(str || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function iniciales(nombre) {
        const parts = String(nombre || '').trim().split(/\s+/).filter(Boolean);
        if (parts.length === 0) return '?';
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }

    function horaAMinutos(hhmm) {
        if (!hhmm || !/^\d{2}:\d{2}$/.test(hhmm)) return null;
        const [h, m] = hhmm.split(':').map(Number);
        return h * 60 + m;
    }

    function minutosAHora(min) {
        const mod = ((min % 1440) + 1440) % 1440;
        return `${String(Math.floor(mod / 60)).padStart(2, '0')}:${String(mod % 60).padStart(2, '0')}`;
    }

    function formatearDuracion(totalMin) {
        const mins = Math.max(0, Math.round(Number(totalMin) || 0));
        if (mins < 60) return `${mins} min`;
        const h = Math.floor(mins / 60);
        const m = mins % 60;
        return m > 0 ? `${h} h ${m} min` : `${h} h`;
    }

    function formatearFechaCorta(iso) {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '—';
        const [y, m, d] = iso.split('-').map(Number);
        const dt = new Date(y, m - 1, d);
        const dias = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
        const pref = iso === HOY_ISO ? 'Hoy · ' : `${dias[dt.getDay()]} `;
        return `${pref}${String(d).padStart(2, '0')}/${String(m).padStart(2, '0')}/${y}`;
    }

    // ===== Estado en memoria =====
    const rawIniciales = @json($tratamientosIniciales).map(Number).filter(id => TRAT_MAP.has(id));
    const tratOrden = [];
    const tratCant = new Map();
    rawIniciales.forEach(id => {
        if (!tratCant.has(id)) tratOrden.push(id);
        tratCant.set(id, (tratCant.get(id) || 0) + 1);
    });

    let catActiva = 'all';
    let clientActiveIdx = -1;
    let clientMatches = [];

    // ===== Elementos DOM =====
    const form = document.getElementById('form-cita');
    const clienteIdInput = document.getElementById('cliente_id');
    const clientSelectedCard = document.getElementById('client-selected-card');
    const clientSearchArea = document.getElementById('client-search-area');
    const clientSearchInput = document.getElementById('cliente-search');
    const btnClearClientSearch = document.getElementById('btn-clear-client-search');
    const btnCambiarCliente = document.getElementById('btn-cambiar-cliente');
    const clientDropdown = document.getElementById('client-dropdown');
    const clientDdList = document.getElementById('client-dd-list');
    const clientDdCount = document.getElementById('client-dd-count');
    const allergyNote = document.getElementById('client-allergy-note');
    const allergyText = document.getElementById('client-allergy-text');
    const avisoCliente = document.getElementById('aviso-cliente');

    const tratSearchInput = document.getElementById('trat-search');
    const btnClearTratSearch = document.getElementById('btn-clear-trat-search');
    const tratCatalogEl = document.getElementById('trat-catalog');
    const tratListaEl = document.getElementById('tratamientos-lista');
    const tratInputsEl = document.getElementById('tratamientos-inputs');
    const badgeTratCount = document.getElementById('badge-trat-count');
    const btnVaciarTrats = document.getElementById('btn-vaciar-trats');
    const avisoTrat = document.getElementById('aviso-tratamientos');
    const avisoTratText = document.getElementById('aviso-tratamientos-text');

    const HAY_CABINAS = CABINAS.length > 0;
    const fechaIsoInput = document.getElementById('fecha_iso');
    const fechaVisibleInput = document.getElementById('fecha_visible');
    const horaInicioInput = document.getElementById('hora_inicio');
    const btnFechaHoraAhora = document.getElementById('btn-fecha-hora-ahora');
    const profSelect = document.getElementById('profesional_id');
    const avisoSucursal = document.getElementById('aviso-sucursal');
    const avisoHorario = document.getElementById('aviso-horario');
    const avisoHorarioText = document.getElementById('aviso-horario-text');
    const avisoPasado = document.getElementById('aviso-pasado');
    const avisoPasadoText = document.getElementById('aviso-pasado-text');
    const secCliente = document.getElementById('sec-cliente');
    const secTratamientos = document.getElementById('sec-tratamientos');
    const secHorario = document.getElementById('sec-horario');
    const btnVerSel = document.getElementById('btn-ver-seleccionados');
    const selTotalTime = document.getElementById('sel-total-time');
    const selTotalTimeTxt = document.getElementById('sel-total-time-txt');
    const miniSelBtn = document.getElementById('cf-mini-sel');
    const miniSelCnt = document.getElementById('cf-mini-sel-cnt');
    const toastEl = document.getElementById('cf-toast');
    const toastIcon = document.getElementById('cf-toast-icon');
    const toastText = document.getElementById('cf-toast-text');
    let toastTimer = null;
    let volverAResumen = null;

    function mostrarToast(texto, tipo = 'ok') {
        if (!toastEl || !toastText) return;
        toastEl.classList.remove('is-ok', 'is-client', 'is-del');
        if (tipo === 'client') {
            toastEl.classList.add('is-client');
            if (toastIcon) toastIcon.className = 'bi bi-person-check-fill';
        } else if (tipo === 'del') {
            toastEl.classList.add('is-del');
            if (toastIcon) toastIcon.className = 'bi bi-dash-circle-fill';
        } else {
            toastEl.classList.add('is-ok');
            if (toastIcon) toastIcon.className = 'bi bi-check-circle-fill';
        }
        toastText.textContent = texto;
        toastEl.classList.add('is-show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toastEl.classList.remove('is-show');
        }, 2400);
    }

    function regresarAResumenSiAplica(campo) {
        if (volverAResumen !== campo) return;
        volverAResumen = null;
        if (!secSummary) return;
        setTimeout(() => scrollAlTope(secSummary), 320);
    }

    function resaltarInput(target, mensaje = '') {
        const el = typeof target === 'string' ? document.querySelector(target) : target;
        if (!el) return;
        const anchor = el.closest('.cf-search-box, .spa-datepicker, .clockpicker') || el;
        const prevTip = anchor.querySelector('.cf-guide-tip');
        if (prevTip) prevTip.remove();

        el.classList.remove('cf-attention');
        void el.offsetWidth;
        el.classList.add('cf-attention');

        let tipEl = null;
        if (mensaje) {
            anchor.classList.add('cf-guide-anchor');
            tipEl = document.createElement('span');
            tipEl.className = 'cf-guide-tip';
            tipEl.innerHTML = `<i class="bi bi-arrow-down-circle-fill"></i> `;
            tipEl.appendChild(document.createTextNode(mensaje));
            anchor.appendChild(tipEl);
        }

        const limpiar = () => {
            el.classList.remove('cf-attention');
            if (tipEl && tipEl.parentNode) tipEl.remove();
        };
        el.addEventListener('focus', limpiar, { once: true });
        el.addEventListener('input', limpiar, { once: true });
        el.addEventListener('click', limpiar, { once: true });
        el.addEventListener('change', limpiar, { once: true });
        setTimeout(limpiar, 3200);
    }

    // Desplaza suavemente un bloque al tope justo debajo del topbar fijo
    function scrollAlTope(target) {
        const el = typeof target === 'string' ? document.querySelector(target) : target;
        if (!el) return;
        const topbar = document.querySelector('.spa-topbar');
        const offset = (topbar ? topbar.getBoundingClientRect().height : 50) + 8;
        const y = el.getBoundingClientRect().top + window.scrollY - offset;
        window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
    }

    // Posiciona el input de búsqueda en el tope y reajusta cuando el teclado virtual termina de abrirse
    function scrollInputAlTope(wrap, inputEl) {
        if (!wrap) return;
        scrollAlTope(wrap);
        setTimeout(() => {
            if (inputEl && document.activeElement === inputEl) {
                scrollAlTope(wrap);
            }
        }, 280);
    }

    if (window.visualViewport) {
        const syncKbGap = () => {
            const vv = window.visualViewport;
            const kbGap = Math.max(0, Math.round(window.innerHeight - vv.height - vv.offsetTop));
            const vvTop = Math.max(0, Math.round(vv.offsetTop));
            document.documentElement.style.setProperty('--cf-kb-gap', `${kbGap}px`);
            document.documentElement.style.setProperty('--cf-vv-top', `${vvTop}px`);
        };
        window.visualViewport.addEventListener('resize', () => {
            syncKbGap();
            const ae = document.activeElement;
            if (ae === clientSearchInput && clientSearchArea) {
                scrollAlTope(clientSearchArea);
            } else if (ae === tratSearchInput && tratToolbarWrap) {
                scrollAlTope(tratToolbarWrap);
            }
        });
        window.visualViewport.addEventListener('scroll', syncKbGap, { passive: true });
        syncKbGap();
    }

    document.querySelectorAll('[data-jump]').forEach(btn => {
        btn.addEventListener('click', () => {
            if (btn.dataset.returnSummary) {
                volverAResumen = btn.dataset.returnSummary;
            } else {
                volverAResumen = null;
            }
            scrollAlTope(btn.dataset.jump);
            if (btn.dataset.highlight) {
                setTimeout(() => resaltarInput(btn.dataset.highlight, btn.dataset.highlightTip || ''), 180);
            }
        });
    });

    // ===== Barra flotante adaptativa =====
    const floatNav = document.getElementById('cf-float-nav');
    const floatStepBtns = Array.from(document.querySelectorAll('#cf-float-nav .cf-float-step'));
    const secSummary = document.getElementById('cf-summary');

    let floatRaf = null;

    function obtenerPasosActivos() {
        const pasos = [
            { el: secCliente, short: 'Cliente' },
            { el: secTratamientos, short: 'Tratamientos' },
            { el: secHorario, short: ES_SIN_CITA ? 'Sucursal' : 'Horario' },
        ];
        // En escritorio (>= 992px), el resumen ya está visible al lado
        if (window.innerWidth < 992 && secSummary) {
            pasos.push({ el: secSummary, short: 'Cobrar' });
        }
        return pasos.filter(p => p.el);
    }

    function pickerAbierto() {
        if (document.querySelector('.air-datepicker.-active-')) return true;
        return Array.from(document.querySelectorAll('.clockpicker-popover'))
            .some(cp => window.getComputedStyle(cp).display !== 'none');
    }

    function actualizarEstadosPasos() {
        if (floatStepBtns.length === 0) return;
        const okCliente = CITA_COBRADA || Boolean(clienteIdInput && clienteIdInput.value);
        const info = totalesTratamientos();
        const okTrat = CITA_COBRADA || info.cantidad > 0;
        const okCabina = !HAY_CABINAS || Boolean(obtenerCabinaSeleccionada());
        let okHorario = true;
        if (!ES_SIN_CITA) {
            const fechaOk = Boolean(fechaIsoInput && fechaIsoInput.value);
            const iniMin = horaInicioInput ? horaAMinutos(horaInicioInput.value) : null;
            okHorario = fechaOk && iniMin !== null && !esHorarioFueraDeRango(iniMin, info.duracion || 30);
        }
        const completados = [okCliente, okTrat, okCabina && okHorario, false];
        floatStepBtns.forEach((btn, idx) => {
            btn.classList.toggle('is-done', Boolean(completados[idx]));
        });
    }

    function actualizarFloatNav() {
        if (!floatNav) return;
        const ocultar = pickerAbierto();
        floatNav.classList.toggle('is-hidden', ocultar);
        if (miniSelBtn) miniSelBtn.classList.toggle('is-hidden', ocultar);
        if (ocultar) return;

        actualizarEstadosPasos();

        const pasos = obtenerPasosActivos();
        if (pasos.length === 0) return;

        const topbar = document.querySelector('.spa-topbar');
        const offset = (topbar ? topbar.getBoundingClientRect().height : 50) + 12;
        const lineaRef = window.scrollY + offset + Math.min(110, window.innerHeight * 0.2);
        const cercaDelFondo = (window.scrollY + window.innerHeight) >= (document.documentElement.scrollHeight - 28);

        let idxActual = 0;
        if (cercaDelFondo) {
            idxActual = pasos.length - 1;
        } else {
            for (let i = 0; i < pasos.length; i++) {
                const topEl = pasos[i].el.getBoundingClientRect().top + window.scrollY;
                if (topEl <= lineaRef) {
                    idxActual = i;
                }
            }
        }

        floatStepBtns.forEach((btn, idx) => {
            const activo = idx === idxActual;
            btn.classList.toggle('is-active', activo);
            btn.setAttribute('aria-selected', activo ? 'true' : 'false');
        });
    }

    function programarFloatNav() {
        if (floatRaf) return;
        floatRaf = requestAnimationFrame(() => {
            floatRaf = null;
            actualizarFloatNav();
        });
    }
    window.addEventListener('scroll', programarFloatNav, { passive: true });
    window.addEventListener('resize', programarFloatNav, { passive: true });
    document.addEventListener('focusin', programarFloatNav);
    document.addEventListener('focusout', () => setTimeout(programarFloatNav, 140));
    document.addEventListener('click', () => {
        setTimeout(programarFloatNav, 80);
        setTimeout(programarFloatNav, 260);
    });
    document.addEventListener('touchend', () => {
        setTimeout(programarFloatNav, 260);
    }, { passive: true });
    document.addEventListener('keyup', e => {
        if (e.key === 'Escape') setTimeout(programarFloatNav, 40);
    });
    if (window.jQuery) {
        window.jQuery('.clockpicker').on('clockpicker.afterShow clockpicker.afterHide clockpicker.afterDone', () => {
            programarFloatNav();
            setTimeout(programarFloatNav, 60);
        });
    }

    // ===== Cliente =====
    function renderizarClienteSeleccionado() {
        const id = String(clienteIdInput.value || '');
        const c = CLIENTES_MAP.get(id);

        if (c) {
            document.getElementById('client-sel-avatar').textContent = iniciales(c.nombre);
            document.getElementById('client-sel-name').textContent = c.nombre;
            const meta = document.getElementById('client-sel-meta');
            meta.innerHTML = '';
            if (c.telefono) {
                const sp = document.createElement('span');
                sp.innerHTML = '<i class="bi bi-telephone"></i> ';
                sp.appendChild(document.createTextNode(c.telefono));
                meta.appendChild(sp);
            }
            if (c.email) {
                const sp = document.createElement('span');
                sp.innerHTML = '<i class="bi bi-envelope"></i> ';
                sp.appendChild(document.createTextNode(c.email));
                meta.appendChild(sp);
            }
            if (!c.telefono && !c.email) {
                const sp = document.createElement('span');
                sp.textContent = 'Sin teléfono ni correo registrado';
                meta.appendChild(sp);
            }

            clientSelectedCard.classList.remove('d-none');
            clientSearchArea.classList.add('d-none');
            clientDropdown.classList.add('d-none');
            avisoCliente.classList.add('d-none');

            if (c.alergias) {
                allergyText.textContent = c.alergias;
                allergyNote.classList.remove('d-none');
            } else {
                allergyNote.classList.add('d-none');
            }
        } else {
            clientSelectedCard.classList.add('d-none');
            if (!CITA_COBRADA) clientSearchArea.classList.remove('d-none');
            allergyNote.classList.add('d-none');
        }
        actualizarResumen();
    }

    function filtrarClientes(query) {
        const q = norm(query);
        if (!q) return CLIENTES.slice(0, 40);
        return CLIENTES.filter(c =>
            norm(c.nombre).includes(q) ||
            norm(c.telefono).includes(q) ||
            norm(c.email).includes(q)
        ).slice(0, 40);
    }

    function renderizarDropdownClientes() {
        if (!clientDropdown || !clientDdList || !clientSearchInput) return;
        const query = clientSearchInput.value;
        clientMatches = filtrarClientes(query);
        clientActiveIdx = clientMatches.length > 0 ? 0 : -1;
        clientDdList.innerHTML = '';

        if (clientDdCount) {
            clientDdCount.textContent = clientMatches.length === 1
                ? '1 cliente'
                : `${clientMatches.length} clientes`;
        }

        if (clientMatches.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'cf-client-empty';
            empty.textContent = `No se encontraron clientes para "${query}".`;
            clientDdList.appendChild(empty);
        } else {
            const currentId = String(clienteIdInput.value || '');
            clientMatches.forEach((c, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'cf-client-opt' + (idx === clientActiveIdx ? ' is-active' : '') + (String(c.id) === currentId ? ' is-selected' : '');
                btn.setAttribute('role', 'option');
                btn.dataset.idx = String(idx);

                const av = document.createElement('div');
                av.className = 'cf-avatar';
                av.textContent = iniciales(c.nombre);

                const main = document.createElement('div');
                main.className = 'cf-client-opt-main';

                const nm = document.createElement('div');
                nm.className = 'cf-client-opt-name';
                nm.textContent = c.nombre;

                const mt = document.createElement('div');
                mt.className = 'cf-client-opt-meta';
                mt.textContent = [c.telefono, c.email].filter(Boolean).join(' · ') || 'Sin datos de contacto';

                main.appendChild(nm);
                main.appendChild(mt);
                btn.appendChild(av);
                btn.appendChild(main);

                btn.addEventListener('mousedown', e => {
                    e.preventDefault();
                    seleccionarCliente(c.id);
                });
                clientDdList.appendChild(btn);
            });
        }

        clientDropdown.classList.remove('d-none');
        clientSearchInput.setAttribute('aria-expanded', 'true');
        if (btnClearClientSearch) {
            btnClearClientSearch.classList.remove('d-none');
        }
    }

    function cerrarDropdownClientes() {
        if (!clientDropdown) return;
        clientDropdown.classList.add('d-none');
        if (clientSearchInput) {
            clientSearchInput.setAttribute('aria-expanded', 'false');
        }
        if (btnClearClientSearch && clientSearchInput && !clientSearchInput.value) {
            btnClearClientSearch.classList.add('d-none');
        }
    }

    function seleccionarCliente(id) {
        clienteIdInput.value = String(id);
        if (clientSearchInput) clientSearchInput.value = '';
        if (btnClearClientSearch) btnClearClientSearch.classList.add('d-none');
        cerrarDropdownClientes();
        renderizarClienteSeleccionado();

        const cliente = CLIENTES_MAP.get(String(id));
        if (cliente) {
            mostrarToast(`Cliente: ${cliente.nombre}`, 'client');
        }

        // Mostrar siempre desde la tarjeta "1 Cliente" (tenga o no alergias/contraindicaciones)
        // y no regresar automáticamente a Resumen para poder revisar posibles alergias.
        volverAResumen = null;
        scrollAlTope(secCliente);
    }

    if (clientSearchInput) {
        clientSearchInput.addEventListener('focus', () => {
            renderizarDropdownClientes();
            scrollInputAlTope(clientSearchArea, clientSearchInput);
        });
        clientSearchInput.addEventListener('click', () => {
            scrollInputAlTope(clientSearchArea, clientSearchInput);
        });
        clientSearchInput.addEventListener('input', () => {
            btnClearClientSearch.classList.toggle('d-none', false);
            renderizarDropdownClientes();
        });
        clientSearchInput.addEventListener('keydown', e => {
            if (clientDropdown.classList.contains('d-none')) {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    renderizarDropdownClientes();
                }
                return;
            }
            const items = clientDropdown.querySelectorAll('.cf-client-opt');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (items.length === 0) return;
                clientActiveIdx = (clientActiveIdx + 1) % items.length;
                items.forEach((el, i) => el.classList.toggle('is-active', i === clientActiveIdx));
                items[clientActiveIdx].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (items.length === 0) return;
                clientActiveIdx = (clientActiveIdx - 1 + items.length) % items.length;
                items.forEach((el, i) => el.classList.toggle('is-active', i === clientActiveIdx));
                items[clientActiveIdx].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (clientActiveIdx >= 0 && clientMatches[clientActiveIdx]) {
                    seleccionarCliente(clientMatches[clientActiveIdx].id);
                }
            } else if (e.key === 'Escape') {
                cerrarDropdownClientes();
            }
        });
        clientSearchInput.addEventListener('blur', () => {
            setTimeout(cerrarDropdownClientes, 120);
        });
    }

    if (btnClearClientSearch) {
        btnClearClientSearch.addEventListener('mousedown', e => {
            e.preventDefault();
            if (clientSearchInput.value) {
                clientSearchInput.value = '';
                clientSearchInput.focus();
                renderizarDropdownClientes();
            } else {
                cerrarDropdownClientes();
                clientSearchInput.blur();
            }
        });
    }

    if (btnCambiarCliente) {
        btnCambiarCliente.addEventListener('click', () => {
            clienteIdInput.value = '';
            renderizarClienteSeleccionado();
            if (clientSearchInput) {
                clientSearchInput.focus();
                renderizarDropdownClientes();
            }
        });
    }

    // ===== Tratamientos =====
    function totalesTratamientos() {
        let cantidad = 0;
        let duracion = 0;
        let total = 0;
        tratOrden.forEach(id => {
            const qty = tratCant.get(id) || 0;
            const t = TRAT_MAP.get(id);
            if (!t || qty <= 0) return;
            cantidad += qty;
            duracion += t.duracion_min * qty;
            total += t.precio * qty;
        });
        return {
            cantidad,
            duracion,
            total: Math.round(total * 100) / 100,
        };
    }

    function cambiarCantidadTrat(id, delta) {
        const numId = Number(id);
        const t = TRAT_MAP.get(numId);
        if (!t) return;
        const actual = tratCant.get(numId) || 0;
        const nueva = actual + delta;
        if (nueva <= 0) {
            tratCant.delete(numId);
            const idx = tratOrden.indexOf(numId);
            if (idx !== -1) tratOrden.splice(idx, 1);
            if (actual > 0) {
                mostrarToast(`Quitado: ${t.nombre}`, 'del');
            }
        } else {
            if (!tratCant.has(numId)) tratOrden.push(numId);
            tratCant.set(numId, nueva);
            if (delta > 0) {
                mostrarToast(nueva > 1 ? `×${nueva} ${t.nombre}` : `Agregado: ${t.nombre}`, 'ok');
                if (miniSelBtn) {
                    miniSelBtn.classList.add('is-pop');
                    setTimeout(() => miniSelBtn.classList.remove('is-pop'), 180);
                }
            }
        }
        renderizarCatalogoTrat();
        renderizarTratSeleccionados();
        validarHorarioEnVivo();
    }

    function renderizarCatalogoTrat() {
        if (!tratCatalogEl) return;
        const q = norm(tratSearchInput ? tratSearchInput.value : '');
        const filtrados = TRATAMIENTOS.filter(t => {
            if (catActiva !== 'all' && String(t.categoria_id) !== catActiva) return false;
            if (!q) return true;
            return norm(t.nombre).includes(q) || norm(t.categoria).includes(q);
        });

        tratCatalogEl.innerHTML = '';
        if (filtrados.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'cf-catalog-empty';
            empty.textContent = 'No hay tratamientos que coincidan con el filtro.';
            tratCatalogEl.appendChild(empty);
            return;
        }

        filtrados.forEach(t => {
            const qty = tratCant.get(t.id) || 0;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'cf-trat-card' + (qty > 0 ? ' is-picked' : '');

            const main = document.createElement('div');
            main.className = 'cf-trat-card-main';

            const name = document.createElement('div');
            name.className = 'cf-trat-card-name';
            name.textContent = t.nombre;

            const meta = document.createElement('div');
            meta.className = 'cf-trat-card-meta';
            const dur = document.createElement('span');
            dur.innerHTML = '<i class="bi bi-clock"></i> ';
            dur.appendChild(document.createTextNode(formatearDuracion(t.duracion_min)));
            meta.appendChild(dur);

            const cat = document.createElement('span');
            cat.style.display = 'inline-flex';
            cat.style.alignItems = 'center';
            cat.style.gap = '4px';
            const dot = document.createElement('span');
            dot.className = 'cf-cat-dot';
            dot.style.background = t.cat_color;
            cat.appendChild(dot);
            cat.appendChild(document.createTextNode(t.categoria));
            meta.appendChild(cat);

            main.appendChild(name);
            main.appendChild(meta);

            const right = document.createElement('div');
            right.className = 'cf-trat-card-right';

            const price = document.createElement('div');
            price.className = 'cf-trat-card-price';
            price.textContent = `${SIM} ${t.precio.toFixed(2)}`;

            const add = document.createElement('span');
            add.className = 'cf-trat-card-add';
            add.textContent = qty > 0 ? `×${qty} +` : '+';

            right.appendChild(price);
            right.appendChild(add);

            btn.appendChild(main);
            btn.appendChild(right);
            btn.addEventListener('click', () => {
                if (tratSearchInput && tratSearchInput.value) {
                    tratSearchInput.value = '';
                    actualizarVisibilidadClearTrat();
                }
                cambiarCantidadTrat(t.id, 1);
            });
            tratCatalogEl.appendChild(btn);
        });
    }

    function renderizarTratSeleccionados() {
        tratListaEl.innerHTML = '';
        tratInputsEl.innerHTML = '';

        const info = totalesTratamientos();
        if (badgeTratCount) {
            badgeTratCount.textContent = `Ver seleccionados (${info.cantidad})`;
        }
        if (btnVerSel) {
            btnVerSel.classList.toggle('has-items', info.cantidad > 0);
        }
        if (selTotalTime && selTotalTimeTxt) {
            selTotalTime.classList.toggle('d-none', info.cantidad === 0);
            selTotalTimeTxt.textContent = formatearDuracion(info.duracion);
        }
        if (miniSelCnt) {
            miniSelCnt.textContent = String(info.cantidad);
        }
        if (miniSelBtn) {
            miniSelBtn.classList.toggle('has-items', info.cantidad > 0);
            const lbl = `Ir a seleccionados en esta cita (${info.cantidad})`;
            miniSelBtn.setAttribute('title', lbl);
            miniSelBtn.setAttribute('aria-label', lbl);
        }
        if (btnVaciarTrats) {
            btnVaciarTrats.classList.toggle('d-none', info.cantidad === 0);
        }

        if (info.cantidad === 0) {
            const empty = document.createElement('div');
            empty.className = 'cf-sel-empty';
            empty.innerHTML = '<i class="bi bi-hand-index-thumb"></i> <span>Aún no agregaste tratamientos. Haz clic en cualquiera del catálogo de arriba.</span>';
            tratListaEl.appendChild(empty);
            return;
        }

        tratOrden.forEach(id => {
            const qty = tratCant.get(id) || 0;
            const t = TRAT_MAP.get(id);
            if (!t || qty <= 0) return;

            if (!CITA_COBRADA) {
                for (let i = 0; i < qty; i++) {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'tratamiento_ids[]';
                    inp.value = String(t.id);
                    tratInputsEl.appendChild(inp);
                }
            }

            const row = document.createElement('div');
            row.className = 'cf-sel-item';

            const main = document.createElement('div');
            main.className = 'cf-sel-item-main';

            const name = document.createElement('div');
            name.className = 'cf-sel-item-name';
            name.textContent = t.nombre;

            const meta = document.createElement('div');
            meta.className = 'cf-sel-item-meta';
            meta.textContent = `${formatearDuracion(t.duracion_min * qty)}${qty > 1 ? ` (${qty} × ${formatearDuracion(t.duracion_min)})` : ''} · ${SIM} ${t.precio.toFixed(2)} c/u`;

            main.appendChild(name);
            main.appendChild(meta);

            const right = document.createElement('div');
            right.className = 'cf-sel-item-right';

            if (!CITA_COBRADA) {
                const qtyBox = document.createElement('div');
                qtyBox.className = 'cf-qty';

                const btnMenos = document.createElement('button');
                btnMenos.type = 'button';
                btnMenos.setAttribute('aria-label', 'Reducir cantidad');
                btnMenos.textContent = '−';
                btnMenos.addEventListener('click', () => cambiarCantidadTrat(t.id, -1));

                const qtyVal = document.createElement('span');
                qtyVal.textContent = String(qty);

                const btnMas = document.createElement('button');
                btnMas.type = 'button';
                btnMas.setAttribute('aria-label', 'Aumentar cantidad');
                btnMas.textContent = '+';
                btnMas.addEventListener('click', () => cambiarCantidadTrat(t.id, 1));

                qtyBox.appendChild(btnMenos);
                qtyBox.appendChild(qtyVal);
                qtyBox.appendChild(btnMas);
                right.appendChild(qtyBox);
            } else if (qty > 1) {
                const qTag = document.createElement('span');
                qTag.className = 'spa-badge';
                qTag.textContent = `×${qty}`;
                right.appendChild(qTag);
            }

            const price = document.createElement('div');
            price.className = 'cf-sel-price';
            price.textContent = `${SIM} ${(t.precio * qty).toFixed(2)}`;
            right.appendChild(price);

            if (!CITA_COBRADA) {
                const btnDel = document.createElement('button');
                btnDel.type = 'button';
                btnDel.className = 'cf-remove-btn';
                btnDel.title = 'Quitar tratamiento';
                btnDel.setAttribute('aria-label', 'Quitar tratamiento');
                btnDel.innerHTML = '<i class="bi bi-x-lg"></i>';
                btnDel.addEventListener('click', () => cambiarCantidadTrat(t.id, -qty));
                right.appendChild(btnDel);
            }

            row.appendChild(main);
            row.appendChild(right);
            tratListaEl.appendChild(row);
        });

        avisoTrat.classList.add('d-none');
    }

    function actualizarVisibilidadClearTrat() {
        if (!btnClearTratSearch || !tratSearchInput) return;
        const mostrar = Boolean(tratSearchInput.value) || document.activeElement === tratSearchInput;
        btnClearTratSearch.classList.toggle('d-none', !mostrar);
    }

    if (tratSearchInput) {
        tratSearchInput.addEventListener('focus', () => {
            actualizarVisibilidadClearTrat();
            scrollInputAlTope(tratToolbarWrap, tratSearchInput);
        });
        tratSearchInput.addEventListener('click', () => {
            scrollInputAlTope(tratToolbarWrap, tratSearchInput);
        });
        tratSearchInput.addEventListener('input', () => {
            actualizarVisibilidadClearTrat();
            renderizarCatalogoTrat();
        });
        tratSearchInput.addEventListener('blur', () => {
            // Mantener la posición actual al cerrar el teclado
            setTimeout(actualizarVisibilidadClearTrat, 120);
        });
    }
    if (btnClearTratSearch) {
        btnClearTratSearch.addEventListener('mousedown', e => {
            e.preventDefault();
            if (tratSearchInput.value) {
                tratSearchInput.value = '';
                renderizarCatalogoTrat();
                actualizarVisibilidadClearTrat();
            } else {
                tratSearchInput.blur();
                btnClearTratSearch.classList.add('d-none');
            }
        });
    }
    const tratToolbarWrap = document.getElementById('trat-toolbar-wrap');
    const btnToggleFiltros = document.getElementById('btn-toggle-filtros');
    const filterPanel = document.getElementById('cf-filter-panel');
    const btnFiltrosIcon = document.getElementById('btn-filtros-icon');
    const btnFiltrosDot = document.getElementById('btn-filtros-dot');
    const btnFiltrosLbl = document.getElementById('btn-filtros-lbl');

    function setFilterPanelOpen(abierto) {
        if (!filterPanel || !btnToggleFiltros) return;
        filterPanel.classList.toggle('d-none', !abierto);
        btnToggleFiltros.classList.toggle('is-open', abierto);
        btnToggleFiltros.setAttribute('aria-expanded', abierto ? 'true' : 'false');
    }

    if (btnToggleFiltros && filterPanel) {
        btnToggleFiltros.addEventListener('click', () => {
            setFilterPanelOpen(filterPanel.classList.contains('d-none'));
        });
    }
    document.addEventListener('click', e => {
        if (filterPanel && !filterPanel.classList.contains('d-none') && tratToolbarWrap && !tratToolbarWrap.contains(e.target)) {
            setFilterPanelOpen(false);
        }
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && filterPanel && !filterPanel.classList.contains('d-none')) {
            setFilterPanelOpen(false);
        }
    });

    const btnClearFiltro = document.getElementById('btn-clear-filtro');

    function aplicarCategoriaFiltro(catId, catName, catColor) {
        catActiva = catId || 'all';
        document.querySelectorAll('#trat-cat-chips .cf-cat-chip').forEach(c => {
            c.classList.toggle('active', (c.dataset.catId || 'all') === catActiva);
        });

        const esFiltro = catActiva !== 'all';
        if (btnToggleFiltros && btnFiltrosLbl) {
            btnToggleFiltros.classList.toggle('is-filtered', esFiltro);
            btnFiltrosLbl.textContent = esFiltro ? (catName || 'Filtros') : 'Filtros';
            if (btnFiltrosIcon) btnFiltrosIcon.classList.toggle('d-none', esFiltro);
            if (btnFiltrosDot) {
                btnFiltrosDot.classList.toggle('d-none', !esFiltro);
                if (esFiltro && catColor) {
                    btnFiltrosDot.style.background = catColor;
                }
            }
        }
        if (btnClearFiltro) {
            btnClearFiltro.classList.toggle('d-none', !esFiltro);
        }

        renderizarCatalogoTrat();
        setFilterPanelOpen(false);
    }

    if (btnClearFiltro) {
        btnClearFiltro.addEventListener('click', () => {
            aplicarCategoriaFiltro('all', 'Filtros', '');
        });
    }

    document.querySelectorAll('#trat-cat-chips .cf-cat-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            aplicarCategoriaFiltro(chip.dataset.catId || 'all', chip.dataset.catName || 'Filtros', chip.dataset.catColor || '');
        });
    });
    if (btnVaciarTrats) {
        btnVaciarTrats.addEventListener('click', () => {
            tratOrden.length = 0;
            tratCant.clear();
            volverAResumen = null;
            renderizarCatalogoTrat();
            renderizarTratSeleccionados();
            validarHorarioEnVivo();
            scrollAlTope(secTratamientos);
        });
    }

    // ===== Helpers de sucursal / estado =====
    function obtenerCabinaSeleccionada() {
        const radio = form.querySelector('input[name="cabina_id"]:checked');
        if (radio) return radio.value;
        const sel = form.querySelector('select[name="cabina_id"]');
        return sel ? sel.value : '';
    }

    function obtenerEstadoSeleccionado() {
        const radio = form.querySelector('input[name="estado"]:checked');
        return radio ? radio.value : 'pendiente';
    }

    function esHorarioFueraDeRango(inicioMin, duracion) {
        if (ES_SIN_CITA || CONFIG_AGENDA.sin_horario || !CONFIG_AGENDA.hora_apertura || !CONFIG_AGENDA.hora_cierre || inicioMin === null) {
            return false;
        }
        const aperturaMin = horaAMinutos(CONFIG_AGENDA.hora_apertura);
        const cierreMin = horaAMinutos(CONFIG_AGENDA.hora_cierre);
        if (aperturaMin === null || cierreMin === null) return false;
        const finMin = inicioMin + duracion;
        return inicioMin < aperturaMin || finMin > cierreMin;
    }

    // ===== Resumen en vivo =====
    function actualizarResumen() {
        const cliente = CLIENTES_MAP.get(String(clienteIdInput.value || ''));
        const sumCliente = document.getElementById('sum-cliente');
        const sumClienteFix = document.getElementById('sum-cliente-fix');
        if (cliente) {
            sumCliente.textContent = cliente.nombre;
            sumCliente.classList.remove('is-empty');
            if (sumClienteFix) sumClienteFix.classList.add('d-none');
        } else {
            sumCliente.textContent = 'Sin seleccionar';
            sumCliente.classList.add('is-empty');
            if (sumClienteFix) sumClienteFix.classList.toggle('d-none', CITA_COBRADA);
        }

        const info = totalesTratamientos();

        const sumFecha = document.getElementById('sum-fecha');
        const sumFechaFix = document.getElementById('sum-fecha-fix');
        const sumHorario = document.getElementById('sum-horario');
        const sumHorarioFix = document.getElementById('sum-horario-fix');
        if (ES_SIN_CITA) {
            sumFecha.textContent = FECHA_SIN_CITA_TXT;
            const iniMin = horaAMinutos(HORA_SIN_CITA);
            sumHorario.textContent = info.cantidad > 0 && iniMin !== null
                ? `${HORA_SIN_CITA} → ${minutosAHora(iniMin + info.duracion)}`
                : `${HORA_SIN_CITA} (ahora)`;
        } else {
            const fechaVal = fechaIsoInput ? fechaIsoInput.value : '';
            sumFecha.textContent = formatearFechaCorta(fechaVal);
            sumFecha.classList.toggle('is-empty', !fechaVal);
            if (sumFechaFix) sumFechaFix.classList.toggle('d-none', Boolean(fechaVal));

            const iniMin = horaInicioInput ? horaAMinutos(horaInicioInput.value) : null;
            const fueraDeRango = iniMin !== null && esHorarioFueraDeRango(iniMin, info.duracion || 30);
            if (iniMin !== null && info.cantidad > 0) {
                sumHorario.textContent = `${minutosAHora(iniMin)} → ${minutosAHora(iniMin + info.duracion)}`;
            } else if (iniMin !== null) {
                sumHorario.textContent = minutosAHora(iniMin);
            } else {
                sumHorario.textContent = 'Sin seleccionar';
            }
            sumHorario.classList.toggle('is-empty', iniMin === null);
            if (sumHorarioFix) {
                const mostrarFix = iniMin === null || fueraDeRango;
                sumHorarioFix.classList.toggle('d-none', !mostrarFix);
                sumHorarioFix.innerHTML = (fueraDeRango ? 'Corregir' : 'Elegir') + ' <i class="bi bi-arrow-right"></i>';
            }
        }

        const cabId = String(obtenerCabinaSeleccionada() || '');
        const cab = CABINAS_MAP.get(cabId);
        const sumSucursal = document.getElementById('sum-sucursal');
        const sumSucursalFix = document.getElementById('sum-sucursal-fix');
        if (cab) {
            const pill = document.createElement('span');
            pill.className = 'cf-sum-branch';
            pill.style.borderColor = cab.color || '#a35880';
            const dot = document.createElement('span');
            dot.className = 'cf-branch-dot';
            dot.style.background = cab.color || '#a35880';
            pill.appendChild(dot);
            pill.appendChild(document.createTextNode(cab.nombre));
            sumSucursal.innerHTML = '';
            sumSucursal.appendChild(pill);
            sumSucursal.classList.remove('is-empty');
            if (sumSucursalFix) sumSucursalFix.classList.add('d-none');
            if (avisoSucursal) avisoSucursal.classList.add('d-none');
        } else {
            sumSucursal.textContent = 'Sin seleccionar';
            sumSucursal.classList.add('is-empty');
            if (sumSucursalFix) sumSucursalFix.classList.toggle('d-none', !HAY_CABINAS);
        }

        const sumEstado = document.getElementById('sum-estado');
        if (sumEstado) {
            if (ES_SIN_CITA) {
                sumEstado.textContent = 'Confirmada';
            } else {
                const estVal = obtenerEstadoSeleccionado();
                sumEstado.textContent = ESTADOS_LABEL[estVal] || estVal;
            }
        }

        const sumProf = document.getElementById('sum-profesional');
        if (sumProf && profSelect) {
            const opt = profSelect.options[profSelect.selectedIndex];
            if (profSelect.value && opt) {
                sumProf.textContent = opt.text.trim();
                sumProf.classList.remove('is-empty');
            } else {
                sumProf.textContent = 'Sin asignar';
                sumProf.classList.add('is-empty');
            }
        }

        const boxTrats = document.getElementById('sum-trats-box');
        boxTrats.innerHTML = '';
        if (info.cantidad > 0) {
            boxTrats.classList.remove('is-missing', 'd-none');
            tratOrden.forEach(id => {
                const qty = tratCant.get(id) || 0;
                const t = TRAT_MAP.get(id);
                if (!t || qty <= 0) return;
                const line = document.createElement('div');
                line.className = 'cf-sum-trat-line';
                const lbl = document.createElement('span');
                lbl.textContent = `${qty > 1 ? qty + '× ' : ''}${t.nombre}`;
                const pr = document.createElement('span');
                pr.className = 'st-price';
                pr.textContent = `${SIM} ${(t.precio * qty).toFixed(2)}`;
                line.appendChild(lbl);
                line.appendChild(pr);
                boxTrats.appendChild(line);
            });
        } else if (!CITA_COBRADA) {
            boxTrats.classList.remove('d-none');
            boxTrats.classList.add('is-missing');
            const msg = document.createElement('span');
            msg.innerHTML = '<i class="bi bi-exclamation-circle"></i> Sin tratamientos';
            const btnIr = document.createElement('button');
            btnIr.type = 'button';
            btnIr.className = 'cf-sum-fix-btn';
            btnIr.innerHTML = 'Agregar <i class="bi bi-arrow-right"></i>';
            btnIr.addEventListener('click', () => {
                volverAResumen = null;
                scrollAlTope(secTratamientos);
                setTimeout(() => resaltarInput(tratSearchInput, 'Busca o toca un tratamiento'), 180);
            });
            boxTrats.appendChild(msg);
            boxTrats.appendChild(btnIr);
        } else {
            boxTrats.classList.remove('is-missing');
            boxTrats.classList.add('d-none');
        }

        document.getElementById('sum-duracion').textContent = `${formatearDuracion(info.duracion)} · ${info.cantidad} ${info.cantidad === 1 ? 'servicio' : 'servicios'}`;
        document.getElementById('sum-total').textContent = `${SIM} ${info.total.toFixed(2)}`;
        actualizarEstadosPasos();
    }

    // ===== Validación de horario en vivo =====
    function validarHorarioEnVivo() {
        actualizarResumen();
        if (ES_SIN_CITA || !avisoHorario || !horaInicioInput) return;

        const inicioMin = horaAMinutos(horaInicioInput.value);
        const info = totalesTratamientos();
        const duracion = info.duracion || 30;
        const invalida = esHorarioFueraDeRango(inicioMin, duracion);

        if (invalida) {
            const finMin = inicioMin + duracion;
            avisoHorarioText.textContent = `El horario (${minutosAHora(inicioMin)}–${minutosAHora(finMin)}) queda fuera del horario laboral (${CONFIG_AGENDA.hora_apertura}–${CONFIG_AGENDA.hora_cierre}).`;
            avisoHorario.classList.remove('d-none');
        } else {
            avisoHorario.classList.add('d-none');
        }

        if (avisoPasado) {
            const fechaSel = fechaIsoInput ? fechaIsoInput.value : '';
            if (!ES_EDICION && fechaSel === HOY_ISO && inicioMin !== null && inicioMin < HORA_AHORA_MIN) {
                avisoPasadoText.textContent = 'La hora seleccionada ya pasó para hoy; elige una hora posterior o usa "Sin cita · Ahora".';
                avisoPasado.classList.remove('d-none');
            } else {
                avisoPasado.classList.add('d-none');
            }
        }

        horaInicioInput.classList.toggle('is-invalid', invalida);
    }

    // ===== Listeners de campos =====
    if (fechaIsoInput) {
        fechaIsoInput.addEventListener('change', () => {
            validarHorarioEnVivo();
            programarFloatNav();
            if (fechaIsoInput.value) regresarAResumenSiAplica('fecha');
        });
    }
    function aplicarHoraActual() {
        if (!horaInicioInput) return;
        const ahora = new Date();
        let hr = ahora.getHours();
        let min = Math.round(ahora.getMinutes() / 5) * 5;
        if (min >= 60) {
            min = 0;
            hr = (hr + 1) % 24;
        }
        const hhmm = `${String(hr).padStart(2, '0')}:${String(min).padStart(2, '0')}`;
        horaInicioInput.value = hhmm;

        if (window.jQuery) {
            const cp = window.jQuery(horaInicioInput).closest('.clockpicker').data('clockpicker');
            if (cp) {
                cp.hours = hr;
                cp.minutes = min;
            }
        }
        horaInicioInput.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function aplicarFechaHoy() {
        if (!fechaIsoInput) return;
        const hoy = new Date();
        hoy.setHours(0, 0, 0, 0);
        const iso = `${hoy.getFullYear()}-${String(hoy.getMonth() + 1).padStart(2, '0')}-${String(hoy.getDate()).padStart(2, '0')}`;
        const dmy = `${String(hoy.getDate()).padStart(2, '0')}/${String(hoy.getMonth() + 1).padStart(2, '0')}/${hoy.getFullYear()}`;
        const wrapper = fechaIsoInput.closest('.spa-datepicker');
        if (wrapper && wrapper._spaDp && typeof wrapper._spaDp.selectDate === 'function') {
            wrapper._spaDp.setViewDate(hoy);
            wrapper._spaDp.selectDate(hoy);
        }
        fechaIsoInput.value = iso;
        if (fechaVisibleInput) fechaVisibleInput.value = dmy;
        fechaIsoInput.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function pulsarBotonAhora(btn) {
        if (!btn) return;
        btn.classList.add('is-pulse');
        setTimeout(() => btn.classList.remove('is-pulse'), 650);
    }

    if (btnFechaHoraAhora) {
        btnFechaHoraAhora.addEventListener('click', () => {
            aplicarFechaHoy();
            aplicarHoraActual();
            pulsarBotonAhora(btnFechaHoraAhora);
        });
    }
    if (horaInicioInput) {
        const onHoraChange = () => {
            validarHorarioEnVivo();
            programarFloatNav();
            const iniMin = horaAMinutos(horaInicioInput.value);
            if (iniMin !== null && !esHorarioFueraDeRango(iniMin, totalesTratamientos().duracion || 30)) {
                regresarAResumenSiAplica('horario');
            }
        };
        horaInicioInput.addEventListener('change', onHoraChange);
        horaInicioInput.addEventListener('input', validarHorarioEnVivo);
        if (window.jQuery) {
            window.jQuery(horaInicioInput).on('change input', validarHorarioEnVivo);
        }
    }
    form.querySelectorAll('input[name="cabina_id"]').forEach(radio => {
        let estabaMarcado = false;
        const capturarEstado = () => { estabaMarcado = radio.checked; };
        radio.addEventListener('pointerdown', capturarEstado);
        const label = radio.closest('label');
        if (label) {
            label.addEventListener('pointerdown', capturarEstado);
        }
        radio.addEventListener('click', () => {
            if (estabaMarcado) {
                radio.checked = false;
                estabaMarcado = false;
                actualizarResumen();
            }
        });
        radio.addEventListener('change', () => {
            actualizarResumen();
            if (obtenerCabinaSeleccionada()) regresarAResumenSiAplica('sucursal');
        });
    });
    form.querySelectorAll('select[name="cabina_id"]').forEach(el => {
        el.addEventListener('change', () => {
            actualizarResumen();
            if (obtenerCabinaSeleccionada()) regresarAResumenSiAplica('sucursal');
        });
    });
    form.querySelectorAll('input[name="estado"]').forEach(el => {
        el.addEventListener('change', actualizarResumen);
    });
    if (profSelect) {
        profSelect.addEventListener('change', actualizarResumen);
    }

    // Validación al enviar
    form.addEventListener('submit', e => {
        if (!CITA_COBRADA && !clienteIdInput.value) {
            e.preventDefault();
            avisoCliente.classList.remove('d-none');
            scrollAlTope(secCliente);
            if (clientSearchInput) clientSearchInput.focus();
            return;
        }
        if (!CITA_COBRADA && totalesTratamientos().cantidad === 0) {
            e.preventDefault();
            avisoTratText.textContent = 'Debes agregar al menos un tratamiento para continuar.';
            avisoTrat.classList.remove('d-none');
            scrollAlTope(secTratamientos);
            if (tratSearchInput) tratSearchInput.focus();
            return;
        }
        if (!CITA_COBRADA && !ES_SIN_CITA && horaInicioInput && !horaInicioInput.value) {
            e.preventDefault();
            if (avisoHorario && avisoHorarioText) {
                avisoHorarioText.textContent = 'Debes seleccionar una hora de inicio.';
                avisoHorario.classList.remove('d-none');
            }
            horaInicioInput.classList.add('is-invalid');
            scrollAlTope(secHorario);
            return;
        }
        if (!CITA_COBRADA && HAY_CABINAS && !obtenerCabinaSeleccionada()) {
            e.preventDefault();
            if (avisoSucursal) avisoSucursal.classList.remove('d-none');
            scrollAlTope(secHorario);
            return;
        }
    });

    // ===== Inicialización =====
    renderizarClienteSeleccionado();
    renderizarCatalogoTrat();
    renderizarTratSeleccionados();
    validarHorarioEnVivo();
    actualizarFloatNav();
})();
</script>
@endpush
