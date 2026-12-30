@extends('layouts.app')
@section('titulo', 'Punto de Venta')

@push('styles')
<style>
    @media (min-width: 993px) {
        .spa-content { padding: .7rem .95rem; }
        .spa-main > footer { display: none; }
    }

    .tpv-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 440px;
        gap: .9rem;
        align-items: start;
    }

    /* Catálogo */
    .tpv-catalog {
        position: sticky;
        top: calc(var(--spa-topbar-h) + 10px);
        max-height: calc(100vh - var(--spa-topbar-h) - 24px);
        min-height: 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        padding: .9rem 1.05rem;
        margin-bottom: 0;
        border: 1px solid #dfd0d8;
        box-shadow: 0 8px 24px rgba(46, 28, 51, .10);
    }
    .tpv-catalog .spa-card-header {
        flex-shrink: 0;
        margin-bottom: .65rem;
        padding-bottom: .55rem;
        border-bottom: 1px solid #ebdee5;
    }
    .tpv-catalog .spa-card-header h3 { font-size: 1.05rem; margin: 0; font-weight: 700; }

    .tpv-tabs {
        display: flex;
        gap: .4rem;
        margin-bottom: .58rem;
        flex-wrap: wrap;
        flex-shrink: 0;
    }
    .tpv-tab {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: .42rem .9rem;
        border: 1px solid #dfd0d8;
        background: #faf6f8;
        border-radius: 999px;
        cursor: pointer;
        color: var(--spa-muted);
        font-weight: 600;
        font-size: .82rem;
        transition: all .14s ease;
    }
    .tpv-tab:hover {
        border-color: var(--spa-primary);
        background: #fff;
        color: var(--spa-secondary);
    }
    .tpv-tab.active {
        background: linear-gradient(135deg, var(--spa-primary-dark), var(--spa-secondary));
        color: #fff;
        border-color: var(--spa-primary-dark);
        box-shadow: 0 3px 10px rgba(74, 48, 80, .2);
    }
    .tpv-tab .tab-cnt {
        font-size: .68rem;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 999px;
        background: rgba(74, 48, 80, .09);
        color: var(--spa-secondary);
        font-variant-numeric: tabular-nums;
    }
    .tpv-tab.active .tab-cnt {
        background: rgba(255, 255, 255, .24);
        color: #fff;
    }

    .tpv-search {
        position: relative;
        margin-bottom: .65rem;
        flex-shrink: 0;
    }
    .tpv-search .search-ico {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--spa-muted);
        font-size: .86rem;
        pointer-events: none;
    }
    .tpv-search input {
        padding-left: 34px;
        padding-right: 34px;
        border-radius: 10px;
        border: 1px solid #dfd0d8;
        background: #faf6f8;
    }
    .tpv-search input:focus {
        background: #fff;
        border-color: var(--spa-primary);
        box-shadow: 0 0 0 3px rgba(163, 88, 128, .12);
    }
    .tpv-search .clear-btn {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        width: 24px;
        height: 24px;
        border: 0;
        border-radius: 50%;
        background: transparent;
        color: var(--spa-muted);
        display: none;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .tpv-search .clear-btn.show { display: inline-flex; }
    .tpv-search .clear-btn:hover { background: var(--spa-surface-soft); color: var(--spa-secondary); }

    .tpv-tab-panel {
        flex: 1 1 auto;
        min-height: 0;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .tpv-products {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(154px, 1fr));
        align-content: start;
        gap: .62rem;
        padding: .15rem .25rem .5rem .1rem;
    }
    .tpv-prod {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        gap: .22rem;
        background: #fff;
        border: 1px solid #e5d8df;
        border-radius: 12px;
        padding: .75rem .62rem .66rem;
        text-align: center;
        cursor: pointer;
        user-select: none;
        transition: all .15s ease;
        font-size: .82rem;
        box-shadow: 0 2px 6px rgba(46, 28, 51, .04);
    }
    .tpv-prod:hover {
        border-color: var(--spa-primary);
        transform: translateY(-2px);
        box-shadow: 0 7px 16px rgba(46, 28, 51, .11);
    }
    .tpv-prod:active { transform: translateY(0) scale(.98); }
    .tpv-prod.in-cart {
        border-color: var(--spa-primary-dark);
        background: linear-gradient(180deg, #fcf4f8 0%, #fff 60%);
        box-shadow: 0 0 0 2px rgba(122, 61, 94, .18);
    }
    .tpv-prod.no-stock {
        border-style: dashed;
        border-color: rgba(214, 54, 56, .45);
        background: #fdf9f9;
    }
    .tpv-prod-qty {
        position: absolute;
        top: 6px;
        right: 6px;
        min-width: 22px;
        height: 22px;
        padding: 0 6px;
        border-radius: 999px;
        background: var(--spa-primary-dark);
        color: #fff;
        font-size: .69rem;
        font-weight: 800;
        display: none;
        align-items: center;
        justify-content: center;
        font-variant-numeric: tabular-nums;
        box-shadow: 0 2px 6px rgba(122, 61, 94, .32);
    }
    .tpv-prod.in-cart .tpv-prod-qty { display: inline-flex; }
    .tpv-prod-ico {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .98rem;
        margin-bottom: .15rem;
    }
    .tpv-prod-ico.servicio { background: rgba(163, 88, 128, .12); color: var(--spa-primary-dark); }
    .tpv-prod-ico.producto { background: rgba(37, 119, 196, .12); color: var(--spa-info); }
    .tpv-prod .nombre {
        font-weight: 600;
        color: var(--spa-secondary);
        line-height: 1.24;
        font-size: .82rem;
    }
    .tpv-prod .meta {
        font-size: .71rem;
        color: var(--spa-muted);
    }
    .tpv-prod .stock-bajo {
        color: var(--spa-danger);
        font-weight: 700;
    }
    .tpv-prod .precio {
        margin-top: .18rem;
        color: var(--spa-primary-darker);
        font-weight: 800;
        font-size: .92rem;
        font-variant-numeric: tabular-nums;
    }
    .tpv-no-results {
        display: none;
        text-align: center;
        color: var(--spa-muted);
        padding: 2rem 1rem;
        font-size: .86rem;
    }

    /* Carrito sin scroll interno: crece completo de forma natural */
    .tpv-cart-col {
        min-height: 0;
        height: auto;
    }
    #formVenta {
        height: auto;
        display: flex;
        flex-direction: column;
        scroll-margin-top: calc(var(--spa-topbar-h) + 8px);
    }
    .cart {
        background: #fff;
        border: 1px solid #dfd0d8;
        border-radius: var(--spa-radius);
        padding: .85rem .95rem;
        display: flex;
        flex-direction: column;
        overflow: visible;
        box-shadow: 0 10px 28px rgba(46, 28, 51, .11);
    }
    .cart-header-fixed {
        padding-bottom: .45rem;
        border-bottom: 1px solid #efe4ea;
    }
    .cart-scroll-body {
        display: flex;
        flex-direction: column;
        padding: .25rem 0 .45rem;
        gap: .45rem;
        overflow: visible;
    }
    .cart-pay-section {
        display: flex;
        flex-direction: column;
        gap: .42rem;
        padding-top: .42rem;
        border-top: 1px solid #efe4ea;
    }
    .cart-sticky-pay {
        display: flex;
        flex-direction: column;
        gap: .45rem;
        padding-top: .45rem;
        border-top: 1px solid #e6d6df;
        background: #fff;
    }
    .cart-title-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        margin-bottom: .45rem;
    }
    .cart-title-row h4 {
        color: var(--spa-secondary);
        margin: 0;
        font-size: 1rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .cart-clear-btn {
        border: 0;
        background: transparent;
        color: var(--spa-danger);
        font-size: .74rem;
        font-weight: 600;
        padding: 2px 7px;
        border-radius: 6px;
        cursor: pointer;
        display: none;
    }
    .cart-clear-btn.show { display: inline-flex; align-items: center; gap: 3px; }
    .cart-clear-btn:hover { background: rgba(214, 54, 56, .09); }

    .tpv-cita-banner {
        display: flex;
        align-items: flex-start;
        gap: .5rem;
        padding: .48rem .62rem;
        border-radius: 10px;
        background: rgba(37, 119, 196, .08);
        border: 1px solid rgba(37, 119, 196, .25);
        font-size: .74rem;
        line-height: 1.28;
        color: #163d63;
        margin-bottom: .48rem;
    }
    .tpv-cita-banner a {
        color: inherit;
        font-weight: 700;
        text-decoration: underline;
    }

    .tpv-error-box {
        display: none;
        align-items: flex-start;
        gap: 6px;
        padding: .44rem .6rem;
        border-radius: 9px;
        background: var(--spa-danger-bg);
        border: 1px solid rgba(214, 54, 56, .35);
        color: #841c1d;
        font-size: .75rem;
        font-weight: 600;
        margin-bottom: .42rem;
    }
    .tpv-error-box.show { display: flex; }

    .cart-items {
        overflow: visible;
    }
    .cart-item {
        display: flex;
        flex-direction: column;
        gap: .28rem;
        padding: .52rem .48rem;
        border-bottom: 1px solid #efe4ea;
        font-size: .82rem;
        transition: background .12s ease;
    }
    .cart-item:last-child { border-bottom: 0; }
    .cart-item:hover { background: #faf5f8; border-radius: 8px; }
    .cart-item-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: .5rem;
    }
    .cart-item-name {
        font-weight: 600;
        color: var(--spa-secondary);
        line-height: 1.24;
        display: flex;
        align-items: flex-start;
        gap: 6px;
        min-width: 0;
    }
    .cart-item-name i { color: var(--spa-primary); font-size: .82rem; margin-top: 2px; flex-shrink: 0; }
    .cart-item-subtotal {
        font-weight: 800;
        color: var(--spa-secondary-dark);
        font-size: .86rem;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .cart-item-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
    }
    .cart-item-unit {
        font-size: .72rem;
        color: var(--spa-muted);
        font-variant-numeric: tabular-nums;
    }
    .cart-qty-ctrl {
        display: inline-flex;
        align-items: center;
        gap: 1px;
        background: #faf5f8;
        border: 1px solid #dfd0d8;
        border-radius: 7px;
        padding: 1px;
    }
    .cart-qty-btn {
        width: 24px;
        height: 24px;
        border: 0;
        border-radius: 5px;
        background: transparent;
        color: var(--spa-secondary);
        font-weight: 800;
        font-size: .88rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .cart-qty-btn:hover { background: #fff; color: var(--spa-primary-dark); }
    .cart-qty-ctrl input[type=number] {
        width: 42px;
        text-align: center;
        padding: 1px 2px;
        font-size: .8rem;
        font-weight: 700;
        border: 0;
        background: transparent;
        color: var(--spa-secondary-dark);
        font-variant-numeric: tabular-nums;
        -moz-appearance: textfield;
    }
    .cart-qty-ctrl input[type=number]::-webkit-outer-spin-button,
    .cart-qty-ctrl input[type=number]::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .cart-btn-del {
        width: 26px;
        height: 26px;
        border: 0;
        border-radius: 7px;
        background: rgba(214, 54, 56, .10);
        color: var(--spa-danger);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .78rem;
        cursor: pointer;
        transition: all .12s ease;
    }
    .cart-btn-del:hover { background: var(--spa-danger); color: #fff; }

    .tpv-pay-methods {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(84px, 1fr));
        gap: .36rem;
    }
    .tpv-pay-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 34px;
        padding: 0 .3rem;
        border: 1px solid #dfd0d8;
        border-radius: 9px;
        background: #faf6f8;
        color: var(--spa-secondary);
        font-size: .76rem;
        font-weight: 600;
        cursor: pointer;
        transition: all .13s ease;
        line-height: 1;
        white-space: nowrap;
    }
    .tpv-pay-chip i { font-size: .88rem; color: var(--spa-primary-dark); flex-shrink: 0; }
    .tpv-pay-chip:hover { border-color: var(--spa-primary); background: #fff; }
    .tpv-pay-chip.active {
        background: var(--spa-secondary);
        border-color: var(--spa-secondary);
        color: #fff;
        font-weight: 700;
        box-shadow: 0 3px 10px rgba(46, 28, 51, .22);
    }
    .tpv-pay-chip.active i { color: #fff; }

    .otro-panel {
        background: #faf5f8;
        border: 1px solid #e2d1da;
        border-radius: 10px;
        padding: .48rem .6rem;
    }
    .otro-panel label {
        display: block;
        font-size: .71rem;
        font-weight: 700;
        color: var(--spa-secondary);
        margin-bottom: .24rem;
    }

    .mixto-panel {
        background: #faf5f8;
        border: 1px solid #e2d1da;
        border-radius: 10px;
        padding: .5rem .58rem;
    }
    .mixto-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: .35rem;
        margin-bottom: .42rem;
    }
    .mixto-head-title {
        font-size: .74rem;
        font-weight: 700;
        color: var(--spa-secondary);
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .mixto-head-actions {
        display: inline-flex;
        align-items: center;
        gap: .32rem;
    }
    .mixto-toggle-btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        border: 1px solid #cbb4c1;
        background: #fff;
        color: var(--spa-secondary);
        font-size: .69rem;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 999px;
        cursor: pointer;
        line-height: 1.2;
        transition: all .14s ease;
        white-space: nowrap;
    }
    .mixto-toggle-btn:hover {
        border-color: var(--spa-primary-dark);
        color: var(--spa-primary-darker);
    }
    .mixto-toggle-btn.is-on {
        background: var(--spa-primary-dark);
        border-color: var(--spa-primary-dark);
        color: #fff;
        box-shadow: 0 2px 7px rgba(122, 61, 94, .28);
    }
    .mixto-mini-btn {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        border: 1px solid #cbb4c1;
        background: #fff;
        color: var(--spa-secondary);
        font-size: .69rem;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 999px;
        cursor: pointer;
        line-height: 1.2;
        transition: all .12s ease;
        white-space: nowrap;
    }
    .mixto-mini-btn:hover {
        border-color: var(--spa-primary-dark);
        background: #fff;
        color: var(--spa-primary-darker);
    }
    .mixto-rows {
        display: flex;
        flex-direction: column;
        gap: .3rem;
    }
    .mixto-row {
        display: flex;
        flex-direction: column;
        gap: .28rem;
        background: #fff;
        border: 1px solid #e4d6de;
        border-radius: 8px;
        padding: .3rem .36rem;
    }
    .mixto-row-main {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 92px 26px 24px;
        gap: .3rem;
        align-items: center;
    }
    .mixto-row-main.no-del {
        grid-template-columns: minmax(0, 1fr) 96px 26px;
    }
    .mixto-seg {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 2px;
        background: #f3eaf0;
        border: 1px solid #e6d6df;
        border-radius: 7px;
        padding: 2px;
    }
    .mixto-seg-btn {
        border: 0;
        background: transparent;
        color: var(--spa-muted);
        font-size: .69rem;
        font-weight: 700;
        padding: 4px 3px;
        border-radius: 5px;
        cursor: pointer;
        line-height: 1.1;
        white-space: nowrap;
        transition: all .12s ease;
    }
    .mixto-seg-btn:hover { color: var(--spa-secondary); }
    .mixto-seg-btn.active {
        background: var(--spa-secondary);
        color: #fff;
        box-shadow: 0 1px 4px rgba(46, 28, 51, .18);
    }
    .mixto-monto {
        text-align: right;
        font-weight: 700;
        font-size: .8rem !important;
        padding: .22rem .42rem !important;
        font-variant-numeric: tabular-nums;
        height: 29px;
        border-color: #d7c3cf;
    }
    .mixto-monto.is-auto {
        background: #f8eff4;
        border-color: rgba(122, 61, 94, .42);
        color: var(--spa-primary-darker);
    }
    .mixto-fill-btn {
        width: 26px;
        height: 27px;
        border: 1px solid #d7c3cf;
        border-radius: 6px;
        background: #f7f0f4;
        color: var(--spa-primary-dark);
        font-size: .78rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
    }
    .mixto-fill-btn:hover {
        background: var(--spa-primary-dark);
        color: #fff;
        border-color: var(--spa-primary-dark);
    }
    .mixto-del-btn {
        width: 24px;
        height: 24px;
        border: 0;
        border-radius: 6px;
        background: rgba(214, 54, 56, .10);
        color: var(--spa-danger);
        font-size: .84rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
    }
    .mixto-del-btn:hover { background: var(--spa-danger); color: #fff; }
    .mixto-row-ref {
        font-size: .75rem !important;
        padding: .22rem .48rem !important;
        height: 28px;
        border-color: var(--spa-primary);
    }
    .mixto-resumen {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: .4rem;
        font-size: .74rem;
        padding-top: .38rem;
        margin-top: .36rem;
        border-top: 1px dashed #d8c3cf;
        color: var(--spa-muted);
        font-variant-numeric: tabular-nums;
    }
    .mixto-resumen strong { color: var(--spa-secondary-dark); }
    .mixto-ok { color: #198754; font-weight: 700; }
    .mixto-err { color: var(--spa-danger); font-weight: 700; }
    .mixto-rest-btn {
        border: 0;
        background: rgba(214, 54, 56, .10);
        color: var(--spa-danger);
        font-size: .71rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        cursor: pointer;
    }
    .mixto-rest-btn:hover { background: rgba(214, 54, 56, .18); }

    .totales {
        background: #f8f2f5;
        border: 1px solid #e4d4dc;
        border-radius: 10px;
        padding: .52rem .72rem;
    }
    .totales .line {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: .81rem;
        color: var(--spa-muted);
        padding: .1rem 0;
        font-variant-numeric: tabular-nums;
    }
    .totales .line strong { color: var(--spa-secondary); font-weight: 600; }
    .totales .line.desc-line { gap: .5rem; }
    .totales .line.desc-line label {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin: 0;
        font-size: .8rem;
        color: var(--spa-muted);
        cursor: pointer;
    }
    .totales .desc-inline-wrap {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .totales .desc-inline-wrap .sim {
        font-size: .74rem;
        color: var(--spa-muted);
        font-weight: 600;
    }
    .totales .desc-inline-wrap input {
        width: 86px;
        height: 26px;
        padding: .12rem .4rem;
        text-align: right;
        font-size: .8rem;
        font-weight: 700;
        color: var(--spa-secondary-dark);
        border: 1px solid #d7c3cf;
        border-radius: 6px;
        background: #fff;
        font-variant-numeric: tabular-nums;
    }
    .totales .desc-inline-wrap input:focus {
        border-color: var(--spa-primary);
        outline: 0;
        box-shadow: 0 0 0 2px rgba(163, 88, 128, .15);
    }
    .totales .line.grand {
        border-top: 1px solid #dac5d1;
        margin-top: .32rem;
        padding-top: .34rem;
        font-size: 1.2rem;
        font-weight: 800;
        color: var(--spa-secondary-dark);
    }
    .totales .line.grand strong {
        color: var(--spa-primary-darker);
        font-weight: 800;
    }

    #btnCobrar {
        font-weight: 700;
        font-size: .95rem;
        padding: .62rem .9rem;
        border-radius: 10px;
        min-height: 44px;
        box-shadow: 0 4px 12px rgba(122, 61, 94, .25);
    }

    .tpv-mobile-bar { display: none; }
    @media (max-width: 1280px) and (min-width: 993px) {
        .tpv-grid { grid-template-columns: minmax(0, 1fr) 400px; }
        .mixto-row-main { grid-template-columns: minmax(0, 1fr) 82px 25px 22px; gap: .22rem; }
        .mixto-row-main.no-del { grid-template-columns: minmax(0, 1fr) 86px 25px; }
        .mixto-seg-btn { font-size: .65rem; padding: 3px 2px; }
    }
    @media (max-width: 992px) {
        .tpv-grid {
            grid-template-columns: 1fr;
            height: auto;
            min-height: 0;
            padding-bottom: calc(126px + env(safe-area-inset-bottom, 0px));
        }
        .tpv-catalog {
            position: static;
            max-height: none;
            height: auto;
            overflow: visible;
            padding: .85rem;
        }
        .tpv-tab-panel { overflow: visible; }
        .tpv-products {
            max-height: 310px;
            flex: none;
            grid-template-columns: repeat(auto-fill, minmax(136px, 1fr));
        }
        .tpv-cart-col { height: auto; }
        #formVenta { position: static; height: auto; }
        .cart { overflow: visible; }
        .cart-scroll-body { overflow: visible; }
        .cart-items { max-height: none; overflow: visible; }
        .tpv-pay-chip { height: 40px; font-size: .8rem; }
        .mixto-seg-btn { padding: 6px 4px; font-size: .74rem; }
        .mixto-monto { height: 34px; font-size: .86rem !important; }
        .mixto-fill-btn { width: 32px; height: 34px; }
        .mixto-del-btn { width: 30px; height: 34px; }
        .tpv-mobile-bar {
            position: fixed;
            left: 0; right: 0; bottom: 0;
            z-index: 1030;
            background: rgba(255, 255, 255, .98);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-top: 2px solid var(--spa-border);
            box-shadow: 0 -4px 16px rgba(46, 28, 51, .14);
            padding: .55rem .85rem calc(.55rem + env(safe-area-inset-bottom, 0px));
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .6rem;
        }
    }
    @media (max-width: 480px) {
        .tpv-pay-chip { font-size: .7rem; height: 46px; padding: .2rem .12rem; flex-direction: column; gap: 3px; }
        .tpv-pay-chip i { font-size: .92rem; }
        .mixto-head { flex-wrap: wrap; }
        .mixto-row { padding: .38rem; gap: .34rem; }
        .mixto-row-main,
        .mixto-row-main.no-del {
            display: grid;
            grid-template-columns: 1fr 34px 32px;
            grid-template-areas:
                "seg seg seg"
                "amt fill del";
            gap: .3rem;
        }
        .mixto-row-main.no-del {
            grid-template-columns: 1fr 36px;
            grid-template-areas:
                "seg seg"
                "amt fill";
        }
        .mixto-seg { grid-area: seg; }
        .mixto-monto { grid-area: amt; width: 100%; height: 36px; font-size: .9rem !important; }
        .mixto-fill-btn { grid-area: fill; width: 100%; height: 36px; }
        .mixto-del-btn { grid-area: del; width: 100%; height: 36px; }
        .mixto-seg-btn { font-size: .73rem; padding: 6px 4px; }
        .mixto-row-ref { height: 34px; font-size: .82rem !important; }
    }
</style>
@endpush

@section('contenido')
@if(!$citaCobro)
<div class="alert alert-light border">
    <a href="{{ route('citas.create', ['sin_cita' => 1]) }}" class="btn btn-sm btn-spa-primary">Servicio sin cita</a>
    @if($citasHoy->count()) <strong class="ms-2">Citas de hoy sin cobrar:</strong>
        @foreach($citasHoy as $h)<a class="btn btn-sm btn-outline-secondary m-1" href="{{ route('ventas.tpv', ['cita_id' => $h->id]) }}">{{ substr($h->hora_inicio, 0, 5) }} {{ $h->cliente?->nombre_completo }}</a>@endforeach
    @endif
</div>
<script>window.addEventListener('load', () => document.querySelector('[onclick*="\'productos\'"]')?.click());</script>
@endif
@php $sim = $configImpuesto['simbolo']; @endphp
<div class="tpv-grid">
    {{-- Catálogo --}}
    <div class="spa-card tpv-catalog" id="tpv-catalogo">
        <div class="spa-card-header flex-wrap gap-2">
            <h3><i class="bi bi-cash-stack text-spa-primary"></i> Punto de Venta</h3>
            <a href="{{ route('ventas.index') }}" class="btn btn-sm btn-spa-secondary"><i class="bi bi-receipt"></i> Historial</a>
        </div>

        <div class="tpv-tabs" role="tablist">
            @if($citaCobro)<button type="button" class="tpv-tab active" role="tab" onclick="cambiarTab('servicios', this)">
                <i class="bi bi-flower2"></i> Servicios <span class="tab-cnt">{{ $tratamientos->count() }}</span>
            </button>@endif
            <button type="button" class="tpv-tab" role="tab" onclick="cambiarTab('productos', this)">
                <i class="bi bi-box-seam"></i> Productos <span class="tab-cnt">{{ $productos->count() }}</span>
            </button>
        </div>

        <div class="tpv-search">
            <i class="bi bi-search search-ico"></i>
            <input type="text" id="busqueda" class="form-control form-control-sm" placeholder="Buscar servicio o producto...">
            <button type="button" id="busqueda-clear" class="clear-btn" aria-label="Limpiar búsqueda"><i class="bi bi-x-lg"></i></button>
        </div>

        <div id="tab-servicios" class="tpv-tab-panel">
            <div class="tpv-products" id="grid-servicios">
                @foreach($tratamientos as $t)
                    @php
                        $itemServ = ['tipo' => 'servicio', 'id' => $t->id, 'descripcion' => $t->nombre, 'precio' => (float) $t->precio];
                    @endphp
                    <div class="tpv-prod" data-tipo="servicio" data-id="{{ $t->id }}" data-nombre="{{ mb_strtolower($t->nombre) }}"
                         onclick='agregarItem(@json($itemServ))' role="button" tabindex="0">
                        <span class="tpv-prod-qty" aria-hidden="true"></span>
                        <span class="tpv-prod-ico servicio"><i class="bi bi-flower2"></i></span>
                        <div class="nombre">{{ $t->nombre }}</div>
                        <div class="meta"><i class="bi bi-clock"></i> {{ \App\Support\Formato::duracion($t->duracion_min) }}</div>
                        <div class="precio">{{ $sim }} {{ number_format($t->precio, 2) }}</div>
                    </div>
                @endforeach
            </div>
            <div class="tpv-no-results" id="no-res-servicios">Sin servicios que coincidan con tu búsqueda.</div>
        </div>

        <div id="tab-productos" class="tpv-tab-panel" style="display:none">
            <div class="tpv-products" id="grid-productos">
                @foreach($productos as $p)
                    @php
                        $stocksBySuc = [];
                        foreach ($sucursales as $s) {
                            $stocksBySuc[(string) $s->id] = (int) ($p->stocks->firstWhere('cabina_id', $s->id)?->stock_actual ?? 0);
                        }
                        $stockSucActual = $sucursalDefaultId
                            ? ($stocksBySuc[(string) $sucursalDefaultId] ?? 0)
                            : (int) $p->stock_actual;
                        $itemProd = [
                            'tipo'        => 'producto',
                            'id'          => $p->id,
                            'descripcion' => $p->nombre,
                            'precio'      => (float) $p->precio_venta,
                            'unidad'      => $p->unidad,
                            'min'         => (int) $p->stock_minimo,
                            'stocks'      => $stocksBySuc,
                            'stockGlobal' => (int) $p->stock_actual,
                        ];
                    @endphp
                    <div class="tpv-prod {{ $stockSucActual <= 0 ? 'no-stock' : '' }}" data-tipo="producto" data-id="{{ $p->id }}" data-nombre="{{ mb_strtolower($p->nombre) }}"
                         data-unidad="{{ $p->unidad }}" data-min="{{ (int) $p->stock_minimo }}" data-stock-global="{{ (int) $p->stock_actual }}"
                         data-stocks='@json($stocksBySuc)'
                         onclick='agregarItem(@json($itemProd))' role="button" tabindex="0">
                        <span class="tpv-prod-qty" aria-hidden="true"></span>
                        <span class="tpv-prod-ico producto"><i class="bi bi-box-seam"></i></span>
                        <div class="nombre">{{ $p->nombre }}</div>
                        <div class="meta tpv-prod-stock-lbl {{ $stockSucActual <= 0 || $stockSucActual <= $p->stock_minimo ? 'stock-bajo' : '' }}">
                            @if($stockSucActual <= 0)
                                Sin stock
                            @elseif($stockSucActual <= $p->stock_minimo)
                                {{ $stockSucActual }} {{ $p->unidad }} (bajo)
                            @else
                                {{ $stockSucActual }} {{ $p->unidad }} disp.
                            @endif
                        </div>
                        <div class="precio">{{ $sim }} {{ number_format($p->precio_venta, 2) }}</div>
                    </div>
                @endforeach
            </div>
            <div class="tpv-no-results" id="no-res-productos">Sin productos que coincidan con tu búsqueda.</div>
        </div>
    </div>

    {{-- Carrito --}}
    <div class="tpv-cart-col" id="tpv-carrito">
        <form method="POST" action="{{ route('ventas.store') }}" id="formVenta">
            @csrf
            @if(!empty($citaCobro))
                <input type="hidden" name="cita_id" value="{{ $citaCobro->id }}">
            @endif
            <div class="cart">
                <div class="cart-header-fixed">
                    <div class="cart-title-row">
                        <h4><i class="bi bi-cart3 text-spa-primary"></i> Carrito <span id="contador" class="spa-badge">0</span></h4>
                        <button type="button" id="btnVaciar" class="cart-clear-btn" onclick="vaciarCarrito()">
                            <i class="bi bi-trash3"></i> Vaciar
                        </button>
                    </div>

                    @if(!empty($citaCobro))
                        <div class="tpv-cita-banner">
                            <i class="bi bi-calendar-check-fill" style="margin-top:2px;flex-shrink:0"></i>
                            <div style="min-width:0;flex:1">
                                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                    <strong>Cita #{{ $citaCobro->id }}</strong>
                                    <a href="{{ route('citas.show', $citaCobro) }}">Ver cita</a>
                                </div>
                                <div>{{ $citaCobro->fecha->format('d/m/Y') }} · {{ substr((string) $citaCobro->hora_inicio, 0, 5) }}</div>
                            </div>
                        </div>
                    @endif

                    <div id="tpv-error-box" class="tpv-error-box" role="alert">
                        <i class="bi bi-exclamation-triangle-fill" style="margin-top:1px;flex-shrink:0"></i>
                        <span id="tpv-error-text"></span>
                    </div>

                    @if($sucursales->isNotEmpty())
                        <div class="mb-2" id="tpv-sucursal-box">
                            <div class="spa-label-row" style="min-height:18px;margin-bottom:.25rem">
                                <label class="form-label mb-0" style="font-size:.76rem">
                                    <i class="bi bi-building text-spa-primary"></i> Sucursal (stock)
                                </label>
                            </div>
                            @if($sucursales->count() <= 6)
                                <div class="spa-pill-group">
                                    @foreach($sucursales as $s)
                                        @php $sc = $s->color ?: '#7a3d5e'; @endphp
                                        <label class="spa-radio-pill" style="--pill-color: {{ $sc }}">
                                            <input type="radio" name="cabina_id" value="{{ $s->id }}"
                                                   data-nombre="{{ $s->nombre }}"
                                                   {{ (int) $sucursalDefaultId === (int) $s->id ? 'checked' : '' }}
                                                   onchange="cambiarSucursalTPV()">
                                            <span><span class="spa-branch-dot" style="--branch-color: {{ $sc }}"></span>{{ $s->nombre }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text" title="Sucursal de venta y stock"><i class="bi bi-building text-spa-primary"></i></span>
                                    <select name="cabina_id" id="cabina_id" class="form-select form-select-sm" onchange="cambiarSucursalTPV()">
                                        @foreach($sucursales as $s)
                                            <option value="{{ $s->id }}" {{ (int) $sucursalDefaultId === (int) $s->id ? 'selected' : '' }}>
                                                Sucursal: {{ $s->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="mb-2" id="tpv-cliente-box">
                        @php
                            $clientePreseleccionado = old('cliente_id', $citaCobro?->cliente_id);
                            $tpvClientesJson = $clientes->map(fn ($cl) => [
                                'id'       => (int) $cl->id,
                                'nombre'   => trim($cl->nombre . ' ' . $cl->apellido),
                                'telefono' => $cl->telefono ?? '',
                                'email'    => $cl->email ?? '',
                                'alergias' => $cl->alergias ?? '',
                            ])->values();
                        @endphp
                        <div class="spa-label-row" style="min-height:18px;margin-bottom:.25rem">
                            <label class="form-label mb-0" style="font-size:.76rem">
                                <i class="bi bi-person text-spa-primary"></i> Cliente
                            </label>
                            @if(empty($citaCobro))
                                <a href="{{ route('clientes.create') }}" class="text-decoration-none" style="font-size:.72rem;font-weight:700;color:var(--spa-primary-dark)">
                                    <i class="bi bi-person-plus"></i> Nuevo cliente
                                </a>
                            @endif
                        </div>
                        <div class="spa-client-wrap" id="tpv-client-picker">
                            <input type="hidden" name="cliente_id" id="cliente_id" data-cp-input value="{{ $clientePreseleccionado }}">

                            <div class="spa-client-selected d-none" data-cp-selected>
                                <div class="spa-client-avatar" data-cp-avatar>—</div>
                                <div class="spa-client-selected-main">
                                    <div class="spa-client-selected-name" data-cp-name>—</div>
                                    <div class="spa-client-selected-meta" data-cp-meta></div>
                                </div>
                                @if(empty($citaCobro))
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <button type="button" class="btn btn-spa-secondary btn-sm py-1 px-2" style="font-size:.72rem" data-cp-change title="Cambiar cliente">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" style="font-size:.72rem" data-cp-remove title="Dejar como cliente eventual">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                @else
                                    <span class="spa-badge" style="font-size:.66rem"><i class="bi bi-lock"></i> Cita</span>
                                @endif
                            </div>

                            <div data-cp-search-area class="{{ !empty($citaCobro) ? 'd-none' : '' }}">
                                <div class="spa-search-box">
                                    <i class="bi bi-search spa-search-ico"></i>
                                    <input type="text" class="form-control form-control-sm" autocomplete="off"
                                           placeholder="Buscar cliente o dejar eventual..."
                                           data-cp-search role="combobox" aria-expanded="false" aria-autocomplete="list">
                                    <button type="button" class="spa-search-clear d-none" data-cp-clear aria-label="Limpiar búsqueda">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                                <div class="spa-client-dropdown d-none" data-cp-dropdown role="listbox">
                                    <div class="spa-client-dd-head">
                                        <span data-cp-count>Clientes</span>
                                    </div>
                                    <div class="spa-client-dd-list" data-cp-list></div>
                                </div>
                            </div>

                            <div class="spa-allergy-note d-none" data-cp-allergy>
                                <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0"></i>
                                <div><strong>Alergias / contraindicaciones:</strong> <span data-cp-allergy-text></span></div>
                            </div>
                        </div>
                        <div class="d-none mt-2 p-2 rounded border" id="tpv-planes-activos"
                             style="background:#FFF8E7;border-color:#F0C36D !important;font-size:.76rem;color:#6E4B00">
                        </div>
                        @if(!empty($citaCobro))
                            <small class="text-spa-muted d-block mt-1" style="font-size:.7rem"><i class="bi bi-lock"></i> Cliente fijado según la cita #{{ $citaCobro->id }}.</small>
                        @endif
                    </div>
                </div>

                <div class="cart-scroll-body" id="cart-scroll-body">
                    <div class="cart-items" id="cart-items">
                        <div id="vacio" style="text-align:center;color:var(--spa-muted);padding:1.25rem .75rem;font-size:.84rem">
                            <i class="bi bi-cart-x" style="font-size:1.75rem;opacity:.38"></i>
                            <p style="margin:.35rem 0 0">Toca servicios o productos para agregarlos</p>
                        </div>
                    </div>

                    <div class="cart-pay-section">
                        <input type="hidden" name="metodo_pago" id="metodo_pago" value="{{ old('metodo_pago', $metodosActivos[0]['key'] ?? 'efectivo') }}">
                        <div class="tpv-pay-methods" role="group" aria-label="Método de pago">
                            @php
                                $metodosKeys = array_column($metodosActivos, 'key');
                                $metodosPermitidosUI = $permiteMixto ? array_merge($metodosKeys, ['mixto']) : $metodosKeys;
                                $metodoDefaultUI = $metodosKeys[0] ?? 'efectivo';
                                $metodoIni = in_array(old('metodo_pago', $metodoDefaultUI), $metodosPermitidosUI, true)
                                    ? old('metodo_pago', $metodoDefaultUI)
                                    : $metodoDefaultUI;
                            @endphp
                            @foreach($metodosActivos as $m)
                                <button type="button"
                                        class="tpv-pay-chip {{ $metodoIni === $m['key'] ? 'active' : '' }}"
                                        data-metodo="{{ $m['key'] }}"
                                        onclick="seleccionarMetodoPago('{{ $m['key'] }}', this)">
                                    <i class="bi {{ $m['ico'] }}"></i>
                                    <span>{{ $m['label'] }}</span>
                                </button>
                            @endforeach
                            @if($permiteMixto)
                                <button type="button"
                                        class="tpv-pay-chip {{ $metodoIni === 'mixto' ? 'active' : '' }}"
                                        data-metodo="mixto"
                                        onclick="seleccionarMetodoPago('mixto', this)">
                                    <i class="bi bi-pie-chart"></i>
                                    <span>Mixto</span>
                                </button>
                            @endif
                        </div>

                        <div id="pagos-mixtos-panel" class="mixto-panel" style="display:none">
                            <div class="mixto-head">
                                <span class="mixto-head-title"><i class="bi bi-pie-chart-fill text-spa-primary"></i> Pago mixto</span>
                                <div class="mixto-head-actions">
                                    <button type="button" id="btnAutoDividir" class="mixto-toggle-btn" role="switch" aria-checked="false"
                                            onclick="toggleAutoDividir()" title="Activa para dividir automáticamente el total entre la cantidad de pagos">
                                        <i class="bi bi-circle"></i>
                                        <span id="btnAutoDividirTexto">Dividir ÷2</span>
                                    </button>
                                    <button type="button" class="mixto-mini-btn" onclick="agregarFilaPago()">
                                        <i class="bi bi-plus-lg"></i> Pago
                                    </button>
                                </div>
                            </div>
                            <div id="mixto-rows" class="mixto-rows"></div>
                            <div class="mixto-resumen">
                                <span>Asignado: <strong id="mixto-asignado">{{ $sim }} 0.00</strong></span>
                                <span id="mixto-restante" class="mixto-err">Falta: {{ $sim }} 0.00</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="cart-sticky-pay">
                    <div class="totales">
                        <div class="line"><span>Subtotal</span><strong id="t-sub">{{ $sim }} 0.00</strong></div>
                        <div class="line desc-line">
                            <label for="descuento"><i class="bi bi-tag"></i> Descuento</label>
                            <div class="desc-inline-wrap">
                                <span class="sim">{{ $sim }}</span>
                                <input type="number" name="descuento" id="descuento" step="0.10" min="0" value="{{ old('descuento', 0) }}" oninput="calcular()">
                            </div>
                        </div>
                        @if(!$configImpuesto['incluido'] && $configImpuesto['porcentaje'] > 0)
                            <div class="line">
                                <span>{{ $configImpuesto['nombre'] }} ({{ rtrim(rtrim(number_format($configImpuesto['porcentaje'], 2, '.', ''), '0'), '.') }}%)</span>
                                <strong id="t-imp">{{ $sim }} 0.00</strong>
                            </div>
                        @endif
                        <div class="line grand"><span>Total</span><strong id="t-total">{{ $sim }} 0.00</strong></div>
                        @if($configImpuesto['incluido'] && $configImpuesto['porcentaje'] > 0)
                            <div style="font-size:.68rem;color:var(--spa-muted);text-align:right;margin-top:.1rem">
                                Incluye {{ $configImpuesto['nombre'] }} ({{ rtrim(rtrim(number_format($configImpuesto['porcentaje'], 2, '.', ''), '0'), '.') }}%)
                            </div>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-spa-primary btn-block" id="btnCobrar" disabled>
                        <i class="bi bi-check-circle"></i> <span id="btnCobrarTexto">Cobrar</span>
                    </button>
                </div>
            </div>

            <div id="items-container"></div>
        </form>
    </div>
</div>

{{-- Barra flotante de pasos en móvil/tablet (sobre .tpv-mobile-bar) --}}
<nav class="spa-float-nav d-lg-none" id="tpv-float-nav" data-spa-float-nav style="bottom: calc(68px + env(safe-area-inset-bottom, 0px) + var(--spa-kb-gap, 0px))">
    <button type="button" class="spa-float-step is-active" data-spa-jump="#tpv-catalogo">
        <span class="num">1</span> Catálogo
    </button>
    <button type="button" class="spa-float-step" id="tpv-step-cliente" data-spa-jump="#tpv-cliente-box">
        <span class="num">2</span> Cliente
    </button>
    <button type="button" class="spa-float-step" id="tpv-step-carrito" data-spa-jump="#cart-scroll-body">
        <span class="num">3</span> Carrito
    </button>
</nav>

{{-- Mini botón flotante circular en escritorio (equivalente a #cf-mini-sel) --}}
<button type="button" class="spa-mini-fab d-none d-lg-inline-flex" id="tpv-mini-cart" data-spa-jump="#tpv-carrito" title="Ir al carrito (0)" aria-label="Ir al carrito (0)">
    <i class="bi bi-cart3"></i>
    <span class="spa-mini-fab-cnt" id="tpv-mini-cnt">0</span>
</button>

{{-- Barra fija inferior en móvil/tablet para cobrar sin scroll --}}
<div class="tpv-mobile-bar">
    <div style="min-width:0">
        <div style="font-size:.72rem;color:var(--spa-muted);line-height:1.1">
            <span id="mobile-contador">0</span> ítem(s)
        </div>
        <div class="tabular-nums" style="font-weight:800;font-size:1.05rem;color:var(--spa-secondary);line-height:1.2" id="mobile-total">
            {{ $sim }} 0.00
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-spa-secondary" onclick="document.getElementById('formVenta').scrollIntoView({behavior:'smooth',block:'start'})">
            <i class="bi bi-cart3"></i> Carrito
        </button>
        <button type="button" class="btn btn-sm btn-spa-primary" id="btnCobrarMobile" disabled onclick="document.getElementById('formVenta').requestSubmit()">
            <i class="bi bi-check-circle"></i> Cobrar
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const CONFIG_IMP = @json($configImpuesto);
    const ITEMS_INICIALES = @json($itemsIniciales ?? []);
    const OLD_PAGOS = @json(old('pagos'));
    const METODOS_ACTIVOS = @json($metodosActivos ?? []);
    const METODOS_KEYS = METODOS_ACTIVOS.map(m => m.key);
    const METODOS_MAP = new Map(METODOS_ACTIVOS.map(m => [m.key, m]));
    const PERMITE_MIXTO = @json((bool) ($permiteMixto ?? false));
    const PRIMER_METODO = METODOS_KEYS[0] || 'efectivo';
    const SEGUNDO_METODO = METODOS_KEYS[1] || PRIMER_METODO;
    const SIM = CONFIG_IMP.simbolo;
    let tabActiva = 'servicios';
    let carrito = Array.isArray(ITEMS_INICIALES) ? [...ITEMS_INICIALES] : [];
    let pagosMixtos = (Array.isArray(OLD_PAGOS) && OLD_PAGOS.length >= 2)
        ? OLD_PAGOS.map(p => ({
            metodo: METODOS_KEYS.includes(p.metodo) ? p.metodo : PRIMER_METODO,
            monto: p.monto ?? '',
            fijo: String(p.monto ?? '').trim() !== '',
        }))
        : [
            { metodo: PRIMER_METODO, monto: '', fijo: false },
            { metodo: SEGUNDO_METODO, monto: '', fijo: false },
        ];
    let autoDividirMixto = false;
    let totalActual = 0;

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function mostrarError(msg) {
        const box = document.getElementById('tpv-error-box');
        const txt = document.getElementById('tpv-error-text');
        if (box && txt) {
            txt.textContent = msg;
            box.classList.add('show');
        }
        if (window.SpaUI) window.SpaUI.toast(msg, 'error', 3600);
    }

    function ocultarError() {
        const box = document.getElementById('tpv-error-box');
        if (box) box.classList.remove('show');
    }

    function cambiarTab(tab, btn) {
        tabActiva = tab;
        document.querySelectorAll('.tpv-tab').forEach(t => t.classList.remove('active'));
        btn.classList.add('active');
        const ts = document.getElementById('tab-servicios');
        const tp = document.getElementById('tab-productos');
        if (ts) ts.style.display = tab === 'servicios' ? '' : 'none';
        if (tp) tp.style.display = tab === 'productos' ? '' : 'none';
        document.getElementById('busqueda').value = '';
        filtrarProductos();
    }

    const inputBusqueda = document.getElementById('busqueda');
    const btnClearBusqueda = document.getElementById('busqueda-clear');
    inputBusqueda.addEventListener('input', filtrarProductos);
    btnClearBusqueda.addEventListener('click', () => {
        inputBusqueda.value = '';
        filtrarProductos();
        inputBusqueda.focus();
    });

    function filtrarProductos() {
        const norm = (s) => (window.SpaUI ? window.SpaUI.normalizarTexto(s) : String(s || '').toLowerCase().trim());
        const q = norm(inputBusqueda.value);
        btnClearBusqueda.classList.toggle('show', q.length > 0);
        ['servicios', 'productos'].forEach(tab => {
            const grid = document.getElementById('grid-' + tab);
            const empty = document.getElementById('no-res-' + tab);
            if (!grid) return;
            let visibles = 0;
            grid.querySelectorAll('.tpv-prod').forEach(el => {
                const match = !q || norm(el.dataset.nombre).includes(q);
                el.style.display = match ? '' : 'none';
                if (match) visibles++;
            });
            if (empty) empty.style.display = visibles === 0 && q.length > 0 ? 'block' : 'none';
        });
    }

    // Permitir activar tarjetas con teclado (Enter / Espacio)
    document.querySelectorAll('.tpv-prod[role="button"]').forEach(card => {
        card.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                card.click();
            }
        });
    });

    function iconoTipoClass(tipo) {
        if (tipo === 'servicio') return 'bi-flower2';
        if (tipo === 'producto') return 'bi-box-seam';
        return 'bi-dot';
    }

    function sucursalSeleccionadaId() {
        const radio = document.querySelector('input[name="cabina_id"]:checked');
        if (radio) return String(radio.value);
        const sel = document.getElementById('cabina_id');
        return sel ? String(sel.value) : '';
    }

    function sucursalSeleccionadaNombre() {
        const radio = document.querySelector('input[name="cabina_id"]:checked');
        if (radio) return radio.dataset.nombre || 'la sucursal';
        const sel = document.getElementById('cabina_id');
        if (!sel || sel.selectedIndex < 0) return 'la sucursal';
        return sel.options[sel.selectedIndex].text.replace(/^Sucursal:\s*/i, '');
    }

    function stockDisponibleItem(it) {
        if (!it || it.tipo !== 'producto') return Infinity;
        const sucId = sucursalSeleccionadaId();
        if (sucId && it.stocks && Object.prototype.hasOwnProperty.call(it.stocks, sucId)) {
            return Math.max(0, parseInt(it.stocks[sucId], 10) || 0);
        }
        return Math.max(0, parseInt(it.stockGlobal ?? it.stock ?? 0, 10) || 0);
    }

    function actualizarTarjetasStock() {
        const sucId = sucursalSeleccionadaId();
        document.querySelectorAll('#grid-productos .tpv-prod').forEach(card => {
            let stocks = {};
            try { stocks = JSON.parse(card.dataset.stocks || '{}'); } catch (e) { stocks = {}; }
            const disp = (sucId && Object.prototype.hasOwnProperty.call(stocks, sucId))
                ? (parseInt(stocks[sucId], 10) || 0)
                : (parseInt(card.dataset.stockGlobal || '0', 10) || 0);
            const min = parseInt(card.dataset.min || '0', 10) || 0;
            const unidad = card.dataset.unidad || 'u';
            const lbl = card.querySelector('.tpv-prod-stock-lbl');
            card.classList.toggle('no-stock', disp <= 0);
            if (lbl) {
                lbl.classList.toggle('stock-bajo', disp <= 0 || disp <= min);
                if (disp <= 0) lbl.textContent = 'Sin stock';
                else if (disp <= min) lbl.textContent = disp + ' ' + unidad + ' (bajo)';
                else lbl.textContent = disp + ' ' + unidad + ' disp.';
            }
        });
    }

    function validarStockCarrito() {
        for (let i = 0; i < carrito.length; i++) {
            const it = carrito[i];
            if (it.tipo !== 'producto') continue;
            const disp = stockDisponibleItem(it);
            if (disp <= 0) {
                return `Sin stock de "${it.descripcion}" en ${sucursalSeleccionadaNombre()}.`;
            }
            if ((parseFloat(it.cantidad) || 0) > disp) {
                return `Solo hay ${disp} ${it.unidad || 'unidad(es)'} disponibles de "${it.descripcion}" en ${sucursalSeleccionadaNombre()}.`;
            }
        }
        return null;
    }

    function cambiarSucursalTPV() {
        actualizarTarjetasStock();
        const err = validarStockCarrito();
        if (err) mostrarError(err);
        else ocultarError();
        render();
    }

    function agregarItem(it) {
        const existente = carrito.find(c => c.tipo === it.tipo && c.id === it.id);
        if (it.tipo === 'producto') {
            const disp = stockDisponibleItem(it);
            const actual = existente ? (parseInt(existente.cantidad, 10) || 0) : 0;
            if (disp <= 0) {
                mostrarError(`Sin stock disponible de "${it.descripcion}" en ${sucursalSeleccionadaNombre()}.`);
                return;
            }
            if (actual + 1 > disp) {
                mostrarError(`No puedes añadir más de ${disp} ${it.unidad || 'unidad(es)'} de "${it.descripcion}" (stock en ${sucursalSeleccionadaNombre()}).`);
                return;
            }
        }
        if (existente) existente.cantidad++;
        else carrito.push({ ...it, cantidad: 1 });
        ocultarError();
        render();
        if (window.SpaUI) {
            const cant = existente ? existente.cantidad : 1;
            window.SpaUI.toast(cant > 1 ? `${it.descripcion} (×${cant})` : `Agregado: ${it.descripcion}`, 'ok', 1800);
        }
    }

    function quitarItem(idx) {
        carrito.splice(idx, 1);
        ocultarError();
        render();
    }

    function vaciarCarrito() {
        if (carrito.length === 0) return;
        carrito = [];
        ocultarError();
        render();
    }

    function stepCantidad(idx, delta) {
        if (!carrito[idx]) return;
        const nuevo = Math.round((parseFloat(carrito[idx].cantidad) + delta) * 100) / 100;
        cambiarCantidad(idx, nuevo);
    }

    function cambiarCantidad(idx, val) {
        const item = carrito[idx];
        if (!item) return;
        let v = parseFloat(val) || 0;
        if (item.tipo === 'producto') {
            v = Math.round(v);
        }
        if (item.tipo === 'producto') {
            const disp = stockDisponibleItem(item);
            if (v > disp) {
                item.cantidad = disp > 0 ? disp : 1;
                mostrarError(`No puedes añadir más de ${disp} ${item.unidad || 'unidad(es)'} de "${item.descripcion}" (stock en ${sucursalSeleccionadaNombre()}).`);
                render();
                return;
            }
        }
        if (v <= 0) quitarItem(idx);
        else { item.cantidad = v; ocultarError(); render(); }
    }

    function sincronizarBadgesCatalogo() {
        document.querySelectorAll('.tpv-prod').forEach(card => {
            const tipo = card.dataset.tipo;
            const id = card.dataset.id;
            const items = carrito.filter(c => c.tipo === tipo && String(c.id) === String(id));
            const totalQty = items.reduce((s, c) => s + (parseFloat(c.cantidad) || 0), 0);
            const qtyEl = card.querySelector('.tpv-prod-qty');
            if (items.length > 0 && qtyEl) {
                card.classList.add('in-cart');
                qtyEl.textContent = '×' + totalQty;
            } else {
                card.classList.remove('in-cart');
                if (qtyEl) qtyEl.textContent = '';
            }
        });
    }

    function render() {
        const cont = document.getElementById('cart-items');
        cont.innerHTML = '';

        if (carrito.length === 0) {
            cont.innerHTML = `
                <div id="vacio" style="text-align:center;color:var(--spa-muted);padding:1.6rem 1rem;font-size:.86rem">
                    <i class="bi bi-cart-x" style="font-size:1.85rem;opacity:.38"></i>
                    <p style="margin:.45rem 0 0">Toca servicios o productos para agregarlos</p>
                </div>
            `;
        } else {
            carrito.forEach((it, idx) => {
                const esEntero = it.tipo === 'producto';
                const maxStock = it.tipo === 'producto' ? stockDisponibleItem(it) : null;
                const stockWarn = (it.tipo === 'producto' && (maxStock <= 0 || it.cantidad > maxStock))
                    ? `<div class="text-danger" style="font-size:.69rem;font-weight:700">Stock disp. en ${esc(sucursalSeleccionadaNombre())}: ${maxStock}</div>`
                    : '';
                const extra = it.tipo === 'producto' ? ` · Disp: ${maxStock}` : '';
                const subLinea = (parseFloat(it.precio) * parseFloat(it.cantidad)).toFixed(2);
                const el = document.createElement('div');
                el.className = 'cart-item';
                const maxAttr = (it.tipo === 'producto' && maxStock > 0) ? `max="${maxStock}"` : '';
                const plusDisabled = (it.tipo === 'producto' && it.cantidad >= maxStock) ? 'disabled style="opacity:.4;cursor:not-allowed"' : '';
                const qtyHtml = `<div class="d-flex align-items-center gap-1">
                            <div class="cart-qty-ctrl">
                                <button type="button" class="cart-qty-btn" onclick="stepCantidad(${idx}, -1)" aria-label="Restar uno">−</button>
                                <input type="number" min="${esEntero ? '1' : '0.01'}" ${maxAttr} step="${esEntero ? '1' : '0.01'}" value="${it.cantidad}"
                                       onchange="cambiarCantidad(${idx}, this.value)" aria-label="Cantidad">
                                <button type="button" class="cart-qty-btn" onclick="stepCantidad(${idx}, 1)" aria-label="Sumar uno" ${plusDisabled}>+</button>
                            </div>
                            <button type="button" class="cart-btn-del" onclick="quitarItem(${idx})" title="Quitar ítem" aria-label="Quitar ítem">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </div>`;
                el.innerHTML = `
                    <div class="cart-item-top">
                        <div class="cart-item-name">
                            <i class="bi ${iconoTipoClass(it.tipo)}"></i>
                            <span>${esc(it.descripcion)}${stockWarn}</span>
                        </div>
                        <div class="cart-item-subtotal">${SIM} ${subLinea}</div>
                    </div>
                    <div class="cart-item-bottom">
                        <span class="cart-item-unit">${SIM} ${Number(it.precio).toFixed(2)} c/u${extra}</span>
                        ${qtyHtml}
                    </div>
                `;
                cont.appendChild(el);
            });
        }

        const totalUnidades = carrito.length;
        document.getElementById('contador').textContent = totalUnidades;
        document.getElementById('btnVaciar').classList.toggle('show', totalUnidades > 0);
        document.getElementById('btnCobrar').disabled = totalUnidades === 0;
        const mobCont = document.getElementById('mobile-contador');
        const mobBtn = document.getElementById('btnCobrarMobile');
        if (mobCont) mobCont.textContent = totalUnidades;
        if (mobBtn) mobBtn.disabled = totalUnidades === 0;
        const miniCart = document.getElementById('tpv-mini-cart');
        const miniCnt = document.getElementById('tpv-mini-cnt');
        if (miniCnt) miniCnt.textContent = totalUnidades;
        if (miniCart) {
            miniCart.classList.toggle('has-items', totalUnidades > 0);
            miniCart.setAttribute('title', `Ir al carrito (${totalUnidades})`);
            miniCart.setAttribute('aria-label', `Ir al carrito (${totalUnidades})`);
            if (totalUnidades > 0) {
                miniCart.classList.add('is-pop');
                setTimeout(() => miniCart.classList.remove('is-pop'), 220);
            }
        }
        syncTpvSteps();

        sincronizarBadgesCatalogo();
        calcular();
        sincronizarItems();
    }

    function calcular() {
        const sub = carrito.reduce((s, it) => s + (it.precio * it.cantidad), 0);
        const desc = Math.max(0, parseFloat(document.getElementById('descuento').value) || 0);
        const base = Math.max(0, sub - desc);
        const imp = CONFIG_IMP.incluido ? 0 : Math.round((base * (CONFIG_IMP.porcentaje / 100)) * 100) / 100;
        const total = Math.round((base + imp) * 100) / 100;
        totalActual = total;

        document.getElementById('t-sub').textContent = SIM + ' ' + sub.toFixed(2);
        const elImp = document.getElementById('t-imp');
        if (elImp) elImp.textContent = SIM + ' ' + imp.toFixed(2);
        document.getElementById('t-total').textContent = SIM + ' ' + total.toFixed(2);
        const mobTotal = document.getElementById('mobile-total');
        if (mobTotal) mobTotal.textContent = SIM + ' ' + total.toFixed(2);
        const btnTxt = document.getElementById('btnCobrarTexto');
        if (btnTxt) btnTxt.textContent = carrito.length > 0 ? ('Cobrar · ' + SIM + ' ' + total.toFixed(2)) : 'Cobrar';

        if (document.getElementById('metodo_pago').value === 'mixto' && autoDividirMixto) {
            aplicarDivisionEquitativa();
            sincronizarInputsMixto();
        }
        actualizarResumenMixto();
    }

    function sincronizarItems() {
        const cont = document.getElementById('items-container');
        cont.innerHTML = '';
        carrito.forEach((it, idx) => {
            cont.innerHTML += `
                <input type="hidden" name="items[${idx}][tipo]" value="${esc(it.tipo)}">
                <input type="hidden" name="items[${idx}][referencia_id]" value="${esc(it.id)}">
                <input type="hidden" name="items[${idx}][profesional_id]" value="${esc(it.profesional_id || '')}">
                <input type="hidden" name="items[${idx}][descripcion]" value="${esc(it.descripcion)}">
                <input type="hidden" name="items[${idx}][cantidad]" value="${it.cantidad}">
                <input type="hidden" name="items[${idx}][precio_unitario]" value="${it.precio}">
            `;
        });
    }

    function seleccionarMetodoPago(metodo, btn) {
        document.getElementById('metodo_pago').value = metodo;
        document.querySelectorAll('.tpv-pay-chip').forEach(c => c.classList.remove('active'));
        if (btn) btn.classList.add('active');
        ocultarError();
        togglePagoMixto();
    }

    function togglePagoMixto() {
        const metodo = document.getElementById('metodo_pago').value;
        const esMixto = metodo === 'mixto';

        const panel = document.getElementById('pagos-mixtos-panel');
        panel.style.display = esMixto ? '' : 'none';
        if (esMixto) {
            if (autoDividirMixto) {
                aplicarDivisionEquitativa();
            }
            renderFilasPago();
        } else {
            document.getElementById('mixto-rows').innerHTML = '';
        }
    }

    // En Bolivia la moneda mínima en efectivo es 0.10 Bs (10 centavos).
    // Reparte en múltiplos de 0.10 Bs; si hubiera centavos residuales (< 0.10),
    // los asigna a una fila QR si existe (donde sí se admiten centavos exactos).
    function repartirCentavosEnIndices(totalCents, indices) {
        const n = indices.length;
        if (n === 0) return;
        if (totalCents <= 0) {
            indices.forEach(i => { pagosMixtos[i].monto = ''; });
            return;
        }
        const totalDecimos = Math.floor(totalCents / 10);
        const residuoCents = totalCents - (totalDecimos * 10);
        const baseDecimos = Math.floor(totalDecimos / n);
        const extraDecimos = totalDecimos - (baseDecimos * n);
        const posQR = indices.findIndex(i => pagosMixtos[i].metodo === 'qr');
        const posNoEf = posQR >= 0 ? posQR : indices.findIndex(i => {
            const meta = METODOS_MAP.get(pagosMixtos[i].metodo);
            return meta ? !meta.es_efectivo : false;
        });
        const posResiduo = posNoEf >= 0 ? posNoEf : 0;

        indices.forEach((idx, pos) => {
            let cents = (baseDecimos + (pos < extraDecimos ? 1 : 0)) * 10;
            if (pos === posResiduo && residuoCents > 0) {
                cents += residuoCents;
            }
            pagosMixtos[idx].monto = cents > 0 ? (cents / 100).toFixed(2) : '';
        });
    }

    function aplicarDivisionEquitativa() {
        const n = pagosMixtos.length;
        if (n < 1) return;
        pagosMixtos.forEach(p => { p.fijo = false; });
        if (totalActual <= 0) {
            pagosMixtos.forEach(p => { p.monto = ''; });
            return;
        }
        const indices = pagosMixtos.map((_, i) => i);
        repartirCentavosEnIndices(Math.round(totalActual * 100), indices);
    }

    function recalcularRestoDesde(idxEditado) {
        if (totalActual <= 0) return;
        const totalCents = Math.round(totalActual * 100);
        const otrosIndices = [];
        for (let i = 0; i < pagosMixtos.length; i++) {
            if (i !== idxEditado) otrosIndices.push(i);
        }
        if (otrosIndices.length === 0) return;

        // Con 2 pagos: siempre actualizar el otro pago con el resto exacto
        if (pagosMixtos.length === 2) {
            const other = otrosIndices[0];
            pagosMixtos[other].fijo = false;
            const valCents = Math.round((parseFloat(pagosMixtos[idxEditado].monto) || 0) * 100);
            const restoCents = totalCents - valCents;
            pagosMixtos[other].monto = restoCents > 0 ? (restoCents / 100).toFixed(2) : '';
            return;
        }

        // Con 3+ pagos: repartir el resto entre las filas NO fijadas manualmente
        const libres = otrosIndices.filter(i => !pagosMixtos[i].fijo);
        if (libres.length === 0) return;

        const sumaFijosCents = pagosMixtos.reduce((sum, p, i) => {
            if (i === idxEditado || p.fijo) {
                return sum + Math.round((parseFloat(p.monto) || 0) * 100);
            }
            return sum;
        }, 0);
        const restoCents = totalCents - sumaFijosCents;
        repartirCentavosEnIndices(restoCents, libres);
    }

    function sincronizarToggleAutoDividir() {
        const btn = document.getElementById('btnAutoDividir');
        const txt = document.getElementById('btnAutoDividirTexto');
        if (!btn || !txt) return;
        btn.classList.toggle('is-on', autoDividirMixto);
        btn.setAttribute('aria-checked', autoDividirMixto ? 'true' : 'false');
        const ico = btn.querySelector('i');
        if (ico) ico.className = autoDividirMixto ? 'bi bi-check-circle-fill' : 'bi bi-circle';
        txt.textContent = 'Dividir ÷' + pagosMixtos.length;
    }

    function sincronizarInputsMixto(omitIdx = -1) {
        document.querySelectorAll('#mixto-rows .mixto-monto').forEach((inp, idx) => {
            if (pagosMixtos[idx] === undefined) return;
            if (idx !== omitIdx) {
                inp.value = pagosMixtos[idx].monto;
            }
            const esAuto = autoDividirMixto || (!pagosMixtos[idx].fijo && String(pagosMixtos[idx].monto || '') !== '');
            inp.classList.toggle('is-auto', esAuto);
        });
    }

    function toggleAutoDividir() {
        autoDividirMixto = !autoDividirMixto;
        ocultarError();
        if (autoDividirMixto) {
            aplicarDivisionEquitativa();
            renderFilasPago();
        } else {
            sincronizarToggleAutoDividir();
            sincronizarInputsMixto();
        }
    }

    function completarRestante(idx) {
        autoDividirMixto = false;
        const otros = pagosMixtos.reduce((s, p, i) => i === idx ? s : s + (parseFloat(p.monto) || 0), 0);
        const resto = Math.round((totalActual - otros) * 100) / 100;
        pagosMixtos[idx].monto = resto > 0 ? resto.toFixed(2) : '';
        pagosMixtos[idx].fijo = resto > 0;
        ocultarError();
        renderFilasPago();
    }

    function completarSiguienteVacio() {
        const idxVacio = pagosMixtos.findIndex(p => !(parseFloat(p.monto) > 0));
        completarRestante(idxVacio >= 0 ? idxVacio : pagosMixtos.length - 1);
    }

    function agregarFilaPago() {
        const ultimo = pagosMixtos[pagosMixtos.length - 1]?.metodo;
        const idxUlt = METODOS_KEYS.indexOf(ultimo);
        const siguiente = METODOS_KEYS[(idxUlt + 1) % METODOS_KEYS.length] || PRIMER_METODO;
        pagosMixtos.push({ metodo: siguiente, monto: '', fijo: false });
        if (autoDividirMixto) {
            aplicarDivisionEquitativa();
        }
        ocultarError();
        renderFilasPago();
    }

    function quitarFilaPago(idx) {
        if (pagosMixtos.length <= 2) return;
        pagosMixtos.splice(idx, 1);
        if (autoDividirMixto) {
            aplicarDivisionEquitativa();
        }
        ocultarError();
        renderFilasPago();
    }

    function actualizarMetodoMixto(idx, metodo) {
        pagosMixtos[idx].metodo = metodo;
        if (autoDividirMixto) {
            aplicarDivisionEquitativa();
        }
        ocultarError();
        renderFilasPago();
    }

    function actualizarPago(idx, campo, valor) {
        if (campo === 'monto') {
            if (autoDividirMixto) {
                autoDividirMixto = false;
                pagosMixtos.forEach(p => { p.fijo = false; });
                sincronizarToggleAutoDividir();
            }
            pagosMixtos[idx].monto = valor;
            pagosMixtos[idx].fijo = String(valor ?? '').trim() !== '';
            recalcularRestoDesde(idx);
            sincronizarInputsMixto(idx);
        } else {
            pagosMixtos[idx][campo] = valor;
        }
        ocultarError();
        actualizarResumenMixto();
    }

    function renderFilasPago() {
        if (document.getElementById('metodo_pago').value !== 'mixto') return;

        const cont = document.getElementById('mixto-rows');
        cont.innerHTML = '';
        const puedeEliminar = pagosMixtos.length > 2;
        sincronizarToggleAutoDividir();

        pagosMixtos.forEach((p, idx) => {
            const row = document.createElement('div');
            row.className = 'mixto-row';
            const delBtn = puedeEliminar
                ? `<button type="button" class="mixto-del-btn" onclick="quitarFilaPago(${idx})" title="Quitar pago" aria-label="Quitar pago">×</button>`
                : '';
            const esAuto = autoDividirMixto || (!p.fijo && String(p.monto || '') !== '');
            const metaMetodo = METODOS_MAP.get(p.metodo);
            const stepVal = metaMetodo?.step || '0.01';
            const minVal = metaMetodo?.min || '0.01';

            let selectorHtml = '';
            if (METODOS_ACTIVOS.length <= 2) {
                selectorHtml = `
                    <input type="hidden" name="pagos[${idx}][metodo]" value="${esc(p.metodo)}">
                    <div class="mixto-seg" role="group" aria-label="Método pago ${idx + 1}">
                        ${METODOS_ACTIVOS.map(m => `<button type="button" class="mixto-seg-btn ${p.metodo === m.key ? 'active' : ''}" onclick="actualizarMetodoMixto(${idx}, '${esc(m.key)}')">${esc(m.label)}</button>`).join('')}
                    </div>`;
            } else {
                selectorHtml = `
                    <select name="pagos[${idx}][metodo]" class="form-select form-select-sm mixto-seg" style="padding:.25rem .45rem;font-size:.76rem" onchange="actualizarMetodoMixto(${idx}, this.value)" aria-label="Método pago ${idx + 1}">
                        ${METODOS_ACTIVOS.map(m => `<option value="${esc(m.key)}" ${p.metodo === m.key ? 'selected' : ''}>${esc(m.label)}</option>`).join('')}
                    </select>`;
            }

            row.innerHTML = `
                <div class="mixto-row-main ${puedeEliminar ? '' : 'no-del'}">
                    ${selectorHtml}
                    <input type="number" name="pagos[${idx}][monto]" class="form-control form-control-sm mixto-monto ${esAuto ? 'is-auto' : ''}" step="${stepVal}" min="${minVal}"
                           placeholder="0.00" value="${esc(p.monto)}" oninput="actualizarPago(${idx}, 'monto', this.value)" required>
                    <button type="button" class="mixto-fill-btn" onclick="completarRestante(${idx})" title="Completar con el monto restante" aria-label="Completar restante">=</button>
                    ${delBtn}
                </div>
            `;
            cont.appendChild(row);
        });
        actualizarResumenMixto();
    }

    function actualizarResumenMixto() {
        if (document.getElementById('metodo_pago').value !== 'mixto') return;

        const asignado = Math.round(pagosMixtos.reduce((s, p) => s + (parseFloat(p.monto) || 0), 0) * 100) / 100;
        const diff = Math.round((totalActual - asignado) * 100) / 100;

        document.getElementById('mixto-asignado').textContent = SIM + ' ' + asignado.toFixed(2);
        const elRest = document.getElementById('mixto-restante');
        if (Math.abs(diff) < 0.01 && totalActual > 0) {
            elRest.className = 'mixto-ok';
            elRest.textContent = '✓ Completo';
        } else if (diff > 0) {
            elRest.className = '';
            elRest.innerHTML = `<button type="button" class="mixto-rest-btn" onclick="completarSiguienteVacio()" title="Clic para autocompletar">Falta: ${SIM} ${diff.toFixed(2)}</button>`;
        } else {
            elRest.className = 'mixto-err';
            elRest.textContent = 'Excede: ' + SIM + ' ' + Math.abs(diff).toFixed(2);
        }
    }

    document.getElementById('formVenta').addEventListener('submit', function (e) {
        const errStock = validarStockCarrito();
        if (errStock) {
            e.preventDefault();
            mostrarError(errStock);
            document.getElementById('tpv-error-box')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const metodo = document.getElementById('metodo_pago').value;
        if (metodo === 'mixto') {
            if (totalActual <= 0) {
                e.preventDefault();
                mostrarError('El pago mixto requiere un total mayor a 0.00.');
                return;
            }
            const asignado = Math.round(pagosMixtos.reduce((s, p) => s + (parseFloat(p.monto) || 0), 0) * 100) / 100;
            const diff = Math.abs(totalActual - asignado);
            if (diff >= 0.01) {
                e.preventDefault();
                mostrarError('La suma de los pagos mixtos (' + SIM + ' ' + asignado.toFixed(2) + ') debe coincidir con el total (' + SIM + ' ' + totalActual.toFixed(2) + ').');
                const mixPanel = document.getElementById('pagos-mixtos-panel');
                if (window.SpaUI && mixPanel) {
                    window.SpaUI.scrollAlTope(mixPanel);
                    window.SpaUI.resaltar(mixPanel, 'Ajusta los montos al total');
                } else {
                    mixPanel?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        }
    });

    const TPV_CLIENTES = @json($tpvClientesJson);
    const TPV_CLIENTE_LOCKED = @json(!empty($citaCobro));
    const TPV_PLANES_ACTIVOS = @json($planesActivosPorCliente ?? []);

    function renderPlanesActivosTPV() {
        const box = document.getElementById('tpv-planes-activos');
        const cliInput = document.getElementById('cliente_id');
        if (!box || !cliInput) return;
        const cid = String(cliInput.value || '').trim();
        const planes = cid && Array.isArray(TPV_PLANES_ACTIVOS[cid]) ? TPV_PLANES_ACTIVOS[cid] : [];
        if (!planes.length) {
            box.classList.add('d-none');
            box.innerHTML = '';
            return;
        }
        const sim = (typeof CFG_IMP !== 'undefined' && CFG_IMP.simbolo) ? CFG_IMP.simbolo : 'Bs';
        const titulo = planes.length === 1
            ? 'Este cliente tiene 1 plan de sesiones activo'
            : `Este cliente tiene ${planes.length} planes de sesiones activos`;
        const hint = TPV_CLIENTE_LOCKED
            ? 'Si esta cita pertenece al plan, descuenta la sesión desde la cita o el plan y no la cobres aquí para evitar duplicar ingresos.'
            : 'Si viene por una sesión o abono de su paquete, gestiónalo en el plan y no lo cobres aquí (solo cobra productos o servicios aparte).';
        const itemsHtml = planes.map((p) => {
            const saldoTxt = Number(p.saldo) > 0.009
                ? `<span class="text-danger fw-semibold">Saldo: ${sim} ${Number(p.saldo).toFixed(2)}</span>`
                : `<span class="text-success fw-semibold">Pagado</span>`;
            const urlEsc = String(p.url || '#').replace(/"/g, '&quot;');
            const titEsc = String(p.titulo || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            return `<div class="d-flex justify-content-between align-items-center gap-2 mt-1 pt-1" style="border-top:1px dashed rgba(110,75,0,.22)">
                <div style="min-width:0">
                    <div class="fw-semibold text-truncate" style="color:#4A3200">${titEsc}</div>
                    <div class="tabular-nums" style="font-size:.7rem">${p.realizadas}/${p.total} sesiones (${p.restantes} rest.) · ${saldoTxt}</div>
                </div>
                <a href="${urlEsc}" target="_blank" rel="noopener" class="btn btn-sm py-0 px-2 flex-shrink-0"
                   style="font-size:.68rem;font-weight:700;background:#fff;border:1px solid #D9A441;color:#6E4B00">
                    Abrir <i class="bi bi-box-arrow-up-right"></i>
                </a>
            </div>`;
        }).join('');
        box.innerHTML = `<div class="d-flex align-items-start gap-2">
            <i class="bi bi-layers-fill flex-shrink-0" style="color:#B7791F;margin-top:2px"></i>
            <div class="w-100" style="min-width:0">
                <div class="fw-bold">${titulo}</div>
                <div style="font-size:.71rem;line-height:1.25">${hint}</div>
                ${itemsHtml}
            </div>
        </div>`;
        box.classList.remove('d-none');
    }

    function syncTpvSteps() {
        const stepCli = document.getElementById('tpv-step-cliente');
        const stepCar = document.getElementById('tpv-step-carrito');
        const cliInput = document.getElementById('cliente_id');
        if (stepCli) stepCli.classList.toggle('is-done', Boolean(cliInput && cliInput.value));
        if (stepCar) stepCar.classList.toggle('is-done', carrito.length > 0);
    }

    if (window.SpaUI && typeof window.SpaUI.initClientPicker === 'function') {
        window.SpaUI.initClientPicker({
            root: '#tpv-client-picker',
            clientes: TPV_CLIENTES,
            locked: TPV_CLIENTE_LOCKED,
            allowEmpty: true,
            onSelect: () => {
                ocultarError();
                syncTpvSteps();
                renderPlanesActivosTPV();
            },
        });
    }
    renderPlanesActivosTPV();

    actualizarTarjetasStock();
    togglePagoMixto();
    syncTpvSteps();
    if (carrito.length > 0) {
        render();
    }
</script>
@endpush
