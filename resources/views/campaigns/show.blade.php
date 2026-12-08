@extends('layouts.app')

@section('title', $campaign->name.' · Flora')
@section('breadcrumb', $campaign->name)

@section('content')
    <header class="page-header reveal">
        <div>
            <h1 class="page-heading">{{ $campaign->name }}</h1>
            <p class="page-subtitle">{{ rtrim(rtrim($campaign->discount_percentage, '0'), '.') }}% de descuento · {{ number_format($vouchers->total()) }} clientes</p>
        </div>
        <div class="page-header-actions">
            <form method="POST" action="{{ route('campaigns.whatsapp.send', $campaign) }}">
                @csrf
                <button class="button" type="submit" @disabled($unsentWhatsappCount === 0)>
                    Enviar lote por WhatsApp <span aria-hidden="true">({{ $unsentWhatsappCount }})</span>
                </button>
            </form>
            <form method="POST" action="{{ route('campaigns.emails.send', $campaign) }}">
                @csrf
                <button class="button button-coral" type="submit" @disabled($unsentEmailCount === 0)>
                    Enviar lote por correo <span aria-hidden="true">({{ $unsentEmailCount }})</span>
                </button>
            </form>
            <button class="button button-secondary" type="button" onclick="window.print()" aria-label="Imprimir vouchers"><span aria-hidden="true">▧</span> Imprimir lote</button>
        </div>
    </header>

    @if ($vouchers->isEmpty())
        <div class="table-wrap empty-state">
            <h2 class="empty-title">Este lote no tiene vouchers</h2>
            <a class="text-link" href="{{ route('campaigns.index') }}">Volver a campañas</a>
        </div>
    @else
        <section class="voucher-grid reveal" aria-label="Vouchers de {{ $campaign->name }}">
            @foreach ($vouchers as $voucher)
                <article class="voucher-row">
                    <a class="voucher-qr" href="{{ $voucher->qr_code }}" download="flora-voucher-{{ $voucher->id }}.svg" aria-label="Descargar QR de {{ $voucher->customer->name }}">
                        <img src="{{ $voucher->qr_code }}" alt="Código QR único para {{ $voucher->customer->name }}" width="84" height="84">
                    </a>
                    <div class="voucher-info">
                        <div class="voucher-name">{{ $voucher->customer->name }}</div>
                        <div class="voucher-phone">{{ $voucher->customer->phone }}</div>
                        @if ($voucher->redeemed_at)
                            <span class="status-pill status-used">Canjeado</span>
                        @else
                            <span class="status-pill">Disponible</span>
                        @endif
                        @if ($voucher->email_sent_at)
                            <span class="status-pill">Correo enviado {{ $voucher->email_sent_at->format('d/m/Y') }}</span>
                        @endif
                        @if ($voucher->whatsapp_sent_at)
                            <span class="status-pill">WhatsApp enviado {{ $voucher->whatsapp_sent_at->format('d/m/Y') }}</span>
                        @endif
                        <div class="voucher-actions">
                            @if ($voucher->whatsapp_sent_at)
                                <button class="button button-small button-disabled" type="button" disabled>WhatsApp enviado</button>
                            @else
                                <form method="POST" action="{{ route('vouchers.whatsapp.send', $voucher) }}">
                                    @csrf
                                    <button class="button button-small" type="submit">Enviar WhatsApp</button>
                                </form>
                            @endif
                            @if ($voucher->email_sent_at)
                                <button class="button button-secondary button-small button-disabled" type="button" disabled>Correo enviado</button>
                            @elseif ($voucher->customer->email)
                                <form method="POST" action="{{ route('vouchers.email.send', $voucher) }}">
                                    @csrf
                                    <button class="button button-secondary button-small" type="submit">Enviar correo</button>
                                </form>
                            @else
                                <button class="button button-secondary button-small button-disabled" type="button" disabled title="Agrega una columna email al CSV para habilitarlo.">Enviar correo</button>
                            @endif
                            <a class="text-link" href="{{ $voucher->qr_code }}" download="flora-voucher-{{ $voucher->id }}.svg">Descargar QR</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>

        <div class="pagination">{{ $vouchers->links() }}</div>
    @endif
@endsection