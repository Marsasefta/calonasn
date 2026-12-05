<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use App\Services\ReferralProgram;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

class GoogleController extends Controller
{
    public function redirectToGoogle(Request $request)
    {
        if ($request->has('referral_code')) {
            $code = $request->validate(['referral_code' => ['nullable', 'string', 'max:16']])['referral_code'] ?? null;
            $referrer = ReferralProgram::resolveReferrer($code);
            if ($code && !$referrer) {
                return redirect()->route('register')->withInput()->withErrors(['referral_code' => 'Kode referral tidak aktif.']);
            }
            $request->session()->put('referral_code', $code);
        }

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
            
            // Cari apakah user dengan email ini sudah ada
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                // Jika sudah ada, langsung loginkan
                Auth::login($user);
            } else {
                // Jika belum ada, buat user baru (Register otomatis)
                $newUser = new User([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'password' => bcrypt(str()->random(16)),// password acak aman
                ]);
                $newUser->referred_by = ReferralProgram::resolveReferrer(session('referral_code'))?->id;
                $newUser->save();
                \App\Services\TelegramNotifier::notifyNewUser($newUser, 'Google');

                Auth::login($newUser);
                session()->flash('complete_registration_pixel', true);
            }
            session()->forget('referral_code');

            // Cek apakah ada session paket (dari URL register?package=...)
            if (session()->has('selected_package')) {
                $package = session('selected_package');
                session()->forget('selected_package');
                return redirect()->route('checkout', ['package' => $package])->with('login_success', 'Selamat Datang! Anda berhasil masuk menggunakan Google.');
            }

            $loggedInUser = Auth::user();
            if ($loggedInUser && $loggedInUser->role === 'admin') {
                return redirect()->route('admin.dashboard')->with('login_success', 'Selamat Datang Admin!');
            }

            return redirect()->route('dashboard')->with('login_success', 'Selamat Datang! Anda berhasil masuk menggunakan Google.');
        } catch (Exception $e) {
            return redirect()->route('login')->with('error', 'Gagal masuk menggunakan Google.');
        }
    }
}
