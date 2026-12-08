@extends('layouts.app')

@section('title', 'Escanear QR · Flora')
@section('breadcrumb', 'Escanear QR')

@section('content')
    <header class="page-header reveal">
        <div>
            <h1 class="page-heading">Escanear voucher</h1>
            <p class="page-subtitle">Apuntá la cámara al QR para consultar el estado antes de canjearlo.</p>
        </div>
    </header>

    <section class="scanner-panel reveal" data-qr-scanner aria-label="Lector de códigos QR">
        <div class="scanner-preview">
            <video class="scanner-video" data-qr-video autoplay muted playsinline></video>
            <div class="scanner-guide" aria-hidden="true">
                <span></span>
            </div>
            <div class="scanner-idle" data-qr-idle>
                <span class="scanner-idle-mark" aria-hidden="true">⌗</span>
                <span>La cámara está apagada</span>
            </div>
        </div>

        <div class="scanner-tools">
            <p class="scanner-status" data-qr-status role="status" aria-live="polite">Iniciá la cámara para leer un voucher.</p>

            <div class="scanner-buttons">
                <button class="button" type="button" data-qr-start><span aria-hidden="true">◉</span> Abrir cámara</button>
                <button class="button button-secondary" type="button" data-qr-stop hidden>Detener cámara</button>
                <button class="button button-secondary" type="button" data-qr-capture>Tomar foto del QR</button>
                <input type="file" accept="image/*" capture="environment" data-qr-image hidden>
            </div>

            <div class="scanner-divider"><span>o ingresá el código</span></div>

            <form class="scanner-manual" data-qr-manual>
                <label for="voucher-code">Código del voucher</label>
                <input id="voucher-code" name="code" type="text" inputmode="text" autocomplete="off" placeholder="UUID o código QR" data-qr-code required>
                <button class="button button-secondary" type="submit">Buscar voucher</button>
            </form>
        </div>
    </section>
@endsection