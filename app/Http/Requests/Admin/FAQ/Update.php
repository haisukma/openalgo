<?php

namespace App\Http\Requests\Admin\FAQ;

use Illuminate\Foundation\Http\FormRequest;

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
        return [
            'question'    => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'enabled'     => ['nullable', 'boolean'],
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
    public function messages(): array
    {
        return [
            'question.required'    => __('The question field is required.'),
            'question.string'      => __('The question must be a valid text.'),
            'question.max'         => __('The question may not be greater than :max characters.'),
            'description.required' => __('The description field is required.'),
            'description.string'   => __('The description must be a valid text.'),
            'description.max'      => __('The description may not be greater than :max characters.'),
            'enabled.boolean'      => __('The enabled field must be true or false.'),
        ];
    }
}
