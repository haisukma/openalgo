<?php

namespace App\Http\Requests\Admin\User;

use Illuminate\Foundation\Http\FormRequest;

class UserStoreRequest extends FormRequest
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
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'unique:users,email'],
            'password'     => ['required', 'string', 'min:6'],
            'role'         => ['required'],
            'phone_number' => ['nullable', 'numeric'],
            'profile'      => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ];
    }

    /**
     * Returns custom error messages for validation errors.
     *
     * This method returns an associative array of custom error messages.
     * The keys of the array are the validation rule names,
     * and the values are the corresponding error messages.
     *
     * @return array<string, string> An associative array of custom error messages.
     */
    public function messages(): array
    {
        return [
            'name.required'         => 'The name field is required.',
            'email.required'        => 'The email field is required.',
            'email.email'           => 'Please enter a valid email address.',
            'email.unique'          => 'This email is already registered.',
            'password.required'     => 'The password field is required.',
            'password.min'          => 'The password must be at least 6 characters.',
            'role.required'         => 'Please select a role.',
            'phone_number.numeric'  => 'The phone number must be numeric.',
            'profile.image'         => 'The profile must be an image.',
            'profile.mimes'         => 'The profile image must be a file of type: png, jpg, jpeg.',
            'profile.max'           => 'The profile image must not be greater than 2MB.',
        ];
    }
}
