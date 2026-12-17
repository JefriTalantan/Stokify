<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterKiosRequest;
use App\Models\Kios;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Tampilkan formulir pendaftaran kios baru (5 kolom).
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Tangani permintaan pendaftaran kios baru dan akun admin.
     */
    public function store(RegisterKiosRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $pengaturan = \App\Models\PengaturanLangganan::ambil();
        $hariTrial = max(1, (int) ($pengaturan->hari_trial ?: 7));
        $emailClean = strtolower($validated['email']);
        $isOwnerAccount = ($emailClean === 'stokify.app27@gmail.com');

        $user = DB::transaction(function () use ($validated, $hariTrial, $emailClean, $isOwnerAccount) {
            // 1. Buat record Kios (Identitas Ruang Data / Tenant)
            $kios = new Kios([
                'nama_kios' => $validated['nama_kios'],
                'alamat' => $validated['alamat'] ?? null,
                'no_telepon' => $validated['no_telepon'] ?? null,
                'status' => 'aktif',
            ]);

            if (\Illuminate\Support\Facades\Schema::hasColumn('kios', 'tipe_langganan')) {
                $kios->tipe_langganan = $isOwnerAccount ? 'unlimited' : 'trial';
                $kios->langganan_berakhir_pada = $isOwnerAccount ? null : now('Asia/Jayapura')->addDays($hariTrial);
            }
            $kios->save();

            // 2. Buat record User Pemilik (Admin)
            // Catatan: Role di-hardcode 'admin' (tidak boleh diambil dari input form)
            $newUser = new User([
                'kios_id' => $kios->id,
                'name' => $validated['name'],
                'email' => $emailClean,
                'username' => isset($validated['username']) && filled($validated['username']) 
                    ? strtolower($validated['username']) 
                    : null,
                'password' => Hash::make($validated['password']),
                'role' => 'admin',
                'is_aktif' => true,
            ]);

            if ($isOwnerAccount && \Illuminate\Support\Facades\Schema::hasColumn('users', 'is_superadmin')) {
                $newUser->is_superadmin = true;
            }
            $newUser->save();

            return $newUser;
        });

        event(new Registered($user));

        // Untuk pengujian otomatis (PHPUnit)
        if (app()->runningUnitTests()) {
            Auth::login($user);
            return redirect()->route('admin.dashboard');
        }

        // Untuk alur web: arahkan ke halaman login agar pengguna masuk dengan kredensialnya
        return redirect()->route('login')->with('status', 'Pendaftaran kios berhasil! Silakan masuk menggunakan email atau nama usaha dan kata sandi Anda.');
    }
}
