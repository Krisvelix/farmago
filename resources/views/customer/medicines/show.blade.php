@extends('customer.layouts.app')

@section('title', $medicine['name'])

@section('content')
    @php
        $offers = collect($medicine['offers']);
        $inStock = $offers->where('stock', '>', 0);
        $cheapest = $inStock->sortBy('price')->first();

        // Urutkan apotek berdasarkan ketersediaan dan harga.
        $sorted = $inStock->sortBy('price')
            ->concat($offers->where('stock', '<=', 0))
            ->values();

        $cat = strtolower($medicine['category']);
        $icon = match (true) {
            str_contains($cat, 'demam') || str_contains($cat, 'nyeri') => 'bi-thermometer-half',
            str_contains($cat, 'antibiotik') => 'bi-shield-plus',
            str_contains($cat, 'antihistamin') => 'bi-flower1',
            str_contains($cat, 'maag') => 'bi-droplet-half',
            str_contains($cat, 'suplemen') => 'bi-brightness-high',
            default => 'bi-capsule-pill',
        };
    @endphp

    <nav class="fg-crumb" aria-label="Breadcrumb">
        <a href="{{ route('customer.medicines') }}">
            <i class="bi bi-arrow-left"></i> Cari obat
        </a>
        <span>/</span>
        <span>{{ $medicine['name'] }}</span>
    </nav>

    {{-- Informasi obat --}}
    <div class="fg-card fg-detail-head">
        <div>
            <div class="ico"><i class="bi {{ $icon }}"></i></div>
            <span class="cat">{{ $medicine['category'] }}</span>
            <h1>{{ $medicine['name'] }}</h1>
            <p>{{ $medicine['description'] }}</p>
        </div>

        <div class="fg-pricebox">
            @if ($cheapest)
                <div class="l">Harga termurah</div>
                <div class="v">
                    Rp {{ number_format($cheapest['price'], 0, ',', '.') }}
                </div>
                <div class="s">di {{ $cheapest['pharmacy'] }}</div>
            @else
                <div class="l">Ketersediaan</div>
                <div class="v">Habis</div>
                <div class="s">Belum ada apotek dengan stok</div>
            @endif
        </div>
    </div>

    {{-- Daftar apotek --}}
    <div class="fg-section-head">
        <h2 class="fg-section-title">
            Tersedia di {{ $inStock->count() }} dari {{ $offers->count() }} apotek
        </h2>
    </div>

    <div class="fg-offers">
        @foreach ($sorted as $o)
            @php
                $isBest = $cheapest
                    && $o['pharmacy_id'] == $cheapest['pharmacy_id']
                    && $inStock->count() > 1;

                if ($o['stock'] == 0) {
                    $cls = 'out';
                    $txt = 'Habis';
                } elseif ($o['stock'] <= 10) {
                    $cls = 'low';
                    $txt = 'Sisa ' . $o['stock'];
                } else {
                    $cls = 'ok';
                    $txt = 'Tersedia';
                }

                $hasMedicineId = !empty($o['medicine_id']);
                $isSubmittedPharmacy = (string) old('pharmacy_id') === (string) $o['pharmacy_id'];
            @endphp

            <div class="fg-offer {{ $isBest ? 'best' : '' }} {{ $o['stock'] == 0 ? 'empty' : '' }}">
                <div>
                    <div class="name">
                        {{ $o['pharmacy'] }}

                        @if ($isBest)
                            <span class="tag-best">Termurah</span>
                        @endif
                    </div>

                    <div class="addr">
                        <i class="bi bi-geo-alt"></i>
                        {{ $o['address'] }}
                    </div>
                </div>

                <div class="meta">
                    <div class="k">Harga</div>
                    <div class="money">
                        Rp {{ number_format($o['price'], 0, ',', '.') }}
                    </div>
                </div>

                <div class="meta">
                    <div class="k">Stok</div>
                    <span class="fg-pill {{ $cls }}">{{ $txt }}</span>
                </div>

                @php
                    $claimedVoucherIds = array_map(
                        'intval',
                        session('claimed_vouchers', [])
                    );
                @endphp

                @if ($o['vouchers']->isNotEmpty())
                    <div class="mt-2 text-start">
                        <div class="small fw-bold mb-2">
                            <i class="bi bi-ticket-perforated text-success me-1"></i>
                            Voucher Apotek
                        </div>

                        @foreach ($o['vouchers'] as $voucher)
                            <div class="border rounded-3 p-2 mb-2">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-bold text-success">
                                            @if ($voucher->type === 'percentage')
                                                Diskon {{ number_format($voucher->value, 0, ',', '.') }}%
                                            @else
                                                Diskon Rp{{ number_format($voucher->value, 0, ',', '.') }}
                                            @endif
                                        </div>

                                        <div class="small text-muted">
                                            Minimum belanja:
                                            Rp{{ number_format($voucher->minimum_purchase, 0, ',', '.') }}
                                        </div>

                                        @if ($voucher->maximum_discount)
                                            <div class="small text-muted">
                                                Maksimal diskon:
                                                Rp{{ number_format($voucher->maximum_discount, 0, ',', '.') }}
                                            </div>
                                        @endif

                                        <div class="small text-muted">
                                            Berlaku sampai:
                                            {{ $voucher->expires_at->format('d/m/Y') }}
                                        </div>

                                        <div class="small text-muted">
                                            Sisa kuota:
                                            {{ $voucher->quota - $voucher->used_quota }}
                                        </div>
                                    </div>

                                    @if (in_array((int) $voucher->id, $claimedVoucherIds, true))
                                        <button type="button" class="btn btn-sm btn-outline-success" disabled>
                                            <i class="bi bi-check-circle me-1"></i>
                                            Diklaim
                                        </button>
                                    @else
                                        <form
                                            action="{{ route('customer.vouchers.claim', $voucher->id) }}"
                                            method="POST"
                                            class="mb-0"
                                        >
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">
                                                Klaim
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif


                <form
                    action="{{ route('customer.cart.add') }}"
                    method="POST"
                    class="mb-0 js-cart-add"
                >
                    @csrf

                    @if ($hasMedicineId)
                        <input type="hidden" name="medicine_id" value="{{ $o['medicine_id'] }}">
                    @endif

                    <input type="hidden" name="pharmacy_id" value="{{ $o['pharmacy_id'] }}">

                    @if ($o['stock'] <= 0)
                        <button type="button" class="fg-btn" disabled>
                            <i class="bi bi-x-circle"></i> Stok habis
                        </button>
                    @elseif (!$hasMedicineId)
                        <button type="button" class="fg-btn" disabled>
                            <i class="bi bi-exclamation-circle"></i> Data contoh
                        </button>
                    @else
                        @if ($isSubmittedPharmacy && session('error'))
                            <div class="alert alert-danger small text-start py-2 mb-2">
                                {{ session('error') }}
                            </div>
                        @endif

                        @if ($isSubmittedPharmacy && $errors->any())
                            <div class="alert alert-danger small text-start py-2 mb-2">
                                {{ $errors->first() }}
                            </div>
                        @endif

                        <div class="text-start mb-2">
                            <label
                                for="quantity-{{ $o['pharmacy_id'] }}-{{ $o['medicine_id'] }}"
                                class="form-label small mb-1"
                            >
                                Jumlah
                            </label>

                            <input
                                type="number"
                                id="quantity-{{ $o['pharmacy_id'] }}-{{ $o['medicine_id'] }}"
                                name="quantity"
                                min="1"
                                max="{{ $o['stock'] }}"
                                value="{{ $isSubmittedPharmacy ? old('quantity', 1) : 1 }}"
                                class="form-control form-control-sm"
                                required
                            >
                        </div>

                        <button
                            type="submit"
                            class="{{ $isBest ? 'fg-btn' : 'fg-btn ghost' }}"
                        >
                            <i class="bi bi-cart-plus"></i>
                            Tambah ke Keranjang
                        </button>
                    @endif
                </form>
            </div>
        @endforeach
    </div>

    <div class="fg-note">
        <i class="bi bi-info-circle-fill"></i>
        <div>
            Pilih apotek dan jumlah obat yang ingin dibeli, lalu tekan
            <strong>Tambah ke Keranjang</strong>. Stok akan diperiksa kembali
            ketika kamu melakukan checkout.
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Mencegah pengiriman form berulang kali.
    document.querySelectorAll('.js-cart-add').forEach(form => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('button[type="submit"]');

            if (!button) return;

            button.classList.add('loading');
            button.disabled = true;
            button.innerHTML =
                '<span class="spinner-border spinner-border-sm"></span> Menambahkan...';
        });
    });
</script>
@endpush
