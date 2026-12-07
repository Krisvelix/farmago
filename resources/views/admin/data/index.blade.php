@extends('admin.layouts.app')

@section('title', 'Data Farmago')

@section('content')
    <div class="fg-page-head d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="fg-tag info mb-2"><i class="bi bi-bar-chart"></i> Ringkasan sistem</div>
            <h1>Data Farmago</h1>
            <p>Pantau ringkasan pengguna, apotek, stok obat, dan riwayat pembelian secara menyeluruh.</p>
        </div>
        <a href="{{ url('/admin/dashboard') }}" class="fg-btn-sm outline"><i class="bi bi-arrow-left"></i> Kembali ke dashboard</a>
    </div>

    {{-- Statistik utama --}}
    <div class="fg-grid mb-4">
        <div class="fg-card fg-card-pad">
            <div class="fg-stat p-0 border-0 shadow-none">
                <div class="ico"><i class="bi bi-people"></i></div>
                <div class="num">{{ $stats['users_total'] }}</div>
                <div class="lbl">Total Pengguna ({{ $stats['users_active'] }} aktif)</div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <span class="fg-tag neutral">Customer: {{ $stats['customers_count'] }}</span>
                    <span class="fg-tag success">Apotek: {{ $stats['pharmacies_user_count'] }}</span>
                    <span class="fg-tag info">Admin: {{ $stats['admins_count'] }}</span>
                </div>
            </div>
        </div>

        <div class="fg-card fg-card-pad">
            <div class="fg-stat p-0 border-0 shadow-none">
                <div class="ico"><i class="bi bi-shop"></i></div>
                <div class="num">{{ $stats['pharmacies_total'] }}</div>
                <div class="lbl">Total Apotek Terdaftar</div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <span class="fg-pill ok">Disetujui: {{ $stats['pharmacies_approved'] }}</span>
                    <span class="fg-pill low">Pending: {{ $stats['pharmacies_pending'] }}</span>
                    <span class="fg-pill out">Ditolak: {{ $stats['pharmacies_rejected'] }}</span>
                </div>
            </div>
        </div>

        <div class="fg-card fg-card-pad">
            <div class="fg-stat p-0 border-0 shadow-none">
                <div class="ico"><i class="bi bi-capsule-pill"></i></div>
                <div class="num">{{ $stats['medicines_total'] }}</div>
                <div class="lbl">Total Data Obat</div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <span class="fg-pill ok">Tersedia: {{ $stats['medicines_available'] }}</span>
                    <span class="fg-pill out">Stok habis: {{ $stats['medicines_out_of_stock'] }}</span>
                </div>
            </div>
        </div>

        <div class="fg-card fg-card-pad">
            <div class="fg-stat p-0 border-0 shadow-none">
                <div class="ico"><i class="bi bi-clock-history"></i></div>
                <div class="num">{{ $stats['transactions_total'] }}</div>
                <div class="lbl">Riwayat Pembelian</div>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <span class="fg-pill low">Menunggu: {{ $stats['transactions_pending'] }}</span>
                    <span class="fg-pill low">Diproses: {{ $stats['transactions_processing'] }}</span>
                    <span class="fg-pill ok">Selesai: {{ $stats['transactions_completed'] }}</span>
                    <span class="fg-pill out">Dibatalkan: {{ $stats['transactions_cancelled'] }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan Apotek --}}
    <div class="fg-section-head">
        <h2 class="fg-section-title">Apotek &amp; Jumlah Obat</h2>
        <a href="{{ url('/admin/pharmacies') }}" class="fg-btn-sm outline">Kelola apotek <i class="bi bi-arrow-right"></i></a>
    </div>

    <div class="fg-card mb-4" style="overflow: hidden;">
        <div class="table-responsive">
            <table class="fg-table">
                <thead>
                    <tr>
                        <th>Nama Apotek</th>
                        <th>Pemilik</th>
                        <th>Status Verifikasi</th>
                        <th class="text-end">Jumlah Obat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($topPharmacies as $pharmacy)
                        @php
                            $statusClass = match ($pharmacy->verification_status) {
                                'approved' => 'ok',
                                'rejected' => 'out',
                                default => 'low',
                            };
                            $statusLabel = match ($pharmacy->verification_status) {
                                'approved' => 'Disetujui',
                                'rejected' => 'Ditolak',
                                default => 'Menunggu',
                            };
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ url('/admin/pharmacies/' . $pharmacy->id) }}" class="fw-bold text-decoration-none">
                                    {{ $pharmacy->pharmacy_name }}
                                </a>
                            </td>
                            <td class="fg-muted">{{ $pharmacy->owner_name }}</td>
                            <td><span class="fg-pill {{ $statusClass }}">{{ $statusLabel }}</span></td>
                            <td class="text-end fw-semibold">{{ $pharmacy->medicines_count }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="fg-empty">
                                    <div class="ico"><i class="bi bi-shop"></i></div>
                                    <h3>Belum ada apotek</h3>
                                    <p>Data apotek yang terdaftar akan tampil di sini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Aktivitas Pembelian Terbaru --}}
    <div class="fg-section-head">
        <h2 class="fg-section-title">Riwayat Pembelian Terbaru</h2>
    </div>

    <div class="fg-card" style="overflow: hidden;">
        <div class="table-responsive">
            <table class="fg-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Kode</th>
                        <th>Customer</th>
                        <th>Apotek</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentTransactions as $trx)
                        @php
                            $trxClass = match ($trx->order_status) {
                                'selesai' => 'ok',
                                'dibatalkan' => 'out',
                                default => 'low',
                            };
                            $trxLabel = match ($trx->order_status) {
                                'menunggu_konfirmasi' => 'Menunggu konfirmasi',
                                'diproses' => 'Diproses',
                                'siap_diambil' => 'Siap diambil',
                                'selesai' => 'Selesai',
                                'dibatalkan' => 'Dibatalkan',
                                default => ucfirst(str_replace('_', ' ', $trx->order_status)),
                            };
                        @endphp
                        <tr>
                            <td class="fg-muted text-nowrap">{{ $trx->created_at?->translatedFormat('d M Y H:i') }}</td>
                            <td class="fw-semibold text-nowrap">{{ $trx->order_code }}</td>
                            <td><strong>{{ $trx->customer->name ?? 'Customer' }}</strong></td>
                            <td class="fg-muted">{{ $trx->pharmacy->pharmacy_name ?? 'Apotek' }}</td>
                            <td class="text-nowrap fw-semibold">Rp{{ number_format($trx->total, 0, ',', '.') }}</td>
                            <td><span class="fg-pill {{ $trxClass }}">{{ $trxLabel }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="fg-empty">
                                    <div class="ico"><i class="bi bi-clock-history"></i></div>
                                    <h3>Belum ada riwayat pembelian</h3>
                                    <p>Aktivitas pembelian dari customer akan tampil di sini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
