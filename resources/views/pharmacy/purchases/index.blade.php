@extends('pharmacy.layouts.app')

@section('title', 'Riwayat Pembelian Customer')

@section('content')
<div class="fg-page-head">
    <h1>Riwayat Pembelian Customer</h1>
    <p>Pantau pesanan dari {{ $pharmacy->pharmacy_name }}.</p>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    @foreach (['all' => 'Semua', 'menunggu_konfirmasi' => 'Menunggu', 'diproses' => 'Diproses', 'siap_diambil' => 'Siap diambil', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $value => $label)
        <a href="{{ route('pharmacy.purchases', ['status' => $value]) }}" class="fg-chip {{ $status === $value ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</div>

@if ($transactions->isEmpty())
    <div class="fg-card fg-empty"><div class="ico"><i class="bi bi-bag-check"></i></div><h3>Belum ada riwayat pembelian</h3></div>
@else
<div class="fg-card" style="overflow-x:auto">
<table class="fg-table">
<thead><tr><th>Tanggal</th><th>Kode</th><th>Customer</th><th>Item</th><th>Total</th><th>Status</th><th>Pembayaran</th><th>Aksi</th></tr></thead>
<tbody>
@foreach ($transactions as $transaction)
<tr>
    <td>{{ $transaction->created_at?->format('d/m/Y H:i') }}</td>
    <td>{{ $transaction->order_code }}</td>
    <td>{{ $transaction->customer->name ?? '-' }}<br><small>{{ $transaction->customer->email ?? '' }}</small></td>
    <td>@foreach ($transaction->items as $item)<div>{{ $item->medicine_name }} ({{ $item->quantity }} {{ $item->unit }})</div>@endforeach</td>
    <td>Rp{{ number_format($transaction->total, 0, ',', '.') }}</td>
    <td><span class="fg-pill {{ in_array($transaction->order_status, ['selesai']) ? 'ok' : (in_array($transaction->order_status, ['dibatalkan']) ? 'out' : 'low') }}">{{ ucfirst(str_replace('_', ' ', $transaction->order_status)) }}</span></td>
    <td>{{ ucfirst(str_replace('_', ' ', $transaction->payment_status)) }}</td>
    <td><a class="fg-btn-sm outline" href="{{ route('pharmacy.purchases.show', $transaction) }}">Detail</a></td>
</tr>
@endforeach
</tbody>
</table>
</div>
@if ($transactions->hasPages())<div class="mt-3">{{ $transactions->links('pagination::bootstrap-5') }}</div>@endif
@endif
@endsection
