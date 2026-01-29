<?php

namespace App\Http\Requests\Admin\MemberProfile;

use Illuminate\Foundation\Http\FormRequest;

class StoreMemberProfileRequest extends FormRequest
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
            'first_name'                   => ['required', 'string', 'max:255'],
            'last_name'                    => ['required', 'string', 'max:255'],
            'email'                        => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'                        => ['required', 'string', 'max:20'],
            'dob'                          => ['required', 'date', 'before:today'],
            'address'                      => ['required', 'string', 'max:500'],
            'gender'                       => ['required', 'in:Male,Female'],
            'emergency_contact_information'=> ['nullable', 'string', 'max:500'],
            'notes'                        => ['nullable', 'string', 'max:1000'],
            'image'                        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Custom error messages for validator errors.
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
            'first_name.required'                   => 'The first name field is required.',
            'last_name.required'                    => 'The last name field is required.',
            'email.required'                        => 'The email address is required.',
            'email.email'                           => 'Please provide a valid email address.',
            'email.unique'                          => 'This email address is already in use.',
            'phone.required'                        => 'The phone number is required.',
            'phone.max'                             => 'The phone number may not exceed :max characters.',
            'dob.required'                          => 'The date of birth is required.',
            'dob.date'                              => 'Please enter a valid date of birth.',
            'dob.before'                            => 'The date of birth must be a date before today.',
            'address.required'                      => 'The address field is required.',
            'address.max'                           => 'The address may not exceed :max characters.',
            'gender.required'                       => 'The gender field is required.',
            'gender.in'                             => 'The selected gender is invalid.',
            'emergency_contact_information.max'     => 'The emergency contact information may not exceed :max characters.',
            'notes.max'                             => 'The notes field may not exceed :max characters.',
            'image.image'                           => 'The uploaded file must be an image.',
            'image.mimes'                           => 'The image must be a file of type: jpg, jpeg, png, or webp.',
            'image.max'                             => 'The image size must not exceed 2MB.',
        ];
    }
}
