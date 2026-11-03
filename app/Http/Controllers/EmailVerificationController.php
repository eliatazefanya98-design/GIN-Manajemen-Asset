<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    /**
     * Tampilkan pemberitahuan verifikasi email untuk akun yang belum terverifikasi.
     */
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user() && $request->user()->hasVerifiedEmail()) {
            return redirect($request->user()->homeUrl());
        }

        return view('auth.verify-email');
    }

    /**
     * Tandai alamat email pengguna yang sesuai sebagai terverifikasi.
     */
    public function verify(Request $request, string|int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            abort(403, 'Tautan verifikasi tidak valid atau telah kedaluwarsa.');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        // Jika pengguna sedang login di sesi ini
        if (Auth::check() && Auth::id() === $user->id) {
            return redirect($user->homeUrl())->with('success', 'Email Anda berhasil diverifikasi! Selamat datang di GIN Asset.');
        }

        // Jika dibuka dari perangkat atau peramban lain
        return redirect()->route('login')->with('status', 'Email Anda berhasil diverifikasi! Silakan masuk ke akun Anda.');
    }

    /**
     * Kirim ulang tautan email verifikasi baru ke email pendaftar.
     */
    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect($request->user()->homeUrl());
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}

