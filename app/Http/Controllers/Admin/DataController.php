<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Models\Transaction;
use App\Models\User;

class DataController extends Controller
{
    /**
     * Display platform-wide Farmago summary statistics and recent activity.
     */
    public function index()
    {
        $stats = [
            'users_total' => User::count(),
            'users_active' => User::where('is_active', true)->count(),
            'customers_count' => User::where('role', 'customer')->count(),
            'pharmacies_user_count' => User::where('role', 'pharmacy')->count(),
            'admins_count' => User::where('role', 'admin')->count(),

            'pharmacies_total' => Pharmacy::count(),
            'pharmacies_approved' => Pharmacy::where('verification_status', 'approved')->count(),
            'pharmacies_pending' => Pharmacy::where('verification_status', 'pending')->count(),
            'pharmacies_rejected' => Pharmacy::where('verification_status', 'rejected')->count(),

            'medicines_total' => Medicine::count(),
            'medicines_available' => Medicine::where('is_available', true)->where('stock', '>', 0)->count(),
            'medicines_out_of_stock' => Medicine::where('stock', '<=', 0)->count(),

            'transactions_total' => Transaction::count(),
            'transactions_pending' => Transaction::where('order_status', 'menunggu_konfirmasi')->count(),
            'transactions_processing' => Transaction::whereIn('order_status', ['diproses', 'siap_diambil'])->count(),
            'transactions_completed' => Transaction::where('order_status', 'selesai')->count(),
            'transactions_cancelled' => Transaction::where('order_status', 'dibatalkan')->count(),
        ];

        $topPharmacies = Pharmacy::withCount('medicines')
            ->orderByDesc('medicines_count')
            ->take(5)
            ->get();

        $recentTransactions = Transaction::with(['customer', 'pharmacy', 'items'])
            ->latest()
            ->take(8)
            ->get();

        return view('admin.data.index', compact('stats', 'topPharmacies', 'recentTransactions'));
    }
}
