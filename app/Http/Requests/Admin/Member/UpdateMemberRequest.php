<?php

namespace App\Http\Requests\Admin\Member;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMemberRequest extends FormRequest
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
        $id = $this->route('id');
        return [
            'member_name'       => ['required', 'string', 'max:255'],
            'member_email'      => ['required','email','max:255','unique:users,email,' . $id . ',user_id'],
            'member_password'   => ['nullable', 'string', 'min:6'],
            'phone_number'      => ['required', 'string', 'max:20'],
            'profile'           => ['nullable', 'image', 'max:2048'],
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
            'member_name.required'     => 'Please enter the member name.',
            'member_name.max'          => 'The name may not be greater than :max characters.',
            'member_email.required'    => 'Please enter an email address.',
            'member_email.email'       => 'Please enter a valid email address.',
            'member_email.unique'      => 'The email has already been taken.',
            'member_password.min'      => 'The password must be at least :min characters.',
            'phone_number.required'    => 'Please enter a phone number.',
            'phone_number.max'         => 'The phone number may not be greater than :max characters.',
            'profile.image'            => 'The profile must be an image file (jpeg, png, etc).',
            'profile.max'              => 'The profile image size may not be greater than 2MB.',
        ];
    }
}
