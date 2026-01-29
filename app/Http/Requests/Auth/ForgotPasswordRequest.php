<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Rules;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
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
            'email' => ['required', 'email', 'exists:users,email'],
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
     * Custom error messages (English - US).
     */
    public function messages(): array
    {
        return [
            'email.required'    => 'Please enter your email address.',
            'email.email'       => 'Please enter a valid email address.',
            'email.exists'      => 'We could not find an account with that email address.',
        ];
    }
}
