<?php

namespace App\Http\Requests\Admin\Account;

use Illuminate\Foundation\Http\FormRequest;

class UserGeneralRequest extends FormRequest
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
            'application_name'          => ['required', 'string', 'max:255'],
            'logo'                      => ['nullable', 'mimes:png,jpg,jpeg|max:2048'],
            'landing_logo'              => ['nullable', 'mimes:png,jpg,jpeg|max:2048'],
            'favicon'                   => ['nullable', 'mimes:png,jpg,jpeg|max:2048'],
            'light_logo'                => ['nullable', 'mimes:png,jpg,jpeg|max:2048'],
            'owner_email_verification'  => ['nullable', 'in:on,off'],
            'register_page'             => ['nullable', 'in:on,off'],
            'landing_page'              => ['nullable', 'in:on,off'],
            'pricing_feature'           => ['nullable', 'in:on,off'],
        ];
    }

    /**
     * Get the validation error messages.
     *
     * This method returns an associative array. The keys of the array are
     * the names of the validation rules and the values are the corresponding
     * error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'application_name.required'     => 'Application name is required.',
            'logo.mimes'                    => 'Logo must be a PNG file.',
            'landing_logo.mimes'            => 'Landing logo must be a PNG file.',
            'favicon.mimes'                 => 'Favicon must be a PNG file.',
            'light_logo.mimes'              => 'Light logo must be a PNG file.',
            'owner_email_verification.in'   => 'Invalid value for owner email verification.',
            'register_page.in'              => 'Invalid value for registration page.',
            'landing_page.in'               => 'Invalid value for landing page.',
            'pricing_feature.in'            => 'Invalid value for pricing feature.',
        ];
    }
}
