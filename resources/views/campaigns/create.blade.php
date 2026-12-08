@extends('layouts.app')

@section('title', 'Nuevo lote · Flora')
@section('breadcrumb', 'Nuevo lote')

@section('content')
    <header class="page-header reveal">
        <div>
            <h1 class="page-heading">Nuevo lote</h1>
            <p class="page-subtitle">Un voucher personal, con código QR único, para cada cliente.</p>
        </div>
    </header>

    <form class="form-panel reveal" method="POST" action="{{ route('campaigns.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="form-grid">
            <div class="field">
                <label for="name">Nombre del lote</label>
                <input id="name" name="name" value="{{ old('name') }}" maxlength="120" placeholder="Ej. Gracias por acompañarnos" required>
                @error('name')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="discount_percentage">Descuento</label>
                <input id="discount_percentage" name="discount_percentage" type="number" min="0.01" max="100" step="0.01" value="{{ old('discount_percentage') }}" placeholder="15" required>
                <span class="field-hint">Porcentaje, sin vencimiento.</span>
                @error('discount_percentage')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="field">
            <label for="customers_file">Lista de clientes</label>
            <input id="customers_file" name="customers_file" type="file" accept=".csv,text/csv" required>
            <span class="field-hint">Una fila por cliente. El teléfono debe incluir el código de país. La columna email es opcional; se aceptan comas o punto y coma.</span>
            <pre class="csv-sample"><code>nombre,telefono,email
Ana Pérez,5491112345678,ana@example.com
Luz Gómez,5491198765432,</code></pre>
            <a class="text-link" href="{{ asset('plantilla-clientes.csv') }}" download>Descargar plantilla CSV</a>
            <span class="field-hint">Agregá una columna email si querés preparar el envío por correo. CSV de hasta 10 MB y 5.000 filas.</span>
            @error('customers_file')
                <span class="field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('campaigns.index') }}">Cancelar</a>
            <button class="button" type="submit">Generar vouchers <span aria-hidden="true">→</span></button>
        </div>
    </form>
@endsection