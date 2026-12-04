@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="fg-page-head">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <div class="fg-tag info mb-2"><i class="bi bi-shield-check"></i> Panel administrasi</div>
                <h1>Dashboard Admin</h1>
                <p>Kelola pengguna dan pastikan setiap apotek di Farmago terverifikasi dengan baik.</p>
            </div>
            <div class="fg-muted small">Selamat datang, <strong>{{ Auth::user()->name }}</strong></div>
        </div>
    </div>

    <div class="fg-grid">
        <a href="{{ url('/admin/users') }}" class="fg-card fg-card-pad text-decoration-none h-100">
            <div class="fg-stat p-0 border-0 shadow-none">
                <div class="ico"><i class="bi bi-people"></i></div>
                <div class="num">{{ $userCount }} Pengguna</div>
                <div class="lbl">Lihat, tambah, ubah, dan kelola akun pengguna Farmago.</div>
                <span class="fg-btn-sm success mt-3">Kelola pengguna <i class="bi bi-arrow-right"></i></span>
            </div>
        </a>
        <a href="{{ url('/admin/pharmacies') }}" class="fg-card fg-card-pad text-decoration-none h-100">
            <div class="fg-stat p-0 border-0 shadow-none">
                <div class="ico"><i class="bi bi-shop"></i></div>
                <div class="num">{{ $pharmacyCount }} Apotek</div>
                <div class="lbl">
                    @if ($pendingPharmacyCount > 0)
                        {{ $pendingPharmacyCount }} pendaftaran menunggu verifikasi admin.
                    @else
                        Semua pendaftaran apotek sudah ditinjau.
                    @endif
                </div>
                <span class="fg-btn-sm success mt-3">Buka verifikasi <i class="bi bi-arrow-right"></i></span>
            </div>
        </a>
        <a href="{{ url('/admin/data') }}" class="fg-card fg-card-pad text-decoration-none h-100">
            <div class="fg-stat p-0 border-0 shadow-none">
                <div class="ico"><i class="bi bi-bar-chart"></i></div>
                <div class="num">{{ $medicineCount }} Obat</div>
                <div class="lbl">{{ $requestCount }} permintaan konfirmasi stok tercatat di database.</div>
                <span class="fg-btn-sm success mt-3">Lihat ringkasan <i class="bi bi-arrow-right"></i></span>
            </div>
        </a>
    </div>

    <div class="fg-note mt-4"><i class="bi bi-info-circle-fill"></i><span>Gunakan menu di atas untuk berpindah antar area administrasi.</span></div>
@endsection
