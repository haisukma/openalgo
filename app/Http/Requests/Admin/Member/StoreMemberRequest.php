<?php

namespace App\Http\Requests\Admin\Member;

use Illuminate\Foundation\Http\FormRequest;

class StoreMemberRequest extends FormRequest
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
    public function rules(): array
    {
        return [
            'member_name'                   => ['required', 'string', 'max:255'],
            'member_email'                  => ['required', 'email', 'max:255', 'unique:users,email'],
            'member_password'               => ['required', 'string', 'min:6'],
            'phone_number'                  => ['required', 'string', 'max:20'],
            'profile'                       => ['nullable', 'image', 'max:2048'],

            'first_name'                    => ['required', 'string', 'max:255'],
            'last_name'                     => ['required', 'string', 'max:255'],
            'dob'                           => ['required', 'date', 'before:today'],
            'address'                       => ['required', 'string', 'max:500'],
            'gender'                        => ['required', 'in:Male,Female'],
            'emergency_contact_information' => ['nullable', 'string', 'max:500'],
            'notes'                         => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Custom attribute names for validator errors.
     *
     * This is necessary when using the message bag in our views.
     * Laravel uses the property name as translation keys to lookup the displayable
     * error messages except for attributes listed here. You can overwrite any
     * attribute using this method. The attribute name specified in the rules
     * will be used as the key for translation strings in the validation language
     * files.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'member_name'     => 'name',
            'member_email'    => 'email',
            'member_password' => 'password',
            'phone_number'    => 'phone number',
            'profile'         => 'profile image',
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string> An array of custom error messages.
     */
    public function messages(): array
    {
        return [
            'member_name.required'                  => 'Please enter the member name.',
            'member_name.max'                       => 'The name may not be greater than :max characters.',
            'member_email.required'                 => 'Please enter an email address.',
            'member_email.email'                    => 'Please enter a valid email address.',
            'member_email.unique'                   => 'The email has already been taken.',
            'member_password.required'              => 'Please enter a password.',
            'member_password.min'                   => 'The password must be at least :min characters.',
            'phone_number.max'                      => 'The phone number may not be greater than :max characters.',
            'profile.image'                         => 'The profile must be an image file (jpeg, png, etc).',
            'profile.max'                           => 'The profile image size may not be greater than 2MB.',

            'first_name.required'                   => 'The first name field is required.',
            'last_name.required'                    => 'The last name field is required.',
            'dob.required'                          => 'The date of birth is required.',
            'dob.date'                              => 'Please enter a valid date of birth.',
            'dob.before'                            => 'The date of birth must be a date before today.',
            'address.required'                      => 'The address field is required.',
            'address.max'                           => 'The address may not exceed :max characters.',
            'gender.required'                       => 'The gender field is required.',
            'gender.in'                             => 'The selected gender is invalid.',
            'emergency_contact_information.max'     => 'The emergency contact information may not exceed :max characters.',
            'notes.max'                             => 'The notes field may not exceed :max characters.',
        ];
    }
}
