@extends('customer.layouts.app')

@section('title', 'Checkout')

@section('content')
    <nav class="fg-crumb" aria-label="Breadcrumb">
        <a href="{{ route('customer.cart') }}"><i class="bi bi-arrow-left"></i> Keranjang</a>
        <span>/</span>
        <span>Checkout</span>
    </nav>

    <div class="mb-4">
        <h2 class="fw-bold mb-1">Checkout</h2>
        <p class="text-muted mb-0">Lengkapi data penerima. Pembayaran dilakukan secara COD saat pesanan diterima.</p>
    </div>

    <form action="{{ route('customer.checkout.store') }}" method="POST">
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="bg-white rounded-4 shadow-sm p-3 p-md-4 mb-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-person-vcard me-2"></i>Data Penerima</h5>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama penerima <span class="text-danger">*</span></label>
                        <input type="text" name="recipient_name" class="form-control"
                               value="{{ old('recipient_name', auth()->user()->name) }}" maxlength="255" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor telepon <span class="text-danger">*</span></label>
                        <input type="text" name="recipient_phone" class="form-control"
                               value="{{ old('recipient_phone') }}" maxlength="30" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat lengkap <span class="text-danger">*</span></label>
                        <textarea name="shipping_address" class="form-control" rows="4" maxlength="2000" required>{{ old('shipping_address') }}</textarea>
                    </div>

                    <div>
                        <label class="form-label fw-semibold">Catatan untuk apotek</label>
                        <textarea name="note" class="form-control" rows="3" maxlength="1000">{{ old('note') }}</textarea>
                    </div>
                </div>

                <div class="bg-white rounded-4 shadow-sm p-3 p-md-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-ticket-perforated me-2"></i>Voucher</h5>
                    <label class="form-label fw-semibold">Kode voucher (opsional)</label>
                    <input type="text" name="voucher_code" class="form-control text-uppercase"
                           value="{{ old('voucher_code', $appliedVoucher['code'] ?? '') }}" maxlength="50" placeholder="Contoh: SEHAT10">
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="use_voucher" id="checkout_use_voucher" value="1"
                               {{ ($appliedVoucher['use'] ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label" for="checkout_use_voucher">Gunakan voucher ini</label>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Voucher sudah divalidasi tanpa mengurangi kuota. Kuota hanya berkurang setelah pesanan berhasil dibuat.</p>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="bg-white rounded-4 shadow-sm p-3 p-md-4 position-sticky" style="top: 1rem;">
                    <h5 class="fw-bold mb-3">Ringkasan Pesanan</h5>

                    @foreach ($cart as $item)
                        <div class="d-flex justify-content-between gap-3 mb-3">
                            <div>
                                <div class="fw-semibold">{{ $item['medicine_name'] }}</div>
                                <div class="small text-muted">{{ $item['pharmacy_name'] }} &middot; {{ $item['quantity'] }} x Rp{{ number_format($item['unit_price'], 0, ',', '.') }}</div>
                            </div>
                            <div class="fw-semibold text-nowrap">Rp{{ number_format($item['unit_price'] * $item['quantity'], 0, ',', '.') }}</div>
                        </div>
                    @endforeach

                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal sementara</span>
                        <span>Rp{{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Diskon voucher</span>
                        <span class="text-success">{{ $discount > 0 ? '-Rp' . number_format($discount, 0, ',', '.') : 'Tidak digunakan' }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold">Total sementara</span>
                        <span class="fw-bold text-success fs-5">Rp{{ number_format($grandTotal, 0, ',', '.') }}</span>
                    </div>

                    <div class="alert alert-light border small">
                        <i class="bi bi-cash-coin me-1"></i>
                        Metode pembayaran: <strong>COD</strong>
                    </div>

                    <button type="submit" class="btn btn-success w-100">
                        Buat Pesanan COD <i class="bi bi-check2-circle ms-1"></i>
                    </button>
                    <a href="{{ route('customer.cart') }}" class="btn btn-outline-secondary w-100 mt-2">Kembali ke Keranjang</a>
                </div>
            </div>
        </div>
    </form>
@endsection
