<?php

namespace App\Http\Requests\Admin\Account;

use Illuminate\Foundation\Http\FormRequest;

class User2FARequest extends FormRequest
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
            'otp' => [
                'required',
                'digits:6',
                'numeric',
            ],
        ];
    }

    /**
     * Returns an associative array of custom error messages.
     * The keys of the array are the names of the validation rules
     * and the values are the corresponding error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'otp.required' => __('OTP code is required.'),
            'otp.digits'   => __('OTP code must be exactly 6 digits.'),
            'otp.numeric'  => __('OTP code must contain only numbers.'),
        ];
    }
}
