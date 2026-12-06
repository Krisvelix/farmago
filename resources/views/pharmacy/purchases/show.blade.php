@extends('pharmacy.layouts.app')

@section('title', 'Detail Pembelian')

@section('content')
<div class="fg-page-head"><a href="{{ route('pharmacy.purchases') }}">Riwayat</a><h1>Detail Pembelian {{ $transaction->order_code }}</h1></div>
<div class="row g-4">
<div class="col-lg-7">
<div class="fg-card fg-card-pad mb-4"><h3 class="h5 fw-bold">Customer</h3><p class="mb-1">{{ $transaction->customer->name }} ({{ $transaction->customer->email }})</p><p class="mb-1">Telepon: {{ $transaction->checkout->recipient_phone }}</p><p class="mb-1">Alamat: {{ $transaction->checkout->shipping_address }}</p><p class="mb-0">Catatan: {{ $transaction->checkout->note ?: '-' }}</p></div>
<div class="fg-card fg-card-pad"><h3 class="h5 fw-bold">Item</h3>@foreach ($transaction->items as $item)<div class="d-flex justify-content-between border-bottom py-2"><span>{{ $item->medicine_name }} ({{ $item->quantity }} {{ $item->unit }})<br><small>Rp{{ number_format($item->unit_price, 0, ',', '.') }} / unit</small></span><strong>Rp{{ number_format($item->line_total, 0, ',', '.') }}</strong></div>@endforeach</div>
</div>
<div class="col-lg-5">
<div class="fg-card fg-card-pad"><p>Subtotal: <strong>Rp{{ number_format($transaction->subtotal, 0, ',', '.') }}</strong></p><p>Diskon: <strong>Rp{{ number_format($transaction->discount_amount, 0, ',', '.') }}</strong></p><p>Voucher: <strong>{{ $transaction->checkout->voucher_code_snapshot ?: '-' }}</strong></p><p>Total: <strong>Rp{{ number_format($transaction->total, 0, ',', '.') }}</strong></p><p>Status: <strong>{{ ucfirst(str_replace('_', ' ', $transaction->order_status)) }}</strong></p><p>Pembayaran: <strong>{{ ucfirst(str_replace('_', ' ', $transaction->payment_status)) }}</strong></p><p>Paid at: {{ $transaction->paid_at?->format('d/m/Y H:i') ?: '-' }}</p>
@if ($transaction->order_status === 'menunggu_konfirmasi')<form method="POST" action="{{ route('pharmacy.purchases.status', $transaction) }}" class="mb-2">@csrf @method('PATCH')<input type="hidden" name="order_status" value="diproses"><button class="fg-btn w-100">Proses</button></form>@elseif ($transaction->order_status === 'diproses')<form method="POST" action="{{ route('pharmacy.purchases.status', $transaction) }}" class="mb-2">@csrf @method('PATCH')<input type="hidden" name="order_status" value="siap_diambil"><button class="fg-btn w-100">Siap diambil</button></form>@elseif ($transaction->order_status === 'siap_diambil')<form method="POST" action="{{ route('pharmacy.purchases.status', $transaction) }}" class="mb-2">@csrf @method('PATCH')<input type="hidden" name="order_status" value="selesai"><button class="fg-btn w-100">Sudah diambil (Lunas)</button></form>@endif
@if (in_array($transaction->order_status, ['menunggu_konfirmasi', 'diproses', 'siap_diambil']))<form method="POST" action="{{ route('pharmacy.purchases.cancel', $transaction) }}" onsubmit="return confirm('Batalkan pesanan ini?')">@csrf<input name="cancellation_reason" class="form-control mb-2" placeholder="Alasan pembatalan" required><button class="btn btn-outline-danger w-100">Batalkan</button></form>@endif
@if ($transaction->order_status === 'dibatalkan')<p class="text-danger">Dibatalkan oleh {{ $transaction->cancelled_by }}: {{ $transaction->cancellation_reason }}</p>@endif
</div></div></div>
@endsection
