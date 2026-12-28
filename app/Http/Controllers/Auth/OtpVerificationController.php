<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\MailjetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class OtpVerificationController extends Controller
{
    /**
     * Display the OTP verification prompt.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->homeRouteName());
        }

        return view('auth.verify-otp', [
            'email' => $user->email,
        ]);
    }

    /**
     * Verify the 6-digit OTP, mark email verified, and send the Welcome email.
     */
    public function verify(Request $request, MailjetService $mailjet): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->homeRouteName());
        }

        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Please enter the 6-digit verification code sent to your email.',
            'otp.digits' => 'The verification code must be exactly 6 digits.',
        ]);

        if (! $user->registration_otp || ! $user->registration_otp_expires_at || $user->registration_otp_expires_at->isPast()) {
            return back()->withErrors([
                'otp' => 'Your verification code has expired. Please click "Resend OTP" to get a new one.',
            ]);
        }

        if (! Hash::check($validated['otp'], $user->registration_otp)) {
            return back()->withErrors([
                'otp' => 'Invalid verification code. Please check your email and try again.',
            ]);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'registration_otp' => null,
            'registration_otp_expires_at' => null,
        ])->save();

        $mailjet->sendWelcomeEmail($user);

        return redirect()
            ->route($user->homeRouteName())
            ->with('success', 'Email verified successfully! Welcome to ' . config('app.name', 'HIRE_MIIND AI') . '.');
    }

    /**
     * Generate and resend a fresh 6-digit OTP via Mailjet.
     */
    public function resend(Request $request, MailjetService $mailjet): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route($user->homeRouteName());
        }

        $otp = (string) random_int(100000, 999999);

        $user->forceFill([
            'registration_otp' => Hash::make($otp),
            'registration_otp_expires_at' => now()->addMinutes(10),
        ])->save();

        $sent = $mailjet->sendRegistrationOtp($user, $otp);

        return back()->with(
            'status',
            $sent
                ? 'A new 6-digit verification code has been sent to ' . $user->email . '.'
                : 'A new verification code was generated. (Check Mailjet sender configuration if email did not arrive.)'
        );
    }
}
