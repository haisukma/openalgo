<?php

namespace App\Http\Requests\Admin\Features;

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
            'feature_name' => [
                'required',
                'string',
                'max:50',
                'unique:permissions,permission,NULL,id,is_featured,1',
            ],
            'category_feature' => [
                'required',
                'string',
                'regex:/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            ],
            'user_roles'    => ['required', 'array', 'min:1'],
            'user_roles.*'  => ['string'],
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
            'feature_name.required'     => 'The feature name field is required.',
            'feature_name.string'       => 'The feature name must be a valid string.',
            'feature_name.max'          => 'The feature name may not be greater than 50 characters.',
            'feature_name.unique'       => 'The feature name has already been taken. Please choose a different name.',

            'category_feature.required' => 'The category feature field is required.',
            'category_feature.string'   => 'The category feature must be a valid string.',
            'category_feature.regex'    => 'The category feature must be a valid UUID version 4.',

            'user_roles.required'       => 'Please select at least one User Role.',
            'user_roles.array'          => 'Invalid data format for User Roles.',
            'user_roles.min'            => 'Please select at least one User Role.',
        ];
    }
}
