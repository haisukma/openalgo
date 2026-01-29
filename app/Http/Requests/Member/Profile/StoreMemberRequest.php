<?php

namespace App\Http\Requests\Member\Profile;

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
    public function rules()
    {
        $id = auth()->user()->memberProfile->id ?? null;
        return [
            'first_name'                    => 'required|string|max:255',
            'last_name'                     => 'required|string|max:255',
            'dob'                           => 'required|date',
            'address'                       => 'required|string|max:500',
            'gender'                        => 'required|in:Male,Female',
            'emergency_contact_information' => 'required|string|max:1000',
            'notes'                         => 'required|string|max:1000',
        ];
    }

    /**
     * Custom error messages for validator errors.
     *
     * @return array<string, string> An associative array of custom error messages.
     */
    public function messages(): array
    {
        return [
            'first_name.required'                       => 'First name is required.',
            'last_name.required'                        => 'Last name is required.',
            'dob.required'                              => 'Date of birth is required.',
            'dob.date'                                  => 'Date of birth must be a valid date.',
            'address.required'                          => 'Address is required.',
            'gender.required'                           => 'Gender is required.',
            'gender.in'                                 => 'Please select a valid gender.',
            'emergency_contact_information.required'    => 'Emergency contact information is required.',
            'notes.required'                            => 'Notes are required.',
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
            'dob' => 'date of birth',
        ];
    }
}
