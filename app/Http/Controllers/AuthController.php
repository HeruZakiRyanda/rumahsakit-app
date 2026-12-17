<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = mb_strtolower($request->string('email')->toString()).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()
                ->withErrors(['email' => 'Terlalu banyak percobaan login. Coba lagi sebentar.'])
                ->onlyInput('email');
        }

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])
                ->onlyInput('email');
        }

        $role = $request->user()->role;

        if (! in_array($role, ['petugas', 'dokter', 'farmasi'], true)) {
            Auth::logout();
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['email' => 'Akun ini tidak memiliki akses petugas, dokter, atau farmasi.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $destination = match ($role) {
            'dokter' => route('dokter.pemeriksaan.index'),
            'farmasi' => route('farmasi.antrean.index'),
            default => route('petugas.pendaftaran.index'),
        };

        return redirect($destination);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
