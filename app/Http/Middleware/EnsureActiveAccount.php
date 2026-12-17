<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    /**
     * Pastikan akun pengguna dan kios dalam status aktif.
     * Jika tidak aktif, lakukan logout paksa dan kembalikan ke halaman login dengan pesan Bahasa Indonesia.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            // Segarkan data user dan relasi kios dari database untuk memastikan status teranyar
            $user->refresh();

            // 1. Cek apakah user berstatus aktif
            if (! $user->is_aktif) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'username' => 'Akun Anda dinonaktifkan. Hubungi admin kios.',
                ]);
            }

            // 2. Cek apakah kios tempat user bernaung berstatus aktif
            if ($user->kios && $user->kios->status !== 'aktif') {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'username' => 'Kios Anda sedang dinonaktifkan.',
                ]);
            }

            // 3. Proteksi rute Super Admin untuk non-Super Admin (selalu 403)
            if (! $user->isSuperAdmin() && $request->routeIs('superadmin.*')) {
                abort(403, 'Akses khusus Super Admin Stokify.');
            }

            // 4. Cek masa berlaku uji coba (trial) atau langganan kios (Super Admin selalu bebas)
            if (! $user->isSuperAdmin() && $user->kios && $user->kios->isLanggananKedaluwarsa()) {
                $allowedWhenExpired = $request->routeIs(
                    'langganan.*',
                    'profile.*',
                    'logout'
                );

                if (! $allowedWhenExpired) {
                    $pesan = 'Masa uji coba / langganan kios Anda telah berakhir. Silakan perpanjang langganan untuk melanjutkan operasional (seluruh data kios Anda tetap tersimpan aman).';

                    if ($request->expectsJson()) {
                        return response()->json([
                            'success' => false,
                            'message' => $pesan,
                        ], 403);
                    }

                    return redirect()->route('langganan.index')->with('warning', $pesan);
                }
            }
        }

        return $next($request);
    }
}
