<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePharmacyIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $pharmacy = $request->user()?->pharmacy;

        if (!$pharmacy || $pharmacy->verification_status !== 'approved') {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Fitur ini hanya dapat diakses setelah apotek diverifikasi.',
                ], 403);
            }

            return redirect()->route('pharmacy.dashboard')
                ->with('warning', 'Fitur ini hanya dapat diakses setelah apotek diverifikasi.');
        }

        return $next($request);
    }
}
