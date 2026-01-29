<?php

namespace App\Http\Requests\Admin\Member;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMemberProfileRequest extends FormRequest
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
     * Get custom error messages for validator errors.
     */
    public function messages(): array
    {
        return [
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
