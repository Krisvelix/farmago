
@extends('pharmacy.layouts.app')

@section('title', 'Riwayat Pembelian Customer')

@section('content')
    <div class="fg-page-head">
        <h1>Riwayat Pembelian Customer</h1>
        <p>Pantau daftar pesanan dan transaksi pembelian customer dari {{ $pharmacy->pharmacy_name }}.</p>
    </div>

    @if ($transactions->isEmpty())
        <div class="fg-card fg-empty">
            <div class="ico"><i class="bi bi-bag-check"></i></div>
            <h3>Belum ada riwayat pembelian</h3>
            <p>Transaksi pembelian customer yang masuk ke apotek Anda akan muncul di sini.</p>
        </div>
    @else
        {{-- Tampilan Desktop --}}
        <div class="fg-card d-none d-lg-block" style="overflow: hidden;">
            <table class="fg-table">
                <thead>
                    <tr>
                        <th style="width: 140px;">Waktu</th>
                        <th>Customer</th>
                        <th>Detail Obat</th>
                        <th>Total</th>
                        <th>Status Pesanan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $transaction)
                        <tr>
                            <td>
                                <div>{{ $transaction->created_at->translatedFormat('d M Y') }}</div>
                                <small class="fg-muted">{{ $transaction->created_at->format('H:i') }}</small>
                            </td>

                            <td>
                                <strong class="d-block">
                                    {{ $transaction->customer->name ?? '-' }}
                                </strong>
                                <span class="small fg-muted">
                                    {{ $transaction->customer->email ?? '' }}
                                </span>
                            </td>

                            <td>
                                @foreach ($transaction->items as $item)
                                    <div class="mb-1">
                                        <strong>{{ $item->medicine_name }}</strong>
                                        <span class="small fg-muted">
                                            ({{ $item->quantity }} {{ $item->unit }})
                                        </span>
                                    </div>
                                @endforeach
                            </td>

                            <td>
                                <strong>
                                    Rp{{ number_format($transaction->total, 0, ',', '.') }}
                                </strong>
                            </td>

                            <td>
                                @php
                                    $statusLabels = [
                                        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
                                        'diproses' => 'Diproses',
                                        'dikirim' => 'Dikirim',
                                        'selesai' => 'Selesai',
                                        'dibatalkan' => 'Dibatalkan',
                                    ];

                                    $statusClass = [
                                        'menunggu_konfirmasi' => 'low',
                                        'diproses' => 'low',
                                        'dikirim' => 'ok',
                                        'selesai' => 'ok',
                                        'dibatalkan' => 'out',
                                    ];
                                @endphp

                                <span class="fg-pill {{ $statusClass[$transaction->order_status] ?? 'low' }}">
                                    {{ $statusLabels[$transaction->order_status] ?? ucfirst(str_replace('_', ' ', $transaction->order_status)) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Tampilan Mobile --}}
        <div class="fg-card d-lg-none">
            <ul class="fg-list">
                @foreach ($transactions as $transaction)
                    <li>
                        <span class="ico">
                            <i class="bi bi-bag-check"></i>
                        </span>

                        <div class="body">
                            <strong>
                                {{ $transaction->customer->name ?? 'Customer' }}
                            </strong>

                            <span>
                                {{ $transaction->created_at->translatedFormat('d M Y, H:i') }}
                            </span>

                            <div class="mt-2">
                                @foreach ($transaction->items as $item)
                                    <span class="d-block">
                                        {{ $item->medicine_name }}
                                        ({{ $item->quantity }} {{ $item->unit }})
                                    </span>
                                @endforeach
                            </div>

                            <strong class="d-block mt-2">
                                Rp{{ number_format($transaction->total, 0, ',', '.') }}
                            </strong>
                        </div>

                        <div>
                            <span class="fg-pill {{ $statusClass[$transaction->order_status] ?? 'low' }}">
                                {{ $statusLabels[$transaction->order_status] ?? ucfirst(str_replace('_', ' ', $transaction->order_status)) }}
                            </span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        @if ($transactions->hasPages())
            <div class="mt-3">
                {{ $transactions->links('pagination::bootstrap-5') }}
            </div>
        @endif
    @endif
@endsection
