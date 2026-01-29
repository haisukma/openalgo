<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     *
     * @param  \Illuminate\Foundation\Auth\EmailVerificationRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function __invoke(EmailVerificationRequest $request)
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(RouteServiceProvider::HOME.'?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(RouteServiceProvider::HOME.'?verified=1');
    }
    public function verifyEmail($token)
    {
        // Find the user by token
        $user = User::where('email_verification_token', $token)->first();

        if (!$user) {
            return response()->json(['message' => 'Invalid or expired token.'], 404);
        }

        // Mark the email as verified
        $user->email_verified_at = now();
        $user->email_verification_token = null; // Clear the token
        $user->save();

        return redirect()->route('login')->with('success', __('Your account has been successfully verified. You can now log in.'));
    }

    /**
     * Resend the verification email.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Throwable
     */
    public function resendEmail(Request $request)
    {
        try {
            
            $data['settings'] = emailSettings();
            app()->forgetInstance('mailer');
            app()->forgetInstance('mail.manager');
            app()->forgetInstance('mail');

            $request->user()->sendEmailVerificationNotification();
                return redirect()->route('dashboard')->with('success', __('Verification link sent!'));
        } catch (\Throwable $th) {
            Log::error("Error resending verification email: " . $th->getMessage());
            return back()->with('error', 'Something went wrong. Please try again...');   
        }
    }
}
