<?php

namespace App\Http\Requests\Admin\User;

use Illuminate\Foundation\Http\FormRequest;

class UserUpdateRequest extends FormRequest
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
            'email'        => ['required', 'email', 'unique:users,email,' . $this->user . ',user_id'],
            'password'     => ['nullable', 'string', 'min:6'],
            'phone_number' => ['nullable', 'numeric'],
            'profile'      => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
        ];
    }

    /**
     * Returns an associative array of custom error messages.
     *
     * The keys of the array are the validation rule names,
     * and the values are the corresponding error messages.
     *
     * @return array<string, string> An associative array of custom error messages.
     */
    public function messages()
    {
        return [
            'name.required'         => 'The name field is required.',
            'name.string'           => 'The name must be a valid text.',
            'name.max'              => 'The name must not exceed 255 characters.',
            
            'email.required'        => 'The email field is required.',
            'email.email'           => 'Please enter a valid email address.',
            'email.unique'          => 'This email address is already in use.',
            
            'password.string'       => 'The password must be a valid text.',
            'password.min'          => 'The password must be at least 6 characters.',
            
            'phone_number.numeric'  => 'The phone number must contain only numbers.',
            
            'profile.image'         => 'The profile must be an image file.',
            'profile.mimes'         => 'The profile must be a file of type: png, jpg, jpeg.',
            'profile.max'           => 'The profile image must not exceed 2MB.',
        ];
    }
}
