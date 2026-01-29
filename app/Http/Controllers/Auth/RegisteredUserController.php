<?php

namespace App\Http\Controllers\Auth;

use Carbon\Carbon;
use Stripe\Stripe;
use App\Models\Page;
use App\Models\User;
use App\Models\Member;
use App\Models\Membership;
use Illuminate\Support\Str;
use App\Models\StripPayment;
use Illuminate\Http\Request;
use Stripe\Checkout\Session;
use App\Models\MembershipPlan;
use Illuminate\Validation\Rules;
use App\Models\MembershipPayment;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Providers\RouteServiceProvider;
use PragmaRX\Google2FAQRCode\Google2FA;
use App\Http\Requests\Auth\RegisterRequest;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        if (captchaSettings()['google_recaptcha'] === 'on') {
            $settings = captchaSettings();
            if (!empty($settings['google_recaptcha_key'])) {
                config(['captcha.sitekey' => $settings['google_recaptcha_key']]);
                config(['captcha.secret'  => $settings['google_recaptcha_secret'] ?? '']);
            }
        }

        $user = User::find(1);
        \App::setLocale($user->lang);
        $registerPage = getSettingsValByName('register_page');

        if ($registerPage == 'on') {
            $menu       = Page::where('slug', 'terms_conditions')->first();
            $membership = MembershipPlan::orderBy('plan_order', 'asc')
                            ->get()
                            ->mapWithKeys(function ($item) {
                                return [$item->id => $item->plan_name . ' - ' . subscriptionPaymentSettings()['CURRENCY_SYMBOL'] . $item->price_discount * $item->qty . " / $item->qty $item->duration"];
                            })->prepend('Select Plan', '');
                return view('auth.register', compact('menu', 'membership'));
        } else {
            return view('auth.login');
        }
    }

    /**
     * Handle an incoming registration request.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(RegisterRequest $request)
    {
        DB::beginTransaction();
        try {
            
            $google2fa  = new Google2FA();
            $secret     = $google2fa->generateSecretKey();

            $account = User::create([
                'name'              => $request->name,
                'email'             => $request->email,
                'password'          => Hash::make($request->password),
                'type'              => 'member',
                'lang'              => 'english',
                'twofa_secret'      => $secret,
            ]);
            
            $plan = MembershipPlan::with('role')->findOrFail($request->plan_id);
            $account->assignRole($plan->role->name);
            $member = Member::create([
                'user_id' => $account->id,
            ]);

            $newMembership  = Membership::create([
                'member_id'         => $member->id,
                'plan_id'           => $request->plan_id,
                'change_by_admin '  => 0,
                'start_date'        => $request->start_date,
                'expiry_date'       => $request->expiry_date,
                'status'            => $plan->is_free ? 'Active' : 'Inactive',
            ]);
    
            $payment = MembershipPayment::create([
                'membership_id'     => $newMembership->id,
                'plan_id'           => $request->plan_id,
                'payment_id'        => Str::uuid(),
                'transaction_id'    => Str::uuid(),
                'status'            => $plan->is_free ? 'Paid' : 'Unpaid',
                'amount'            => $newMembership->plans->price_discount * $newMembership->plans->qty,
            ]);

            if (!$plan->is_free) {
                Stripe::setApiKey(paymentSettings()['STRIPE_SECRET']);
                $session = Session::create([
                    'payment_method_types' => ['card'],
                    'line_items' => [[
                        'price_data' => [
                            'currency' => 'usd',
                            'product_data' => [
                                'name' => "Subscription Plan - " . $newMembership->plans->plan_name,
                            ],
                            'unit_amount' => ($newMembership->plans->price_discount * $newMembership->plans->qty) * 100,
                        ],
                        'quantity' => 1,
                    ]],
                    'mode' => 'payment',
                    'client_reference_id' => $payment->payment_id,
                    'success_url' => route('payment.subscription.pay.success', $payment->id),
                    'cancel_url' => route('subscription.plan.index'),
                ]);
        
                StripPayment::create([
                    'membership_payment_id' => $payment->id,
                    'stripe_session_id'     => $session->id,
                    'status'                => $session->payment_status,
                    'amount_total'          => $session->amount_total / 100,
                    'currency'              => $session->currency,
                    'checkout_url'          => $session->url,
                    'stripe_created_at'     => Carbon::createFromTimestamp($session->created),
                    'stripe_expires_at'     => Carbon::createFromTimestamp($session->expires_at),
                ]);
            }

            $token  = sha1($account->email);
            $url    = route('email-verification', $token);
                $account->email_verification_token = $token;
                $account->save();
                    $data = [
                        'module'    => 'email_verification',
                        'subject'   => 'Email Verification',
                        'email'     => $account->email,
                        'name'      => $account->name,
                        'url'       => $url,
                        'logo'      => getSettingsValByName('company_logo'),
                    ];
                        $to = $account->email;
                        $response = sendEmailVerification($to, $data);
            DB::commit();
            Auth::login($account);
                return redirect()->route('dashboard')->with('success', __('Registration successfully.'));
        } catch (\Throwable $th) {
            Log::error('Registration Error: ' . $th->getMessage());
            DB::rollBack();
            return redirect()->back()->with('error', __('Failed to register. Please try again.'));
        }
    }
}
