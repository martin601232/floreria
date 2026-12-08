<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Voucher · Flora</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="scan-page">
        <section class="scan-card reveal" aria-labelledby="voucher-title">
            <a class="brand" href="{{ route('vouchers.reader') }}">
                <span class="brand-mark" aria-hidden="true">F</span>
                <span>
                    <span class="brand-name">Flora</span>
                    <span class="brand-caption">Un detalle para vos</span>
                </span>
            </a>

            @if ($voucher->redeemed_at)
                <span class="status-pill status-used">Ya canjeado</span>
            @else
                <span class="status-pill">Voucher disponible</span>
            @endif

            <p class="scan-eyebrow">{{ $voucher->campaign->name }}</p>
            <h1 class="scan-discount" id="voucher-title">{{ rtrim(rtrim($voucher->campaign->discount_percentage, '0'), '.') }}%</h1>
            <p class="scan-name">de descuento para {{ $voucher->customer->name }}</p>
            <hr class="scan-divider">

            @if (session('status'))
                <p class="flash">{{ session('status') }}</p>
            @endif

            @if ($errors->has('voucher'))
                <p class="field-error">{{ $errors->first('voucher') }}</p>
            @endif

            @if ($voucher->redeemed_at)
                <p class="page-subtitle">
                    Canjeado el {{ $voucher->redeemed_at->format('d/m/Y H:i') }}
                    @if ($voucher->redeemedBy)
                        por {{ $voucher->redeemedBy->name }}
                    @endif
                </p>
            @elseif ($canRedeem)
                <p class="page-subtitle">Verificá que el voucher corresponda a la compra antes de confirmar.</p>
                <form method="POST" action="{{ route('vouchers.redeem', ['code' => $voucher->public_id]) }}">
                    @csrf
                    <button class="button button-coral" type="submit">Confirmar canje</button>
                </form>
                <a class="text-link scan-cancel" href="{{ route('campaigns.index') }}">No canjear y volver</a>
            @else
                <p class="page-subtitle">Mostrá esta pantalla al equipo de Flora para utilizar tu descuento.</p>
                <a class="button" href="{{ route('login') }}">Acceso del personal</a>
            @endif
        </section>
    </main>
</body>
</html>