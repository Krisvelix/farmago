@extends('customer.layouts.app')

@section('title', 'Beranda')

@section('content')
    @php
        $firstName = \Illuminate\Support\Str::of(Auth::user()->name)->before(' ');
        $suggestions = ['Paracetamol', 'Amoxicillin', 'Cetirizine', 'Antasida', 'Vitamin C'];
    @endphp

    {{-- Pencarian utama --}}
    <section class="fg-hero">
        <div class="hello">Halo, {{ $firstName }}</div>
        <h1>Obat yang kamu cari, ada di apotek mana?</h1>
        <p>Cek harga dan stok di apotek terverifikasi sebelum berangkat, jadi tidak perlu keliling.</p>

        <form action="{{ route('customer.medicines') }}" method="GET" role="search">
            <div class="fg-search">
                <i class="bi bi-search lead-ico"></i>
                <input type="search" name="q" placeholder="Nama obat, contoh: Paracetamol"
                       autocomplete="off" enterkeyhint="search" aria-label="Cari nama obat">
                <button type="submit" class="go"><span>Cari obat</span><i class="bi bi-arrow-right"></i></button>
            </div>
        </form>

        <div class="chips-label">Sering dicari</div>
        <div class="fg-chips">
            @foreach ($suggestions as $s)
                <a class="fg-chip" href="{{ route('customer.medicines', ['q' => $s]) }}">{{ $s }}</a>
            @endforeach
        </div>
    </section>

    {{-- Ringkasan --}}
    <div class="fg-stats">
        <a href="{{ route('customer.medicines') }}" class="fg-stat">
            <div class="ico"><i class="bi bi-capsule"></i></div>
            <div class="num">{{ $medicineCount }}</div>
            <div class="lbl">Obat bisa dicari</div>
        </a>
        <a href="{{ route('customer.pharmacies') }}" class="fg-stat">
            <div class="ico"><i class="bi bi-shop"></i></div>
            <div class="num">{{ $pharmacyCount }}</div>
            <div class="lbl">Apotek terdaftar</div>
        </a>
        <a href="{{ route('customer.requests') }}" class="fg-stat">
        <div class="ico"><i class="bi bi-clock-history"></i></div>
        <div class="num">{{ $transactionCount }}</div>
        <div class="lbl">Pembelian terbaru</div>
    </a>
    </div>

    {{-- Obat populer --}}
    <div class="fg-section-head">
        <h2 class="fg-section-title">Obat yang sering dicari</h2>
        <a href="{{ route('customer.medicines') }}">Lihat semua</a>
    </div>
    <div class="fg-grid four">
        @foreach ($popular as $m)
            @include('customer.medicines._card', ['m' => $m])
        @endforeach
    </div>

    
    {{-- Riwayat pembelian terbaru --}}
    <div class="fg-section-head">
        <h2 class="fg-section-title">Riwayat pembelian terbaru</h2>
        <a href="{{ route('customer.requests') }}">Lihat riwayat pembelian</a>
    </div>

    @if ($recentTransactions->isEmpty())
        <div class="fg-card fg-empty">
            <div class="ico"><i class="bi bi-clock-history"></i></div>
            <h3>Belum ada riwayat pembelian</h3>
            <p>Pesanan yang berhasil kamu buat akan muncul di sini.</p>
        </div>
    @else
        <div class="fg-card">
            <ul class="fg-list">
                @foreach ($recentTransactions as $transaction)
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
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

@endsection
