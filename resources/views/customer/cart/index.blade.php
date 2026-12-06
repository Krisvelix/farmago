@extends('customer.layouts.app')

@section('title', 'Keranjang Belanja')

@section('content')
    <div class="mb-4">
        <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-cart3 fs-3"></i>
            <h2 class="fw-bold mb-0">Keranjang Belanja</h2>
        </div>
        <p class="text-muted mb-0">
            Periksa kembali obat yang ingin kamu pesan sebelum melanjutkan.
        </p>
    </div>

    @if (empty($cart))
        <div class="text-center bg-white rounded-4 shadow-sm p-5">
            <i class="bi bi-cart-x display-1 text-secondary"></i>
            <h4 class="fw-bold mt-3">Keranjang masih kosong</h4>
            <p class="text-muted">
                Kamu belum menambahkan obat ke keranjang belanja.
            </p>
            <a href="{{ route('customer.medicines') }}" class="btn btn-success mt-2">
                <i class="bi bi-search me-1"></i>
                Cari Obat
            </a>
        </div>
    @else
        @php
            $savedVoucher = session('checkout_voucher');
            $selectedVoucherId = (int) ($savedVoucher['voucher_id'] ?? 0);

            $selectedVoucher = $claimedVouchers->firstWhere(
                'id',
                $selectedVoucherId
            );

            $cartPharmacyIds = collect($cart)
                ->pluck('pharmacy_id')
                ->map(fn ($id) => (int) $id)
                ->unique();

            $savedVoucherDiscount = 0;

            if (
                $selectedVoucher &&
                $cartPharmacyIds->count() === 1 &&
                $cartPharmacyIds->contains((int) $selectedVoucher->pharmacy_id)
            ) {
                $voucherSubtotal = collect($cart)
                    ->filter(fn ($item) =>
                        (int) $item['pharmacy_id'] === (int) $selectedVoucher->pharmacy_id
                    )
                    ->sum(fn ($item) =>
                        (int) $item['unit_price'] * (int) $item['quantity']
                    );

                if ($voucherSubtotal >= $selectedVoucher->minimum_purchase) {
                    if ($selectedVoucher->type === 'percentage') {
                        $savedVoucherDiscount = (int) floor(
                            $voucherSubtotal * $selectedVoucher->value / 100
                        );
                    } else {
                        $savedVoucherDiscount = min(
                            $selectedVoucher->value,
                            $voucherSubtotal
                        );
                    }

                    if ($selectedVoucher->maximum_discount !== null) {
                        $savedVoucherDiscount = min(
                            $savedVoucherDiscount,
                            $selectedVoucher->maximum_discount
                        );
                    }
                }
            }

            $cartTotal = max(0, $subtotal - $savedVoucherDiscount);
        @endphp

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="bg-white rounded-4 shadow-sm p-3 p-md-4">
                    <h5 class="fw-bold mb-3">
                        Daftar Obat ({{ count($cart) }})
                    </h5>

                    @foreach ($cart as $id => $item)
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between gap-3 flex-wrap">
                                <div>
                                    <h6 class="fw-bold mb-1">
                                        {{ $item['medicine_name'] }}
                                    </h6>

                                    <p class="text-muted small mb-2">
                                        <i class="bi bi-shop me-1"></i>
                                        {{ $item['pharmacy_name'] }}
                                    </p>

                                    <p class="small text-muted mb-2">
                                        Harga satuan:
                                        Rp{{ number_format($item['unit_price'], 0, ',', '.') }}
                                        / {{ $item['unit'] }}
                                    </p>
                                </div>

                                <div class="text-end">
                                    <div class="fw-bold text-success">
                                        Rp{{ number_format($item['unit_price'] * $item['quantity'], 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <div class="d-flex justify-content-between align-items-end flex-wrap gap-3">
                                <form action="{{ route('customer.cart.update', $id) }}"
                                      method="POST"
                                      class="d-flex align-items-end gap-2">
                                    @csrf
                                    @method('PUT')

                                    <div>
                                        <label class="form-label small fw-semibold">
                                            Jumlah
                                        </label>
                                        <input type="number"
                                               name="quantity"
                                               class="form-control"
                                               value="{{ $item['quantity'] }}"
                                               min="1"
                                               max="{{ $item['stock'] }}"
                                               required
                                               style="width: 100px;">
                                    </div>

                                    <button type="submit" class="btn btn-outline-success">
                                        <i class="bi bi-check-lg me-1"></i>
                                        Perbarui
                                    </button>
                                </form>

                                <form action="{{ route('customer.cart.remove', $id) }}"
                                      method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus obat ini dari keranjang?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-outline-danger">
                                        <i class="bi bi-trash me-1"></i>
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="col-lg-4">
                <div class="bg-white rounded-4 shadow-sm p-3 p-md-4">
                    <h5 class="fw-bold mb-3">Ringkasan Belanja</h5>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total item</span>
                        <span>{{ count($cart) }} obat</span>
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-bold">
                            Rp{{ number_format($subtotal, 0, ',', '.') }}
                        </span>
                    </div>

                    <form action="{{ route('customer.cart.voucher.apply') }}" method="POST" class="border rounded-3 p-3 mb-3">
                        @csrf
                        <div class="border rounded-3 p-3 mb-3">
    <div class="fw-semibold mb-3">
        <i class="bi bi-ticket-perforated text-success me-1"></i>
        Voucher Saya
    </div>

    @forelse ($claimedVouchers as $voucher)
        @php
            $voucherPharmacySubtotal = collect($cart)
                ->filter(fn ($item) =>
                    (int) $item['pharmacy_id'] === (int) $voucher->pharmacy_id
                )
                ->sum(fn ($item) =>
                    (int) $item['unit_price'] * (int) $item['quantity']
                );

            $samePharmacy = $cartPharmacyIds->count() === 1
                && $cartPharmacyIds->contains((int) $voucher->pharmacy_id);

            $minimumMet = $voucherPharmacySubtotal >= $voucher->minimum_purchase;

            $isSelected = $selectedVoucherId === (int) $voucher->id;
        @endphp

        <div class="border rounded-3 p-2 mb-2">
            <div class="d-flex justify-content-between gap-2">
                <div>
                    <div class="fw-bold text-success">
                        @if ($voucher->type === 'percentage')
                            Diskon {{ $voucher->value }}%
                        @else
                            Diskon Rp{{ number_format($voucher->value, 0, ',', '.') }}
                        @endif
                    </div>

                    <div class="small text-muted">
                        {{ $voucher->pharmacy->pharmacy_name ?? 'Apotek' }}
                    </div>

                    <div class="small text-muted">
                        Minimum belanja:
                        Rp{{ number_format($voucher->minimum_purchase, 0, ',', '.') }}
                    </div>

                    <div class="small text-muted">
                        Berlaku sampai:
                        {{ $voucher->expires_at->format('d/m/Y') }}
                    </div>
                </div>

                @if ($isSelected)
                    <span class="badge bg-success align-self-start">Dipilih</span>
                @else
                    <form action="{{ route('customer.cart.voucher.apply') }}"
                          method="POST">
                        @csrf
                        <input type="hidden" name="voucher_id" value="{{ $voucher->id }}">

                        <button type="submit"
                                class="btn btn-sm btn-outline-success"
                                @disabled(!$samePharmacy || !$minimumMet)>
                            Pilih
                        </button>
                    </form>
                @endif
            </div>

            @if (!$samePharmacy)
                <div class="small text-danger mt-2">
                    Voucher hanya berlaku untuk belanja dari apotek penerbit.
                </div>
            @elseif (!$minimumMet)
                <div class="small text-danger mt-2">
                    Belanja belum memenuhi minimum penggunaan voucher.
                </div>
            @endif
        </div>
    @empty
        <p class="small text-muted mb-0">
            Belum ada voucher yang kamu klaim.
        </p>
    @endforelse
</div>
                    <hr>

                    @if ($savedVoucher && $savedVoucherDiscount > 0)
                        <div class="d-flex justify-content-between mb-3 text-success">
                            <span>Diskon voucher</span>
                            <span>-Rp{{ number_format($savedVoucherDiscount, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between mb-3">
                        <span class="fw-bold">Total Belanja</span>
                        <span class="fw-bold text-success fs-5">
                            Rp{{ number_format($cartTotal, 0, ',', '.') }}
                        </span>
                    </div>

                    <a href="{{ route('customer.checkout') }}" class="btn btn-success w-100">
                        Lanjut ke Pembayaran
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>

                    <p class="text-muted small text-center mt-2 mb-0">
                        Pembayaran tersedia dengan metode COD.
                    </p>

                    <a href="{{ route('customer.medicines') }}"
                       class="btn btn-outline-secondary w-100 mt-3">
                        <i class="bi bi-arrow-left me-1"></i>
                        Lanjut Cari Obat
                    </a>
                </div>
            </div>
        </div>
    @endif
@endsection
