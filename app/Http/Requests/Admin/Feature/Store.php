<?php

namespace App\Http\Requests\Admin\Feature;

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
            'feature_name' => ['required','string','max:50','unique:features,feature_name'],
        ];
    }

    /**
     * Returns custom error messages for validation errors.
     *
     * @return array<string, string> An associative array of custom error messages.
     */
    public function messages(): array
    {
        return [
            'feature_name.required' => 'Feature name is required.',
            'feature_name.max'      => 'Feature name cannot be longer than 50 characters.',
            'feature_name.unique'   => 'Feature name must be unique.',
        ];
    }
}
