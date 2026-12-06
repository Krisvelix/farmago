<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\DataController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\Pharmacy\MedicineController;
use App\Http\Controllers\Admin\PharmacyVerificationController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\Pharmacy\VoucherController;
use App\Http\Controllers\Customer\CheckoutController;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/dashboard', function () {
    $role = auth()->user()->role;

    return match ($role) {
        'admin' => redirect('/admin/dashboard'),
        'pharmacy' => redirect('/pharmacy/dashboard'),
        'customer' => redirect('/customer/dashboard'),
        default => abort(403),
    };
})->middleware(['auth', 'active'])->name('dashboard');

Route::middleware(['auth', 'active', 'role:admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/dashboard', function () {
            return view('admin.index', [
                'userCount' => \App\Models\User::count(),
                'pharmacyCount' => \App\Models\Pharmacy::count(),
                'pendingPharmacyCount' => \App\Models\Pharmacy::where('verification_status', 'pending')->count(),
                'medicineCount' => \App\Models\Medicine::count(),
                'requestCount' => \App\Models\ConfirmationRequest::count(),
            ]);
        })->name('admin.dashboard');

        Route::get('/data', [DataController::class, 'index'])->name('admin.data');

        Route::resource('users', UserController::class)->except(['show']);
        Route::get('/pharmacies', [PharmacyVerificationController::class, 'index']);
        Route::get('/pharmacies/{pharmacy}', [PharmacyVerificationController::class, 'show']);
        Route::post('/pharmacies/{pharmacy}/approve', [PharmacyVerificationController::class, 'approve']);
        Route::post('/pharmacies/{pharmacy}/reject', [PharmacyVerificationController::class, 'reject']);
    });

Route::middleware(['auth', 'active', 'role:pharmacy'])
    ->prefix('pharmacy')
    ->name('pharmacy.')
    ->group(function () {
        Route::get('/dashboard', [PharmacyController::class, 'index'])->name('dashboard');
        Route::get('/registration', [PharmacyController::class, 'create'])->name('registration');
        Route::post('/registration', [PharmacyController::class, 'store'])->name('registration.store');
        Route::get('/profile', [PharmacyController::class, 'profile'])->name('profile');
        Route::put('/profile', [PharmacyController::class, 'updateProfile'])->name('profile.update');

        Route::middleware('pharmacy.approved')->group(function () {
        Route::resource('medicines', MedicineController::class);

        Route::get('/stock-price', [MedicineController::class, 'index'])->name('stock');
        Route::put('/stock-price/{medicine}', [PharmacyController::class, 'updateStock'])->name('stock.update');

        Route::get('/purchases', [PharmacyController::class, 'purchases'])->name('purchases');
        Route::get('/purchases/{transaction}', [PharmacyController::class, 'purchaseShow'])->name('purchases.show');
        Route::patch('/purchases/{transaction}/status', [PharmacyController::class, 'updatePurchaseStatus'])->name('purchases.status');
        Route::post('/purchases/{transaction}/cancel', [PharmacyController::class, 'cancelPurchase'])->name('purchases.cancel');

        Route::get('/requests', [PharmacyController::class, 'requests'])->name('requests');
        Route::post('/requests/{confirmationRequest}/respond', [PharmacyController::class, 'respondRequest'])->name('requests.respond');

        Route::resource('vouchers', VoucherController::class)->except(['show']);
    });
    });

Route::middleware(['auth', 'active', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {
        Route::get('/dashboard', [CustomerController::class, 'dashboard'])->name('dashboard');
        Route::get('/medicines', [CustomerController::class, 'medicines'])->name('medicines');
        Route::get('/medicines/{id}', [CustomerController::class, 'showMedicine'])->name('medicines.show');
        Route::post('/vouchers/{voucher}/claim', [CustomerController::class, 'claimVoucher'])->name('vouchers.claim');
        Route::post('/medicines/{id}/request', [CustomerController::class, 'storeRequest'])->name('medicines.request');
        Route::get('/pharmacies', [CustomerController::class, 'pharmacies'])->name('pharmacies');
        Route::get('/requests', [CustomerController::class, 'requests'])->name('requests');
        Route::post('/cart/items', [CustomerController::class, 'addToCart'])->name('cart.add');
        Route::get('/cart', [CustomerController::class, 'cart'])->name('cart');
        Route::put('/cart/items/{id}', [CustomerController::class, 'updateCart']) ->name('cart.update');
        Route::delete('/cart/items/{id}', [CustomerController::class, 'removeFromCart'])->name('cart.remove');
        Route::post('/cart/voucher', [CheckoutController::class, 'applyVoucher'])->name('cart.voucher.apply');
        Route::delete('/cart/voucher', [CheckoutController::class, 'removeVoucher'])->name('cart.voucher.remove');
        Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
        Route::post('/transactions/{transaction}/cancel', [CustomerController::class, 'cancelTransaction'])->name('transactions.cancel');
    });
