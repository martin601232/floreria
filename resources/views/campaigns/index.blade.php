@extends('layouts.app')

@section('title', 'Campañas · Flora')
@section('breadcrumb', 'Campañas')

@section('content')
    <header class="page-header reveal">
        <div>
            <h1 class="page-heading">Campañas</h1>
            <p class="page-subtitle">Vouchers emitidos para tus clientes.</p>
        </div>
        <a class="button" href="{{ route('campaigns.create') }}"><span aria-hidden="true">＋</span> Crear lote</a>
    </header>

    <section class="stats-grid reveal" aria-label="Resumen de vouchers">
        <div class="stat stat-accent">
            <span class="stat-label">Vouchers creados</span>
            <strong class="stat-value">{{ number_format($totalVouchers) }}</strong>
        </div>
        <div class="stat stat-coral">
            <span class="stat-label">Canjeados</span>
            <strong class="stat-value">{{ number_format($redeemedVouchers) }}</strong>
        </div>
        <div class="stat">
            <span class="stat-label">Disponibles</span>
            <strong class="stat-value">{{ number_format($totalVouchers - $redeemedVouchers) }}</strong>
        </div>
    </section>

    <section class="reveal" aria-labelledby="campaign-list-title">
        <h2 class="section-title" id="campaign-list-title">Lotes recientes</h2>

        <div class="table-wrap" style="margin-top: 13px">
            @if ($campaigns->isEmpty())
                <div class="empty-state">
                    <div class="empty-mark" aria-hidden="true">F</div>
                    <h3 class="empty-title">Tu primer lote empieza acá</h3>
                    <p class="empty-copy">Importá una lista de clientes y prepará un voucher único para cada uno.</p>
                    <a class="button" href="{{ route('campaigns.create') }}">Crear primer lote</a>
                </div>
            @else
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Campaña</th>
                            <th>Descuento</th>
                            <th>Canjeados</th>
                            <th>Creada</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($campaigns as $campaign)
                            <tr>
                                <td>
                                    <div class="cell-main">{{ $campaign->name }}</div>
                                    <div class="cell-meta">{{ number_format($campaign->vouchers_count) }} vouchers</div>
                                </td>
                                <td><span class="status-pill">{{ rtrim(rtrim($campaign->discount_percentage, '0'), '.') }}%</span></td>
                                <td>{{ number_format($campaign->redeemed_vouchers_count) }} / {{ number_format($campaign->vouchers_count) }}</td>
                                <td>{{ $campaign->created_at->format('d/m/Y') }}</td>
                                <td><a class="text-link" href="{{ route('campaigns.show', $campaign) }}">Ver lote</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="pagination">{{ $campaigns->links() }}</div>
            @endif
        </div>
    </section>
@endsection