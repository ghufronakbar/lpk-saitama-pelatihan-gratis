<?php

namespace App\Http\Middleware;

use App\Support\ReferralCode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tautan referral (/register?ref=KODE atau /?ref=KODE): kode disimpan di session,
 * supaya tetap terisi di /register walaupun calon peserta membaca landing page dulu.
 * Kode tidak dicek ke database di sini; pengecekan hanya saat register (K-36).
 * Kolomnya dikunci hanya jika ?ref= ada di URL /register itu sendiri (K-50, FortifyServiceProvider).
 */
class CaptureReferralCode
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->query->has('ref') && $request->user() === null) {
            $code = ReferralCode::fromLink($request->query('ref'));

            if ($code !== null) {
                $request->session()->put(ReferralCode::SESSION_KEY, $code);
            }
        }

        return $next($request);
    }
}
