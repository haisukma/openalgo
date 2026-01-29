<?php

namespace App\Http\Requests\Admin\Account;

use Illuminate\Foundation\Http\FormRequest;

class UserSmtpRequest extends FormRequest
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
            'sender_name'       => 'required|string|max:255',
            'sender_email'      => 'required|email|max:255',
            'server_driver'     => 'required|string|max:50',
            'server_host'       => 'required|string|max:255',
            'server_port'       => 'required|numeric',
            'server_username'   => 'required|string|max:255',
            'server_password'   => 'required|string|max:255',
            'server_encryption' => 'required|string|in:ssl,tls,null', 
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
            'sender_name.required'       => 'The sender name field is required.',
            'sender_email.required'      => 'The sender email field is required.',
            'sender_email.email'         => 'Please provide a valid email address.',
            'server_driver.required'     => 'The SMTP driver field is required.',
            'server_host.required'       => 'The SMTP host field is required.',
            'server_port.required'       => 'The SMTP port field is required.',
            'server_port.numeric'        => 'The SMTP port must be a number.',
            'server_username.required'   => 'The SMTP username field is required.',
            'server_password.required'   => 'The SMTP password field is required.',
            'server_encryption.required' => 'The SMTP encryption field is required.',
            'server_encryption.in'       => 'The SMTP encryption must be one of: ssl, tls, or null.',
        ];
    }
}
