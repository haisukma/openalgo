<?php

namespace App\Http\Requests\Admin\Feature;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class Update extends FormRequest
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
        $featureId = $this->route('id');
        return [
            'feature_name' => ['required','string','max:50',
                Rule::unique('features', 'feature_name')->ignore($featureId, 'id'),
            ],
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
            'feature_name.required' => 'Feature name is required.',
            'feature_name.max'      => 'Feature name cannot be longer than 50 characters.',
            'feature_name.unique'   => 'Feature name must be unique.',
        ];
    }
}
