<?php

namespace App\Http\Requests\Admin\Account;

use Illuminate\Foundation\Http\FormRequest;

class UserAccountRequest extends FormRequest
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
        $userId = auth()->id();
        return [
            'name'          => 'required|string|max:50',
            'email'         => 'required|email|unique:users,email,' . $userId,
            'phone_number'  => 'nullable|regex:/^\+?[0-9]+$/',
            'profile'       => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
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
            'name.required'         => 'The name field is required.',
            'name.max'              => 'The name may not be greater than 50 characters.',
            'email.required'        => 'The email field is required.',
            'email.email'           => 'Please enter a valid email address.',
            'email.unique'          => 'This email is already in use.',
            'phone_number.regex'    => 'The phone number must contain only numbers and may start with +.',
            'profile.image'         => 'The profile must be an image.',
            'profile.mimes'         => 'The profile must be a file of type: jpg, jpeg, png.',
            'profile.max'           => 'The profile may not be greater than 2 MB.',
        ];
    }   
}
