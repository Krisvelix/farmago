<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Pharmacy;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    public function index()
    {
        $pharmacy = $this->approvedPharmacy();
        $vouchers = $pharmacy->vouchers()->latest()->paginate(10);

        return view('pharmacy.vouchers.index', compact('pharmacy', 'vouchers'));
    }

    public function create()
    {
        $pharmacy = $this->approvedPharmacy();

        return view('pharmacy.vouchers.create', compact('pharmacy'));
    }

    public function store(Request $request)
    {
        $pharmacy = $this->approvedPharmacy();
        $validated = $this->validated($request, $pharmacy);

        $pharmacy->vouchers()->create([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'used_quota' => 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('pharmacy.vouchers.index')
            ->with('success', 'Voucher berhasil dibuat.');
    }

    public function edit(Voucher $voucher)
    {
        $pharmacy = $this->approvedPharmacy();
        $this->ensureOwner($voucher, $pharmacy);

        return view('pharmacy.vouchers.edit', compact('pharmacy', 'voucher'));
    }

    public function update(Request $request, Voucher $voucher)
    {
        $pharmacy = $this->approvedPharmacy();
        $this->ensureOwner($voucher, $pharmacy);
        $validated = $this->validated($request, $pharmacy, $voucher);

        $voucher->update([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('pharmacy.vouchers.index')
            ->with('success', 'Voucher berhasil diperbarui.');
    }

    public function destroy(Voucher $voucher)
    {
        $pharmacy = $this->approvedPharmacy();
        $this->ensureOwner($voucher, $pharmacy);

        $voucher->delete();

        return redirect()->route('pharmacy.vouchers.index')
            ->with('success', 'Voucher berhasil dihapus.');
    }

    private function approvedPharmacy(): Pharmacy
    {
        $pharmacy = auth()->user()->pharmacy;

        if (!$pharmacy || $pharmacy->verification_status !== 'approved') {
            abort(403);
        }

        return $pharmacy;
    }

    private function ensureOwner(Voucher $voucher, Pharmacy $pharmacy): void
    {
        if ($voucher->pharmacy_id !== $pharmacy->id) {
            abort(403);
        }
    }

    private function validated(Request $request, Pharmacy $pharmacy, ?Voucher $voucher = null): array
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('vouchers', 'code')
                    ->where(fn ($query) => $query->where('pharmacy_id', $pharmacy->id))
                    ->ignore($voucher?->id),
            ],
            'type' => ['required', Rule::in(['nominal', 'percentage'])],
            'value' => ['required', 'integer', 'min:1'],
            'minimum_purchase' => ['required', 'integer', 'min:0'],
            'maximum_discount' => ['nullable', 'integer', 'min:1'],
            'quota' => ['required', 'integer', 'min:1'],
            'starts_at' => ['required', 'date'],
            'expires_at' => ['required', 'date', 'after:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.regex' => 'Kode hanya boleh berisi huruf, angka, garis bawah, atau tanda hubung.',
            'expires_at.after' => 'Masa berakhir harus setelah masa mulai.',
        ]);

        if ($validated['type'] === 'percentage' && $validated['value'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'value' => 'Nilai diskon persentase maksimal 100%.',
            ]);
        }

        if ($voucher && $validated['quota'] < $voucher->used_quota) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'quota' => 'Kuota baru tidak boleh lebih kecil dari kuota yang sudah terpakai.',
            ]);
        }

        return $validated;
    }
}
