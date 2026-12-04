<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfirmationRequest;
use App\Models\Medicine;
use App\Models\Pharmacy;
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

            'requests_total' => ConfirmationRequest::count(),
            'requests_pending' => ConfirmationRequest::where('status', 'pending')->count(),
            'requests_available' => ConfirmationRequest::where('status', 'available')->count(),
            'requests_unavailable' => ConfirmationRequest::where('status', 'unavailable')->count(),
        ];

        $topPharmacies = Pharmacy::withCount('medicines')
            ->orderByDesc('medicines_count')
            ->take(5)
            ->get();

        $recentRequests = ConfirmationRequest::with(['customer', 'pharmacy', 'medicine'])
            ->latest()
            ->take(8)
            ->get();

        return view('admin.data.index', compact('stats', 'topPharmacies', 'recentRequests'));
    }
}
