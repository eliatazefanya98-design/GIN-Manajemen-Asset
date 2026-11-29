<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\UserActivityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            if (! Auth::user()->hasVerifiedEmail()) {
                return redirect()->route('verification.notice');
            }

            return redirect(Auth::user()->homeUrl());
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user) {
            if (! password_get_info($user->password)['algo'] && $user->password === $credentials['password']) {
                $user->password = Hash::make($credentials['password']);
                $user->save();
                Auth::login($user, $request->boolean('remember'));
                $request->session()->regenerate();

                $this->logUserLogin($user);

                if (! Auth::user()->hasVerifiedEmail()) {
                    return redirect()->route('verification.notice');
                }

                return redirect(Auth::user()->homeUrl());
            }

            if (Auth::attempt($credentials, $request->boolean('remember'))) {
                $request->session()->regenerate();

                $this->logUserLogin(Auth::user());

                if (! Auth::user()->hasVerifiedEmail()) {
                    return redirect()->route('verification.notice');
                }

                return redirect(Auth::user()->homeUrl());
            }
        }

        return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            if (! Auth::user()->hasVerifiedEmail()) {
                return redirect()->route('verification.notice');
            }

            return redirect(Auth::user()->homeUrl());
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'peminjam',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        UserActivityService::log(
            $user,
            'create',
            'Pendaftaran Akun',
            "Peminjam {$user->name} berhasil mendaftarkan akun baru."
        );

        event(new \Illuminate\Auth\Events\Registered($user));

        return redirect()->route('verification.notice');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user && $user->role !== 'admin') {
            $roleLabel = match ($user->role) {
                'staff' => 'Petugas',
                'pimpinan' => 'Pimpinan',
                'peminjam' => 'Peminjam',
                default => ucfirst($user->role),
            };

            UserActivityService::log(
                $user,
                'logout',
                'Logout',
                "{$user->name} ({$roleLabel}) melakukan logout dari sistem."
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function logUserLogin(?User $user): void
    {
        if (!$user || $user->role === 'admin') {
            return;
        }

        $roleLabel = match ($user->role) {
            'staff' => 'Petugas',
            'pimpinan' => 'Pimpinan',
            'peminjam' => 'Peminjam',
            default => ucfirst($user->role),
        };

        UserActivityService::log(
            $user,
            'login',
            'Login Berhasil',
            "{$user->name} ({$roleLabel}) berhasil login ke sistem."
        );
    }
}
