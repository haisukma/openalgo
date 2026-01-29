<?php

namespace App\Http\Requests\Admin\Account;

use Illuminate\Foundation\Http\FormRequest;

class UserRecaptchaRequest extends FormRequest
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
        return [
            'google_recaptcha'              => 'nullable',
            'google_recaptcha_key'          => 'nullable|string|max:255',
            'google_recaptcha_secret'       => 'nullable|string|max:255',
            'turnstile_enable'              => 'nullable',
            'cloudflare_turnstile_sitekey'  => 'nullable|string|max:255',
            'cloudflare_turnstile_secret'   => 'nullable|string|max:255',
        ];
    }

    /**
     * Returns an associative array of custom error messages.
     * The keys of the array are the validation rule names,
     * and the values are the corresponding error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'google_recaptcha.in'                   => 'Google reCAPTCHA must be "on" when selected.',
            'google_recaptcha_key.string'           => 'Google reCAPTCHA key must be a valid string.',
            'google_recaptcha_key.max'              => 'Google reCAPTCHA key may not be greater than 255 characters.',
            'google_recaptcha_secret.string'        => 'Google reCAPTCHA secret must be a valid string.',
            'google_recaptcha_secret.max'           => 'Google reCAPTCHA secret may not be greater than 255 characters.',
            
            'turnstile_enable.in'                   => 'Cloudflare Turnstile must be "on" when selected.',
            'cloudflare_turnstile_sitekey.string'   => 'Cloudflare Turnstile sitekey must be a valid string.',
            'cloudflare_turnstile_sitekey.max'      => 'Cloudflare Turnstile sitekey may not be greater than 255 characters.',
            'cloudflare_turnstile_secret.string'    => 'Cloudflare Turnstile secret must be a valid string.',
            'cloudflare_turnstile_secret.max'       => 'Cloudflare Turnstile secret may not be greater than 255 characters.',
        ];
    }
}
