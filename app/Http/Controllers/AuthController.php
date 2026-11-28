<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

/**
 * Semua orang masuk lewat Google.
 * Email = ADMIN_EMAIL -> admin. Email lain -> customer, dan tidak pernah bisa menjadi admin.
 */
class AuthController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request)
    {
        // Pengguna menekan "Batal" di halaman Google.
        if ($request->has('error')) {
            return redirect()->route('home')->with('err', 'Login Google dibatalkan.');
        }

        try {
            $g = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            // Sesi hilang: biasanya login dimulai dari host berbeda (localhost vs 127.0.0.1), atau URL callback dibuka ulang.
            return redirect()->route('home')->with('err', 'Sesi login Google tidak cocok atau sudah kedaluwarsa. Buka situs dari alamat yang sama dengan APP_URL, lalu coba masuk lagi.');
        } catch (ClientException) {
            return redirect()->route('home')->with('err', 'Kode login Google tidak valid atau sudah dipakai. Silakan coba masuk lagi.');
        }

        $email = strtolower((string) $g->getEmail());
        $verified = filter_var($g->user['email_verified'] ?? $g->user['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($email === '' || ! $verified) {
            return redirect()->route('home')->with('err', 'Email Google Anda belum terverifikasi.');
        }

        $isAdminEmail = $email === strtolower((string) config('lanskap.admin_email'));

        $user = User::where('google_id', $g->getId())->first()
            ?? User::where('email', $email)->first();

        if ($user && ! $user->is_active) {
            return redirect()->route('home')->with('err', 'Akun dinonaktifkan.');
        }

        if (! $user) {
            $user = new User(['name' => $g->getName() ?: $email, 'email' => $email]);
        }

        // Role selalu ditetapkan dari email, bukan dari data lama atau input pengguna.
        $user->role = $isAdminEmail ? Role::Admin : Role::Customer;
        $user->fill(['google_id' => $g->getId(), 'avatar' => $g->getAvatar()]);
        $user->email = $email;
        $user->last_login_at = now();
        $user->save();

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended($isAdminEmail ? route('admin.dashboard') : route('home'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}