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
                        @error('recipient_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nomor telepon <span class="text-danger">*</span></label>
                        <input type="text" name="recipient_phone" class="form-control"
                               value="{{ old('recipient_phone') }}" maxlength="30" required>
                        @error('recipient_phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat lengkap <span class="text-danger">*</span></label>
                        <textarea name="shipping_address" class="form-control" rows="4" maxlength="2000" required>{{ old('shipping_address') }}</textarea>
                        @error('shipping_address')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <label class="form-label fw-semibold">Catatan untuk apotek</label>
                        <textarea name="note" class="form-control" rows="3" maxlength="1000">{{ old('note') }}</textarea>
                        @error('note')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="bg-white rounded-4 shadow-sm p-3 p-md-4">
    <h5 class="fw-bold mb-3">
        <i class="bi bi-ticket-perforated me-2"></i>Voucher
    </h5>

    @if ($appliedVoucher)
        <div class="border border-success rounded-3 p-3">
            <div class="d-flex align-items-center gap-2 mb-2">
                <i class="bi bi-check-circle-fill text-success"></i>
                <span class="fw-semibold text-success">Voucher berhasil dipilih</span>
            </div>

            <div class="fw-bold">
                {{ $appliedVoucher['code'] }}
            </div>

            <p class="small text-muted mb-0">
                Diskon Rp{{ number_format($discount, 0, ',', '.') }}
                akan diterapkan pada pesanan ini.
            </p>
        </div>
    @else
        <p class="text-muted small mb-0">
            Kamu tidak menggunakan voucher untuk pesanan ini.
            Kamu masih bisa memilih voucher melalui halaman keranjang.
        </p>
    @endif

    <p class="text-muted small mt-3 mb-0">
        Kuota voucher hanya berkurang setelah pesanan berhasil dibuat.
    </p>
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

                    <input type="hidden" name="checkout_token" value="{{ session('checkout_token') }}">
                    @error('checkout')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                    <button type="submit" class="btn btn-success w-100" data-checkout-submit>
                        Buat Pesanan COD <i class="bi bi-check2-circle ms-1"></i>
                    </button>
                    <a href="{{ route('customer.cart') }}" class="btn btn-outline-secondary w-100 mt-2">Kembali ke Keranjang</a>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.querySelector('[data-checkout-submit]')?.closest('form')?.addEventListener('submit', function () {
    const button = this.querySelector('[data-checkout-submit]');
    button.disabled = true;
    button.innerHTML = 'Memproses...';
});
</script>
@endpush
