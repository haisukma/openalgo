<?php

namespace App\Http\Requests\Admin\Permission;

use Illuminate\Foundation\Http\FormRequest;

class Store extends FormRequest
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

            'title'         => ['required', 'string', 'max:50', 'unique:permissions,name'],
            'module_id'     => ['required'],
            'user_roles'    => ['required', 'array', 'min:1'],
            'user_roles.*'  => ['string'],
            'is_only_root'  => ['nullable', 'boolean'],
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
            'title.required'        => 'The permission name is required.',
            'title.string'          => 'The permission name must be a string.',
            'title.max'             => 'The permission name may not be greater than :max characters.',
            'title.unique'          => 'This permission name already exists. Please choose a different one.',
            'module_id.required'    => 'The Module field is required.',
            'user_roles.required'   => 'Please select at least one User Role.',
            'user_roles.array'      => 'Invalid data format for User Roles.',
            'user_roles.min'        => 'Please select at least one User Role.',
            'is_only_root.boolean'  => 'The feature flag must be true or false.',
        ];
    }
}
