@extends('layouts.auth')

@section('title', 'Verifikasi Alamat Email')

@section('content')
<section class="auth-card login-card">
    <div class="auth-heading">
        <span class="eyebrow">VERIFIKASI AKUN</span>
        <h1>Verifikasi Email Anda</h1>
        <p>Terima kasih telah mendaftar! Sebelum mulai menggunakan sistem, silakan verifikasi alamat email Anda melalui tautan yang baru saja kami kirimkan.</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success" style="background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; padding:12px 14px; border-radius:8px; margin-bottom:18px; font-size:13.5px; line-height:1.4;">
            ✓ Tautan verifikasi baru telah berhasil dikirimkan ke alamat email Anda. Silakan periksa kotak masuk atau folder spam Anda.
        </div>
    @endif

    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px; margin-bottom:20px; font-size:13.5px; color:#475569;">
        Email pendaftaran: <strong style="color:#0f172a;">{{ auth()->user()->email }}</strong>
    </div>

    <form method="POST" action="{{ route('verification.send') }}" class="auth-form">
        @csrf
        <button class="primary-button" type="submit">Kirim Ulang Email Verifikasi <span>✉</span></button>
    </form>

    <div class="auth-switch" style="display:flex; justify-content:space-between; align-items:center; margin-top:20px; gap:10px;">
        <form method="POST" action="{{ route('logout') }}" style="display:inline;">
            @csrf
            <button type="submit" style="background:none; border:none; color:#dc2626; cursor:pointer; font-weight:600; font-size:13px; padding:0;">
                Keluar / Ganti Akun
            </button>
        </form>
        <a href="{{ route('login') }}" style="font-size:13px;">Halaman Login</a>
    </div>
</section>
@endsection

