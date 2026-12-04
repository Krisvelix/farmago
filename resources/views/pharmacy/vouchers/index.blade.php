@extends('pharmacy.layouts.app')

@section('title', 'Voucher')

@section('content')
    <div class="fg-page-head d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div>
            <h1>Voucher</h1>
            <p>Kelola promo yang dapat digunakan customer untuk membeli obat dari {{ $pharmacy->pharmacy_name }}.</p>
        </div>
        <a href="{{ route('pharmacy.vouchers.create') }}" class="fg-btn" style="width: auto;">
            <i class="bi bi-plus-lg"></i> Buat Voucher
        </a>
    </div>

    @if ($vouchers->isEmpty())
        <div class="fg-card fg-card-pad text-center">
            <i class="bi bi-ticket-perforated display-4 text-secondary"></i>
            <h4 class="fw-bold mt-3">Belum ada voucher</h4>
            <p class="fg-muted">Buat voucher pertama untuk menarik lebih banyak customer.</p>
        </div>
    @else
        <div class="fg-card overflow-hidden">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Diskon</th>
                            <th>Periode</th>
                            <th>Kuota</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($vouchers as $voucher)
                            <tr>
                                <td>
                                    <span class="fw-bold">{{ $voucher->code }}</span>
                                    <div class="small fg-muted">Min. Rp{{ number_format($voucher->minimum_purchase, 0, ',', '.') }}</div>
                                </td>
                                <td>
                                    <span class="fw-semibold">
                                        {{ $voucher->type === 'percentage' ? $voucher->value . '%' : 'Rp' . number_format($voucher->value, 0, ',', '.') }}
                                    </span>
                                    @if ($voucher->maximum_discount)
                                        <div class="small fg-muted">Maks. Rp{{ number_format($voucher->maximum_discount, 0, ',', '.') }}</div>
                                    @endif
                                </td>
                                <td class="small">
                                    {{ $voucher->starts_at->format('d/m/Y H:i') }}<br>
                                    sampai {{ $voucher->expires_at->format('d/m/Y H:i') }}
                                </td>
                                <td>{{ $voucher->used_quota }} / {{ $voucher->quota }}</td>
                                <td>
                                    @if (!$voucher->is_active)
                                        <span class="fg-pill out">Nonaktif</span>
                                    @elseif ($voucher->used_quota >= $voucher->quota)
                                        <span class="fg-pill out">Habis</span>
                                    @elseif (now()->lt($voucher->starts_at))
                                        <span class="fg-pill low">Belum mulai</span>
                                    @elseif (now()->gt($voucher->expires_at))
                                        <span class="fg-pill out">Kedaluwarsa</span>
                                    @else
                                        <span class="fg-pill ok">Aktif</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('pharmacy.vouchers.edit', $voucher) }}" class="fg-btn-sm outline">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('pharmacy.vouchers.destroy', $voucher) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus voucher ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="fg-btn-sm outline text-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-3">{{ $vouchers->links() }}</div>
    @endif
@endsection
