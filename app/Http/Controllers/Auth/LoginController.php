<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (Auth::user()->isBlocked()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors(['email' => 'Akun ini diblokir oleh admin.'])->onlyInput('email');
            }

            $request->session()->regenerate();

            $user = Auth::user();
            if ($user->role === 'seller' && ! $user->isVerifiedSeller() && ! $user->hasCompletedSellerProfile()) {
                return redirect()->route('seller.profile.edit')
                    ->with('info', 'Selamat datang! Lengkapi data KTP dan rekening bank terlebih dahulu untuk proses verifikasi admin.');
            }

            // /dashboard akan meneruskan ke dashboard sesuai role
            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withErrors(['email' => 'Email atau password salah.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}