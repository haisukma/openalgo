<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rules;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $rules = [
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password'      => ['required', 'confirmed', Rules\Password::defaults()],

            'plan_id'       => ['required'],
            'start_date'    => ['required', 'date'],
            'expiry_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'agree'         => ['accepted'],
        ];

        if (captchaSettings()['google_recaptcha'] === 'on') {
            config(['captcha.secret' => captchaSettings()['google_recaptcha_secret']]);
            config(['captcha.sitekey' => captchaSettings()['google_recaptcha_key']]);

            $rules['g-recaptcha-response'] = ['required', 'captcha'];
        }

        elseif (captchaSettings()['cloudflare_recaptcha'] === 'on') {
            $rules['cf-turnstile-response'] = [
                'required',
                function ($attribute, $value, $fail) {
                    Log::info('Turnstile response:', ['value' => $value]);

                    $secret = captchaSettings()['cloudflare_turnstile_secret'] ?? null;
                    if (!$secret) {
                        Log::error('Turnstile secret tidak ditemukan di database.');
                        return $fail('Captcha is not configured correctly.');
                    }

                    $response = Http::asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                        'secret'   => $secret,
                        'response' => $value,
                        'remoteip' => request()->ip(),
                    ])->json();

                    Log::info('Turnstile verification response:', ['response' => $response]);

                    if (!($response['success'] ?? false)) {
                        $fail('Invalid captcha.');
                    }
                }
            ];
        }

        return $rules;
    }

    /**
     * Custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'name.required'                   => __('The name field is required.'),
            'name.string'                     => __('The name must be a valid string.'),
            'name.max'                        => __('The name may not be greater than 255 characters.'),

            'email.required'                  => __('The email field is required.'),
            'email.string'                    => __('The email must be a valid string.'),
            'email.email'                     => __('Please enter a valid email address.'),
            'email.max'                       => __('The email may not be greater than 255 characters.'),
            'email.unique'                    => __('This email address is already registered.'),

            'password.required'               => __('The password field is required.'),
            'password.confirmed'              => __('The password confirmation does not match.'),

            'plan_id.required'                => __('Plan is required.'),
            'start_date.required'             => __('Start date is required.'),
            'start_date.date'                 => __('Start date must be a valid date.'),
            'expiry_date.required'            => __('Expiry date is required.'),
            'expiry_date.date'                => __('Expiry date must be a valid date.'),
            'expiry_date.after_or_equal'      => __('Expiry date must be after or equal to start date.'),
            'agree.accepted'                  => __('You must agree to the Terms and Conditions.'),

            'g-recaptcha-response.required'   => __('Captcha verification is required.'),
            'g-recaptcha-response.captcha'    => __('Captcha verification failed, please try again.'),
            'cf-turnstile-response.required'  => __('Captcha verification is required.'),
        ];
    }
}
