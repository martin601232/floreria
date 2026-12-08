<x-mail::message>
# Hola {{ $customerName }}

Te compartimos tu voucher de **{{ $discountPercentage }}% de descuento** para **{{ $campaignName }}**.

<img src="cid:{{ $qrCid }}" alt="Código QR de tu voucher" width="220" style="display:block;width:220px;height:220px;margin:18px auto;">

Abrí el voucher o presentá el código QR en el local:

<x-mail::button :url="$voucherUrl">
Ver mi voucher
</x-mail::button>

Un detalle para acompañarte durante todo el año.

{{ config('app.name') }}
</x-mail::message>
