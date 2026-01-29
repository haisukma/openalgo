<?php

namespace App\Http\Requests\Admin\CustomPage;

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
            'title'        => ['required', 'string', 'max:255'],
            'enabled_page' => ['nullable', 'boolean'],
            'content'      => ['required', 'string'],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string> An associative array of custom error messages.
     */
    public function messages(): array
    {
        return [
            'title.required'       => 'The title field is required.',
            'title.max'            => 'The title may not be greater than 255 characters.',
            'enabled_page.boolean' => 'The enabled page field must be true or false.',
            'content.required'     => 'The content field is required.',
        ];
    }
}
