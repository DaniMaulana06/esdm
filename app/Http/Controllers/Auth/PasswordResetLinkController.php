<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PasswordResetLinkController extends Controller
{
    /**
     * Show the password reset link request page.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        try {
            Password::sendResetLink(
                $request->only('email')
            );
        } catch (Throwable $e) {
            // Jangan biarkan kegagalan SMTP/DB menjadi halaman 500.
            // Detail teknis tetap dicatat di storage/logs/laravel.log.
            Log::error('Gagal mengirim email reset password.', [
                'email' => $request->input('email'),
                'exception' => $e->getMessage(),
            ]);

            return back()->withErrors([
                'email' => 'Tautan reset gagal dikirim. Silakan coba lagi atau hubungi administrator.',
            ]);
        }

        return back()->with('status', __('A reset link will be sent if the account exists.'));
    }
}
