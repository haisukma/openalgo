<?php

namespace App\Http\Controllers;

use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use PragmaRX\Google2FAQRCode\Google2FA;
use Illuminate\Validation\ValidationException;

class OTPController extends Controller
{


    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('throttle:60,1');
    }

    /**
     * Show the OTP page
     *
     * @return \Illuminate\View
     */
    public function show()
    {
        return view('auth.otp');
    }

    /**
     * Verify 2FA Code
     *
     * @param \Illuminate\Http\Request $request
     *
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function check(Request $request)
    {
        $google2fa  = new Google2FA();
        $secret     = Auth::user()->twofa_secret;
        if ($google2fa->verify($request->input('otp'), $secret)) {
            session(['2fa_verified' => true]);
            return redirect("/");
        }
        return redirect()->back()->with('error', __('Incorrect Code. Please try again...')); 
    }

    /**
     * Disable 2FA for the authenticated user.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function disable()
    {
        try {            
            $user           =  Auth::user();
            $user->is_2fa   = false;
            $user->save();
                return redirect()->back()->with('success', __('2 FA successfully disabled.'));
        } catch (\Throwable $th) {
            Log::error('2FA Disable Error: '.$th->getMessage());
            return redirect()->back()->with('error', __('Something went wrong. Please try again...'));
        }
    }
}
