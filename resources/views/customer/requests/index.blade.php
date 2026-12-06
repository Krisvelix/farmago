
@extends('customer.layouts.app')

@section('title', 'Riwayat Pembelian')

@section('content')
    <div class="fg-page-head">
        <h1>Riwayat Pembelian</h1>
        <p>Lihat daftar obat yang pernah kamu pesan melalui Farmago.</p>
    </div>

    @if ($requests->isEmpty() && $transactions->isEmpty())
        <p>Belum ada permintaan</p>
    @endif

    @if ($transactions->isEmpty())
        <div class="fg-card fg-empty">
            <div class="ico"><i class="bi bi-bag-x"></i></div>
            <h3>Belum ada riwayat pembelian</h3>
            <p>Pesanan yang berhasil kamu buat akan muncul di halaman ini.</p>
            <a href="{{ route('customer.medicines') }}" class="fg-btn">
                <i class="bi bi-search"></i> Cari obat
            </a>
        </div>
    @else
        {{-- Tampilan HP --}}
        <div class="fg-card d-lg-none">
            <ul class="fg-list">
                @foreach ($transactions as $transaction)
                    <li>
                        <span class="ico">
                            <i class="bi bi-bag-check"></i>
                        </span>

                        <div class="body">
                            @foreach ($transaction->items as $item)
                                <strong>{{ $item->medicine_name }}</strong>
                                <span>Jumlah: {{ $item->quantity }}</span>
                            @endforeach

                            <span>
                                {{ $transaction->pharmacy->pharmacy_name ?? 'Apotek' }}
                                &middot;
                                {{ $transaction->created_at?->translatedFormat('d M Y H:i') ?? '-' }}
                            </span>

                            <strong>
                                Total Pembelian:
                                Rp{{ number_format($transaction->total, 0, ',', '.') }}
                            </strong>
                            <span>Status: {{ ucfirst(str_replace('_', ' ', $transaction->order_status)) }}</span>
                            @if ($transaction->order_status === 'menunggu_konfirmasi')
                                <form method="POST" action="{{ route('customer.transactions.cancel', $transaction) }}" class="mt-2">
                                    @csrf
                                    <input name="cancellation_reason" class="form-control form-control-sm mb-1" placeholder="Alasan pembatalan" required>
                                    <button class="btn btn-sm btn-outline-danger">Batalkan</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Tampilan desktop --}}
        <div class="fg-card d-none d-lg-block" style="overflow:hidden">
            <table class="fg-table">
                <thead>
                    <tr>
                        <th>Obat</th>
                        <th>Apotek</th>
                        <th>Waktu Pembelian</th>
                        <th>Total Pembelian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($transactions as $transaction)
                        <tr>
                            <td>
                                @foreach ($transaction->items as $item)
                                    <div class="fw-bold">
                                        {{ $item->medicine_name }}
                                    </div>
                                    <div class="small fg-muted mb-1">
                                        Jumlah: {{ $item->quantity }}
                                    </div>
                                @endforeach
                            </td>

                            <td>
                                {{ $transaction->pharmacy->pharmacy_name ?? 'Apotek' }}
                            </td>

                            <td class="fg-muted">
                                {{ $transaction->created_at?->translatedFormat('d M Y H:i') ?? '-' }}
                            </td>

                            <td class="fw-bold">
                                Rp{{ number_format($transaction->total, 0, ',', '.') }}
                                <div class="small fw-normal">{{ ucfirst(str_replace('_', ' ', $transaction->order_status)) }}</div>
                                @if ($transaction->order_status === 'menunggu_konfirmasi')
                                    <form method="POST" action="{{ route('customer.transactions.cancel', $transaction) }}" class="mt-2">
                                        @csrf
                                        <input name="cancellation_reason" class="form-control form-control-sm mb-1" placeholder="Alasan" required>
                                        <button class="btn btn-sm btn-outline-danger">Batalkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
