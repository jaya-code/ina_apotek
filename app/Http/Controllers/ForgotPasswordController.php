<?php

namespace App\Http\Controllers;

use App\Mail\ResetPasswordVerificationMail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Masukkan alamat email Anda.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user) {
            return back()->withErrors([
                'email' => 'Alamat email tersebut tidak terdaftar di sistem apotek kami.',
            ])->withInput();
        }

        if (! $user->is_active) {
            return back()->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Manager.',
            ])->withInput();
        }

        // Generate a secure random token
        $token = Str::random(64);

        // Delete any existing tokens for this email
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        // Store token with creation timestamp
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => $token,
            'created_at' => Carbon::now(),
        ]);

        $resetUrl = route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);

        $mailSent = false;
        $mailError = null;

        try {
            // Send verification email to user
            Mail::to($user->email)->send(new ResetPasswordVerificationMail($user, $resetUrl, $token));
            $mailSent = true;
        } catch (\Exception $e) {
            Log::error('Error sending reset password email: '.$e->getMessage());
            $mailError = $e->getMessage();
        }

        if ($mailSent) {
            return back()->with([
                'status' => 'Tautan verifikasi reset password telah berhasil dikirimkan ke email '.$user->email.'. Silakan periksa kotak masuk atau folder spam email Anda.',
                'demo_reset_url' => $resetUrl,
            ]);
        }

        return back()->with([
            'warning' => 'Pengiriman email ke '.$user->email.' mengalami kendala koneksi SMTP server, namun tautan verifikasi reset password telah berhasil dibuat di bawah ini.',
            'mail_error' => $mailError,
            'demo_reset_url' => $resetUrl,
        ]);
    }
}
