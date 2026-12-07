<?php

namespace App\Http\Controllers;

use App\Models\ConfirmationRequest;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Payment;
use App\Models\Voucher;

class PharmacyController extends Controller
{
    public function index()
    {
        $pharmacy = auth()->user()->pharmacy;

        $stats = [
            'total_medicines' => 0,
            'low_stock_count' => 0,
            'out_of_stock_count' => 0,
            'total_transactions_count' => 0,
        ];

        $recentMedicines = collect();
        $recentTransactions = collect();

        if ($pharmacy && $pharmacy->verification_status === 'approved') {
            $stats['total_medicines'] = $pharmacy->medicines()->count();

            $stats['low_stock_count'] = $pharmacy->medicines()
                ->where('stock', '<=', 10)
                ->where('stock', '>', 0)
                ->count();

            $stats['out_of_stock_count'] = $pharmacy->medicines()
                ->where('stock', '<=', 0)
                ->count();

            $stats['total_transactions_count'] = Transaction::where(
                'pharmacy_id',
                $pharmacy->id
            )->count();

            $recentMedicines = $pharmacy->medicines()
                ->latest()
                ->take(5)
                ->get();

            $recentTransactions = Transaction::where(
                'pharmacy_id',
                $pharmacy->id
            )
                ->with(['customer', 'items'])
                ->latest()
                ->take(5)
                ->get();
        }

        return view('pharmacy.index', compact(
            'pharmacy',
            'stats',
            'recentMedicines',
            'recentTransactions'
        ));
    }

    public function create()
    {
        $pharmacy = auth()->user()->pharmacy;

        return view('pharmacy.register', compact('pharmacy'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'pharmacy_name' => 'required|string|max:255',
            'owner_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
        ]);

        Pharmacy::updateOrCreate(
            ['user_id' => auth()->id()],
            [
                ...$validated,
                'verification_status' => 'pending',
                'rejection_reason' => null,
            ]
        );

        return redirect()->route('pharmacy.registration')
            ->with('success', 'Pendaftaran apotek berhasil dikirim. Silakan tunggu verifikasi Admin.');
    }

    public function profile()
    {
        $pharmacy = auth()->user()->pharmacy;

        return view('pharmacy.profile', compact('pharmacy'));
    }

    public function updateProfile(Request $request)
    {
        $pharmacy = auth()->user()->pharmacy;

        if (!$pharmacy) {
            return redirect()->route('pharmacy.registration')
                ->with('warning', 'Silakan lakukan pendaftaran apotek terlebih dahulu.');
        }

        $validated = $request->validate([
            'pharmacy_name' => 'required|string|max:255',
            'owner_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
        ]);

        $pharmacy->update($validated);

        return redirect()->route('pharmacy.profile')
            ->with('success', 'Profil apotek berhasil diperbarui.');
    }

    public function stock(Request $request)
    {
        $pharmacy = auth()->user()->pharmacy;

        if (!$pharmacy || $pharmacy->verification_status !== 'approved') {
            return redirect()->route('pharmacy.dashboard')
                ->with('warning', 'Fitur pengelolaan stok dan harga hanya dapat diakses setelah apotek diverifikasi.');
        }

        $q = trim((string) $request->query('q', ''));
        $filter = $request->query('filter', 'all');

        $query = $pharmacy->medicines();

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%");
            });
        }

        if ($filter === 'out_of_stock') {
            $query->where('stock', '<=', 0);
        } elseif ($filter === 'low_stock') {
            $query->where('stock', '>', 0)->where('stock', '<=', 10);
        } elseif ($filter === 'available') {
            $query->where('stock', '>', 0)->where('is_available', true);
        }

        $medicines = $query->latest()->paginate(10)->withQueryString();

        return view('pharmacy.stock', compact('pharmacy', 'medicines', 'q', 'filter'));
    }

    public function updateStock(Request $request, Medicine $medicine)
    {
        $pharmacy = auth()->user()->pharmacy;

        if (!$pharmacy || $medicine->pharmacy_id !== $pharmacy->id) {
            abort(403);
        }

        $validated = $request->validate([
            'price' => 'required|integer|min:0',
            'stock' => 'required|integer|min:0',
            'is_available' => 'nullable|boolean',
        ]);

        $medicine->update([
            'price' => $validated['price'],
            'stock' => $validated['stock'],
            'is_available' => $request->boolean('is_available'),
        ]);

        return back()->with('success', "Stok dan harga obat '{$medicine->name}' berhasil diperbarui.");
    }

    public function purchases(Request $request)
    {
        $pharmacy = auth()->user()->pharmacy;

        if (!$pharmacy || $pharmacy->verification_status !== 'approved') {
            return redirect()->route('pharmacy.dashboard')
                ->with('warning', 'Riwayat pembelian hanya dapat diakses setelah apotek diverifikasi.');
        }

        $status = $request->query('status', 'all');
        $transactions = Transaction::where('pharmacy_id', $pharmacy->id)
            ->with(['customer', 'items', 'payment'])
            ->when(in_array($status, ['menunggu_konfirmasi', 'diproses', 'siap_diambil', 'selesai', 'dibatalkan']), fn ($query) => $query->where('order_status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('pharmacy.purchases.index', compact('pharmacy', 'transactions', 'status'));
    }

    public function purchaseShow(Transaction $transaction)
    {
        $pharmacy = $this->ownedApprovedPharmacy($transaction);
        $transaction->load(['customer', 'items', 'payment', 'checkout.voucher']);
        return view('pharmacy.purchases.show', compact('pharmacy', 'transaction'));
    }

    public function updatePurchaseStatus(Request $request, Transaction $transaction)
    {
        $this->ownedApprovedPharmacy($transaction);
        $validated = $request->validate(['order_status' => ['required', 'in:diproses,siap_diambil,selesai']]);

        DB::transaction(function () use ($transaction, $validated) {
            $locked = Transaction::with('payment')->lockForUpdate()->findOrFail($transaction->id);
            $next = $validated['order_status'];
            $allowed = [
                'menunggu_konfirmasi' => 'diproses',
                'diproses' => 'siap_diambil',
                'siap_diambil' => 'selesai',
            ];
            if (($allowed[$locked->order_status] ?? null) !== $next) {
                abort(422, 'Transisi status pesanan tidak valid.');
            }

            $locked->update(['order_status' => $next]);
            if ($next === 'selesai') {
                $locked->update(['payment_status' => 'lunas', 'paid_at' => now()]);
                $locked->payment?->update(['status' => 'lunas', 'paid_at' => now()]);
            }
        });

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function cancelPurchase(Request $request, Transaction $transaction)
    {
        $this->ownedApprovedPharmacy($transaction);
        $validated = $request->validate(['cancellation_reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($transaction, $validated) {
            $locked = Transaction::with(['items', 'payment', 'checkout'])->lockForUpdate()->findOrFail($transaction->id);
            if (!in_array($locked->order_status, ['menunggu_konfirmasi', 'diproses', 'siap_diambil'], true)) {
                abort(422, 'Pesanan ini tidak dapat dibatalkan.');
            }
            if ($locked->stock_restored_at) {
                abort(422, 'Pesanan ini sudah dibatalkan.');
            }

            foreach ($locked->items as $item) {
                $medicine = $item->medicine()->lockForUpdate()->first();
                if ($medicine) {
                    $medicine->increment('stock', $item->quantity);
                    if ($medicine->stock > 0) {
                        $medicine->update(['is_available' => true]);
                    }
                }
            }
            $locked->update([
                'order_status' => 'dibatalkan',
                'payment_status' => 'dibatalkan',
                'cancelled_at' => now(),
                'cancelled_by' => 'pharmacy',
                'cancellation_reason' => $validated['cancellation_reason'],
                'stock_restored_at' => now(),
            ]);
            $locked->payment?->update([
                'status' => 'dibatalkan',
            ]);
            if ($locked->checkout?->voucher_id) {
                Voucher::whereKey($locked->checkout->voucher_id)->where('used_quota', '>', 0)->decrement('used_quota');
            }
        });

        return back()->with('success', 'Pesanan berhasil dibatalkan dan stok dikembalikan.');
    }

    private function ownedApprovedPharmacy(Transaction $transaction): Pharmacy
    {
        $pharmacy = auth()->user()->pharmacy;
        if (!$pharmacy || $pharmacy->verification_status !== 'approved' || $transaction->pharmacy_id !== $pharmacy->id) {
            abort(403);
        }
        return $pharmacy;
    }

    public function requests(Request $request)
    {
        $pharmacy = auth()->user()->pharmacy;

        if (!$pharmacy || $pharmacy->verification_status !== 'approved') {
            return redirect()->route('pharmacy.dashboard')
                ->with('warning', 'Fitur permintaan konfirmasi hanya dapat diakses setelah apotek diverifikasi.');
        }

        $status = $request->query('status', 'all');

        $query = $pharmacy->confirmationRequests()->with(['customer', 'medicine']);

        if (in_array($status, ['pending', 'available', 'unavailable'])) {
            $query->where('status', $status);
        }

        $requests = $query->latest()->paginate(10)->withQueryString();

        $counts = [
            'all' => $pharmacy->confirmationRequests()->count(),
            'pending' => $pharmacy->confirmationRequests()->where('status', 'pending')->count(),
            'available' => $pharmacy->confirmationRequests()->where('status', 'available')->count(),
            'unavailable' => $pharmacy->confirmationRequests()->where('status', 'unavailable')->count(),
        ];

        return view('pharmacy.requests.index', compact('pharmacy', 'requests', 'status', 'counts'));
    }

    public function respondRequest(Request $request, ConfirmationRequest $confirmationRequest)
    {
        $pharmacy = auth()->user()->pharmacy;

        if (!$pharmacy || $pharmacy->verification_status !== 'approved' || $confirmationRequest->pharmacy_id !== $pharmacy->id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|in:available,unavailable',
            'response_note' => 'nullable|string|max:500',
        ]);

        $confirmationRequest->update([
            'status' => $validated['status'],
            'response_note' => $validated['response_note'] ?? null,
            'responded_at' => now(),
        ]);

        $label = $validated['status'] === 'available' ? 'Tersedia' : 'Tidak Tersedia';

        return back()->with('success', "Permintaan konfirmasi berhasil direspons sebagai '{$label}'.");
    }
}
