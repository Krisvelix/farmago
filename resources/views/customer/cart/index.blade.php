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

                    <hr>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="fw-bold">Total Belanja</span>
                        <span class="fw-bold text-success fs-5">
                            Rp{{ number_format($subtotal, 0, ',', '.') }}
                        </span>
                    </div>

                    <button type="button" class="btn btn-success w-100" disabled>
                        Lanjut ke Pembayaran
                        <i class="bi bi-arrow-right ms-1"></i>
                    </button>

                    <p class="text-muted small text-center mt-2 mb-0">
                        Fitur checkout akan diaktifkan pada tahap berikutnya.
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
