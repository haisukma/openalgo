<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\User;
use App\Models\Setting;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PragmaRX\Google2FAQRCode\Google2FA;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\Admin\Account\User2FARequest;
use App\Http\Requests\Admin\Account\UserSeoRequest;
use App\Http\Requests\Admin\Account\UserSmtpRequest;
use App\Http\Requests\Admin\Account\TestEmailRequest;
use App\Http\Requests\Admin\Account\UserAccountRequest;
use App\Http\Requests\Admin\Account\UserCompanyRequest;
use App\Http\Requests\Admin\Account\UserGeneralRequest;
use App\Http\Requests\Admin\Account\UserPaymentRequest;
use App\Http\Requests\Admin\Account\UserPasswordRequest;
use App\Http\Requests\Admin\Account\UserRecaptchaRequest;

class SettingController extends Controller
{

    /**
     * * Constructs middleware for permission "show-setting".
     * The middleware is set only for the index, member methods.
     * The middleware is set only for the footerSetting method.
     * @return view('settings.index', compact('loginUser', 'settings', 'timezones')
     * @throws \Throwable $th
     */
    public function __construct()
    {
        $this->middleware('permission:show-setting|show-setting-member')->only('index');
        $this->middleware('permission:show-footer')->only('footerSetting');
    }

    /**
     * * function index
     * 
     * @return view('settings.index', compact('loginUser', 'settings', 'timezones')
     * @throws \Throwable $th
     */
    public function index()
    {
        try {
            $loginUser  = \Auth::user();
            $settings   = settings();
            $timezones  = config('timezones');
                return view('settings.index', compact('loginUser', 'settings', 'timezones'));        
        } catch (\Throwable $th) {
            Log::error("Page Setting function Error: " . $th->getMessage());
            return redirect()->back()->with('error', 'Failed to load settings');
        }
    }

    /**
     * Retrieves validated data from the request, and updates the user's profile.
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable $th
     */
    public function accountData(UserAccountRequest $request)
    {
        DB::beginTransaction();
        try {
            $data           = $request->validated();
            $user           = auth()->user();
            $profilePath    = $user->profile;

            if ($request->hasFile('profile')) {
                if (!empty($user->profile) && Storage::disk('public')->exists($user->profile)) {
                    Storage::disk('public')->delete($user->profile);
                }

                $file = $request->file('profile');
                $filename = 'upload/profile/' . Str::uuid() . '.' . $file->getClientOriginalExtension();
                $profilePath = $file->storeAs('upload/profile', basename($filename), 'public');
            }
                if (empty($profilePath)) {
                    $profilePath = 'upload/profile/avatar.png';
                }
                    $user->update([
                        'name'         => $data['name'],
                        'email'        => $data['email'],
                        'phone_number' => $data['phone_number'] ?? null,
                        'profile'      => $profilePath,
                    ]);
    
                    DB::commit();
                        return redirect()->back()->with('success', 'Account updated successfully.');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error updating account data: " . $th->getMessage());
                return redirect()->back()->with('error', 'Failed to update account');
        }
    }

    /**
     * Retrieves validated data from the request, and updates the user's password.
     *
     * This function first checks if the current password is correct, and if so, it updates the user's password.
     * If the current password is incorrect, it returns an error.
     *
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable $th
     */
    public function passwordData(UserPasswordRequest $request)
    {
        try {
            $user = auth()->user();
            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'The current password is incorrect.']);
            }
                $user->update([
                    'password' => Hash::make($request->new_password),
                ]);
                    return redirect()->back()->with('success', 'Your password has been updated successfully.');
        } catch (\Throwable $th) {
            Log::error("Error updating password Data: " . $th->getMessage());
                return redirect()->back()->with('error', 'Failed to update password');
        }
    }

    /**
     * Retrieves validated data from the request, and updates the general settings.
     * It first validates the request data, and then updates the general settings.
     * If the validation fails, it returns an error. If the update fails, it rolls back the database transaction and returns an error.
     * If the update is successful, it commits the database transaction and returns a success message.
     *
     * @param UserGeneralRequest $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable $th
     */
    public function generalData(UserGeneralRequest $request)
    {
        DB::beginTransaction();
        try {
                if (!empty($request->application_name)) {
                    Setting::updateOrCreate(
                        ['name' => 'app_name', 'type' => 'general_data'],
                        ['value' => $request->application_name]
                    );
                }

                if ($request->hasFile('logo')) {
                    $logoName = 'logo-' . Str::uuid() . '.png';
                    $path = $request->file('logo')->storeAs('upload/logo', $logoName, 'public');

                    Setting::updateOrCreate(
                        ['name' => 'company_logo', 'type' => 'general_data'],
                        ['value' => $path]
                    );
                }

                if ($request->hasFile('landing_logo')) {
                    $landingLogoName = 'landing_logo_' . Str::uuid() . '.png';
                    $path = $request->file('landing_logo')->storeAs('upload/logo', $landingLogoName, 'public');

                    Setting::updateOrCreate(
                        ['name' => 'landing_logo', 'type' => 'general_data'],
                        ['value' => $path]
                    );
                }

                if ($request->hasFile('favicon')) {
                    $faviconName = 'favicon_' . Str::uuid() . '.png';
                    $path = $request->file('favicon')->storeAs('upload/logo', $faviconName, 'public');

                    Setting::updateOrCreate(
                        ['name' => 'company_favicon', 'type' => 'general_data'],
                        ['value' => $path]
                    );
                }

                if ($request->hasFile('light_logo')) {
                    $lightLogoName = 'light_logo_' . Str::uuid() . '.png';
                    $path = $request->file('light_logo')->storeAs('upload/logo', $lightLogoName, 'public');

                    Setting::updateOrCreate(
                        ['name' => 'light_logo', 'type' => 'general_data'],
                        ['value' => $path]
                    );
                }

                $themeSettings = [
                    'landing_page'             => $request->landing_page ?? 'off',
                    'register_page'            => $request->register_page ?? 'off',
                    'owner_email_verification' => $request->owner_email_verification ?? 'off',
                    'pricing_feature'          => $request->pricing_feature,
                ];

                foreach ($themeSettings as $key => $val) {
                    Setting::updateOrCreate(
                        ['name' => $key, 'type' => 'general_data'],
                        ['value' => $val]
                    );
                }

                DB::commit();
                return redirect()->back()->with('success', 'General settings updated successfully.');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error updating general settings: " . $th->getMessage());
                return redirect()->back()->with('error', 'Failed to update general settings');
        }
    }
    
    /**
     * Retrieves validated data from the request, and updates the SMTP settings.
     * It first validates the request data, and then updates the SMTP settings.
     * If the validation fails, it returns an error. If the update fails, it rolls back the database transaction and returns an error.
     * If the update is successful, it commits the database transaction and returns a success message.
     *
     * @param UserSmtpRequest $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable $th
     */
    public function smtpData(UserSmtpRequest $request)
    {
        DB::beginTransaction();
        try {
                Setting::updateOrCreate(
                    ['name' => 'FROM_NAME', 'type' => 'smtp_settings'],
                    ['value' => $request->sender_name]
                );

                Setting::updateOrCreate(
                    ['name' => 'FROM_EMAIL', 'type' => 'smtp_settings'],
                    ['value' => $request->sender_email]
                );

                Setting::updateOrCreate(
                    ['name' => 'SERVER_DRIVER', 'type' => 'smtp_settings'],
                    ['value' => $request->server_driver]
                );

                Setting::updateOrCreate(
                    ['name' => 'SERVER_HOST', 'type' => 'smtp_settings'],
                    ['value' => $request->server_host]
                );

                Setting::updateOrCreate(
                    ['name' => 'SERVER_USERNAME', 'type' => 'smtp_settings'],
                    ['value' => $request->server_username]
                );

                Setting::updateOrCreate(
                    ['name' => 'SERVER_PASSWORD', 'type' => 'smtp_settings'],
                    ['value' => $request->server_password]
                );

                Setting::updateOrCreate(
                    ['name' => 'SERVER_ENCRYPTION', 'type' => 'smtp_settings'],
                    ['value' => $request->server_encryption]
                );

                Setting::updateOrCreate(
                    ['name' => 'SERVER_PORT', 'type' => 'smtp_settings'],
                    ['value' => $request->server_port]
                );
                DB::commit();
                    app()->forgetInstance('mailer');
                    app()->forgetInstance('mail.manager');
                    app()->forgetInstance('mail');
                        return back()->with('success', 'SMTP settings berhasil diperbarui.')->with('tab', 'email_SMTP_settings');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error updating SMTP settings: " . $th->getMessage());
            return redirect()->back()->with('error', 'Failed to update SMTP settings')->with('tab', 'email_SMTP_settings');
        }
    }

    /**
     * Displays the test email page.
     *
     * This function returns a view that allows the user to send a test email.
     * It does not perform any validation or send any emails.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function smtpTest(Request $request)
    {
        return view('settings.testmail');
    }

    /**
     * Sends a test email to the given email address.
     * It first checks if the user is authenticated, and then sends a test email.
     * If the email is sent successfully, it returns a success message. If the email fails to send, it returns an error.
     * If an exception occurs, it rolls back the database transaction and returns an error.
     *
     * @param TestEmailRequest $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable $th
     */
    public function smtpTestMailSend(TestEmailRequest $request)
    {
        try {            
            if (\Auth::check()) {
                $to             = $request->email;
                $errorMessage   = '';
                $data = [
                    'module' => 'test_mail',
                    'subject' => 'Test Mail',
                    'message' => __('This is a test mail.'),
                ];
    
                $response = sendEmail($to, $data);
                if ($response['status'] == 'error') {
                    $errorMessage = $response['message'];
                    return redirect()->route('setting.index')->with('error', $errorMessage)->with('tab', 'email_SMTP_settings');
                } else {
                    $errorMessage = $response['message'];
                    return redirect()->route('setting.index')->with('success', $errorMessage)->with('tab', 'email_SMTP_settings');
                }
            }
        } catch (\Throwable $th) {
            Log::error("Error sending test email via SMTP settings: " . $th->getMessage());
                return redirect()->route('setting.index')->with('error', 'Failed to send test email. Please check your SMTP settings and try again.')->with('tab', 'email_SMTP_settings');
        }
    }

    /**
     * Updates the payment settings.
     * It first validates the request data, and then updates the payment settings.
     * If the validation fails, it returns an error. If the update fails, it rolls back the database transaction and returns an error.
     * If the update is successful, it commits the database transaction and returns a success message.
     *
     * @param UserPaymentRequest $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable $th
     */
    public function paymentData(UserPaymentRequest $request)
    {
        DB::beginTransaction();
        try {
                $currencyArray = [
                'CURRENCY'              => $request->CURRENCY,
                'CURRENCY_SYMBOL'       => $request->CURRENCY_SYMBOL,
                'bank_transfer_payment' => $request->bank_transfer_payment ?? 'off',
                'STRIPE_PAYMENT'        => $request->stripe_payment ?? 'off',
                'paypal_payment'        => $request->paypal_payment ?? 'off',
                'flutterwave_payment'   => $request->flutterwave_payment ?? 'off',
            ];

            foreach ($currencyArray as $key => $val) {
                Setting::updateOrCreate(
                    [
                        'name'      => $key,
                        'type'      => 'system_payment',
                    ],
                    [
                        'value' => $val,
                    ]
                );
            }

            if ($request->bank_transfer_payment === 'on') {
                $bankArray = [
                    'bank_transfer_payment' => $request->bank_transfer_payment ?? 'off',
                    'bank_name'             => $request->bank_name,
                    'bank_holder_name'      => $request->bank_holder_name,
                    'bank_account_number'   => $request->bank_account_number,
                    'bank_ifsc_code'        => $request->bank_ifsc_code,
                    'bank_other_details'    => $request->bank_other_details ?? '',
                ];

                foreach ($bankArray as $key => $val) {
                    Setting::updateOrCreate(
                        [
                            'name'      => $key,
                            'type'      => 'system_payment',
                        ],
                        [
                            'value' => $val,
                        ]
                    );
                }
            }

            if ($request->stripe_payment === 'on') {
                $stripeArray = [
                    'STRIPE_PAYMENT'            => $request->stripe_payment ?? 'off',
                    'STRIPE_KEY'                => $request->stripe_key,
                    'STRIPE_SECRET'             => $request->stripe_secret,
                    'STRIPE_WEBHOOK_SECRET'     => $request->stripe_Webhook_secret,
                ];

                foreach ($stripeArray as $key => $val) {
                    Setting::updateOrCreate(
                        [
                            'name'      => $key,
                            'type'      => 'system_payment',
                        ],
                        [
                            'value' => $val,
                        ]
                    );
                }
            }

            if ($request->paypal_payment === 'on') {
                $paypalArray = [
                    'paypal_payment'    => $request->paypal_payment ?? 'off',
                    'paypal_mode'       => $request->paypal_mode,
                    'paypal_client_id'  => $request->paypal_client_id,
                    'paypal_secret_key' => $request->paypal_secret_key,
                ];

                foreach ($paypalArray as $key => $val) {
                    Setting::updateOrCreate(
                        [
                            'name'      => $key,
                            'type'      => 'system_payment',
                        ],
                        [
                            'value' => $val,
                        ]
                    );
                }
            }

            if ($request->flutterwave_payment === 'on') {
                $flutterwaveArray = [
                    'flutterwave_payment'    => $request->flutterwave_payment ?? 'off',
                    'flutterwave_public_key' => $request->flutterwave_public_key,
                    'flutterwave_secret_key' => $request->flutterwave_secret_key,
                ];

                foreach ($flutterwaveArray as $key => $val) {
                    Setting::updateOrCreate(
                        [
                            'name'      => $key,
                            'type'      => 'system_payment',
                        ],
                        [
                            'value' => $val,
                        ]
                    );
                }
            }
            DB::commit();
                return redirect()->back()->with('success', __('Payment successfully saved.'))->with('tab', 'payment_settings');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error updating payment Data: " . $th->getMessage());
                return redirect()->back()->with('error', __('Something went wrong.'))->with('tab', 'payment_settings');
        }

    }

    /**
     * Company settings update.
     * 
     * This function will update the company settings.
     * 
     * @param UserCompanyRequest $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable $th
     */
    public function companyData(UserCompanyRequest $request)
    {
        DB::beginTransaction();
        try {
            $settings = $request->except('_token');
            Setting::updateOrCreate(
                ['name' => 'company_name', 'type' => 'company_settings'],
                ['value' => $request->company_name]
            );

            Setting::updateOrCreate(
                ['name' => 'company_email', 'type' => 'company_settings'],
                ['value' => $request->company_email]
            );

            Setting::updateOrCreate(
                ['name' => 'company_phone', 'type' => 'company_settings'],
                ['value' => $request->company_phone]
            );

            Setting::updateOrCreate(
                ['name' => 'company_address', 'type' => 'company_settings'],
                ['value' => $request->company_address]
            );

            Setting::updateOrCreate(
                ['name' => 'timezone', 'type' => 'company_settings'],
                ['value' => $request->timezone]
            );

            Setting::updateOrCreate(
                ['name' => 'CURRENCY_SYMBOL', 'type' => 'company_settings'],
                ['value' => $request->CURRENCY_SYMBOL]
            );

            Setting::updateOrCreate(
                ['name' => 'invoice_number_prefix', 'type' => 'company_settings'],
                ['value' => $request->invoice_number_prefix]
            );

            Setting::updateOrCreate(
                ['name' => 'expense_number_prefix', 'type' => 'company_settings'],
                ['value' => $request->expense_number_prefix]
            );

            Setting::updateOrCreate(
                ['name' => 'company_date_format', 'type' => 'company_settings'],
                ['value' => $request->company_date_format]
            );

            Setting::updateOrCreate(
                ['name' => 'company_time_format', 'type' => 'company_settings'],
                ['value' => $request->company_time_format]
            );
            DB::commit();
                return redirect()->back()->with('success', __('Company setting successfully saved.'))->with('tab', 'company_settings');   
        } catch (\Throwable $th) {
            DB::rollBack();
                Log::error("Error updating company Data: " . $th->getMessage());
                return redirect()->back()->with('error', 'Failed to update company settings')->with('tab', 'company_settings');
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\Admin\Account\UserSeoRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function siteSEOData(UserSeoRequest $request)
    {
        DB::beginTransaction();
        try {
            $settings = $request->except(['_token', 'meta_seo_image']);
            if ($request->hasFile('meta_seo_image')) {
                $file        = $request->file('meta_seo_image');
                $seoFileName = (string) Str::uuid() . '.' . $file->getClientOriginalExtension();
                $file->storeAs('upload/seo', $seoFileName, 'public');

                Setting::updateOrCreate(
                    [
                        'name' => 'meta_seo_image',
                        'type' => 'setting_seo',
                    ],
                    [
                        'value'     => $seoFileName,
                    ]
                );
            }

            foreach ($settings as $key => $val) {
                Setting::updateOrCreate(
                    [
                        'name' => $key,
                        'type' => 'setting_seo',
                    ],
                    [
                        'value'     => $val,
                    ]
                );
            }
            DB::commit();
                return redirect()->back()->with('success', __('Seo setting successfully saved.'))->with('tab', 'site_SEO_settings');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error updating site SEO Data: " . $th->getMessage());
                return redirect()->back()->with('error', 'Failed to update company settings')->with('tab', 'site_SEO_settings');
        }
    }

    /**
     * Update reCAPTCHA settings.
     * 
     * This function will update the reCAPTCHA settings based on the request.
     * 
     * @param UserRecaptchaRequest $request
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable $th
     */
    public function RecaptchaData(UserRecaptchaRequest $request)
    {
        DB::beginTransaction();
        try {
            $settings = $request->except(['_token']);
            
            foreach ($settings as $key => $val) {
                Setting::updateOrCreate(
                    [
                        'name'      => $key,
                        'type'      => 'setting_recaptcha',
                    ],
                    [
                        'value'     => $val ?? NULL,
                    ]
                );
            }

            DB::commit();
            return redirect()
                ->back()
                ->with('success', __('Recaptcha setting successfully saved.'))
                ->with('tab', 'recaptcha_settings');
        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error("Error updating reCAPTCHA Data: " . $th->getMessage());
            return redirect()->back()->with('error', 'Failed to update reCAPTCHA settings')->with('tab', 'recaptcha_settings');
        }
    }

    /**
     * Enable 2FA for a user.
     *
     * This function will verify the input OTP with the stored secret
     * and update the user's 2FA secret if the OTP is valid.
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     * @throws \Throwable $th
     */
    public function twofaEnable(User2FARequest $request)
    {
        try {            
            $user       = Auth::user();
            $google2fa  = new Google2FA();
            $secret     = $user->twofa_secret;
            if ($google2fa->verify($request->input('otp'), $secret)) {
                $user->is_2fa = true;
                $user->save();
                session(['2fa_verified' => true]);
                    return redirect()->back()->with('success', __('2 FA successfully enabled.'))->with('tab', '2FA');
            }
                throw ValidationException::with('error', __('Incorrect value. Please try again....'))->with('tab', '2FA');
        } catch (\Throwable $th) {
            Log::error("Error updating 2FA Data: " . $th->getMessage());
                return redirect()->back()->with('error', __('Something went wrong. Please try again...'))->with('tab', '2FA');  
        }
    }

    /**
     * This function will return the footer settings page with the available pages.
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function footerSetting(Request $request)
    {
        $loginUser  = Auth::user();
        $pages      = Page::where('enabled', 1)->pluck('title', 'id');
            return view('home_pages.footerSetting', compact('loginUser', 'pages'));
    }

    /**
     * Saves the footer settings for a specific column.
     *
     * @param Request $request
     * @param int $id The ID of the footer column to save.
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Throwable $th
     */
    public function footerData(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            try {
                $settingsData = [
                    'footer_column_' . $id => $request->input('footer_column_'. $id),
                    'footer_column_' . $id . '_pages' => $request->input('footer_column_'. $id . '_pages', []),
                    'footer_column_' . $id . '_enabled' => $request->input('footer_column_'. $id . '_enabled', 'inactive'),
                ];

                foreach ($settingsData as $name => $value) {
                    $setting = Setting::firstOrCreate(['name' => $name]);
                    $setting->value = is_array($value) ? json_encode($value) : $value;
                    $setting->type  = 'setting_footer';
                    $setting->save();
                }
                DB::commit();
                    return redirect()->back()->with('success', __('Footer setting successfully saved.'))->with('tab', $request->tab);;
            } catch (\Throwable $th) {
                DB::rollBack();
                return redirect()->back()->with('error', __('Failed to save footer setting. Please try again.'));
            }
        } catch (\Throwable $th) {
            Log::error("Error updating footer Data: " . $th->getMessage());
            return redirect()->back()->with('error', 'Failed to update footer settings')->with('tab', $request->tab);
        }
    }

    public function accountDelete(Request $request)
    {
        $loginUser = \Auth::user();
        $loginUser->delete();

        return redirect()->back()->with('success', 'Your account successfully deleted.');
    }

    public function lanquageChange($lang)
    {
        $user = \Auth::user();
        $user->lang = $lang;
        $user->save();

        return redirect()->back()->with('success', __('Language successfully changed.'));
    }

    public function themeSettings(Request $request)
    {
        $themeSettings = $request->all();
        unset($themeSettings['_token']);

        foreach ($themeSettings as $key => $val) {
            \DB::insert(
                'insert into settings (`value`, `name`,`type`,`parent_id`) values (?, ?, ?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`) ',
                [
                    $val,
                    $key,
                    'common',
                    parentId(),
                ]
            );
        }

        return redirect()->back()->with('success', __('Theme settings save successfully.'));
    }
}
