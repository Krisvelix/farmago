@if ($errors->any())
    <div class="fg-flash" style="background: var(--fg-red-bg); color: var(--fg-red); border-color: #f6c8c2;" role="alert">
        <i class="bi bi-exclamation-octagon-fill text-danger"></i>
        <div>
            <strong class="d-block mb-1">Terdapat kesalahan pengisian data:</strong>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<div class="fg-card fg-card-pad" style="max-width: 760px;">
    <form action="{{ $action }}" method="POST">
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif

        <div class="mb-3">
            <label class="fg-form-label">Kode Voucher <span class="text-danger">*</span></label>
            <input type="text" name="code" class="form-control text-uppercase"
                   value="{{ old('code', $voucher->code ?? '') }}" placeholder="Contoh: SEHAT10"
                   maxlength="50" pattern="[A-Za-z0-9_-]+" required>
            <div class="fg-form-hint">Gunakan huruf, angka, garis bawah, atau tanda hubung.</div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="fg-form-label">Tipe Diskon <span class="text-danger">*</span></label>
                <select name="type" class="form-select" required>
                    <option value="nominal" {{ old('type', $voucher->type ?? '') === 'nominal' ? 'selected' : '' }}>Nominal (Rupiah)</option>
                    <option value="percentage" {{ old('type', $voucher->type ?? '') === 'percentage' ? 'selected' : '' }}>Persentase (%)</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="fg-form-label">Nilai Diskon <span class="text-danger">*</span></label>
                <input type="number" name="value" class="form-control"
                       value="{{ old('value', $voucher->value ?? '') }}" min="1" required>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="fg-form-label">Minimal Belanja (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="minimum_purchase" class="form-control"
                       value="{{ old('minimum_purchase', $voucher->minimum_purchase ?? 0) }}" min="0" required>
            </div>
            <div class="col-md-6">
                <label class="fg-form-label">Maksimal Diskon (Rp)</label>
                <input type="number" name="maximum_discount" class="form-control"
                       value="{{ old('maximum_discount', $voucher->maximum_discount ?? '') }}" min="1">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="fg-form-label">Kuota <span class="text-danger">*</span></label>
                <input type="number" name="quota" class="form-control"
                       value="{{ old('quota', $voucher->quota ?? 1) }}" min="1" required>
            </div>
            <div class="col-md-4">
                <label class="fg-form-label">Mulai <span class="text-danger">*</span></label>
                <input type="datetime-local" name="starts_at" class="form-control"
                       value="{{ old('starts_at', isset($voucher) ? $voucher->starts_at->format('Y-m-d\\TH:i') : now()->format('Y-m-d\\TH:i')) }}" required>
            </div>
            <div class="col-md-4">
                <label class="fg-form-label">Berakhir <span class="text-danger">*</span></label>
                <input type="datetime-local" name="expires_at" class="form-control"
                       value="{{ old('expires_at', isset($voucher) ? $voucher->expires_at->format('Y-m-d\\TH:i') : now()->addDays(7)->format('Y-m-d\\TH:i')) }}" required>
            </div>
        </div>

        <div class="mb-4">
            <div class="form-check fg-switch">
                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                       {{ old('is_active', $voucher->is_active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label ms-2 fw-semibold" for="is_active">Aktifkan voucher</label>
            </div>
        </div>

        <div class="d-flex gap-2 pt-2 border-top">
            <button type="submit" class="fg-btn" style="width: auto;">
                <i class="bi bi-check-lg"></i> Simpan Voucher
            </button>
            <a href="{{ route('pharmacy.vouchers.index') }}" class="fg-btn ghost" style="width: auto;">Batal</a>
        </div>
    </form>
</div>
