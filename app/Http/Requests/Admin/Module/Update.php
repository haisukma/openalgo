<?php

namespace App\Http\Requests\Admin\Module;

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
            'module_name'       => ['required','string','max:35','unique:modules,module_name,' . $this->id . ',id'],
            'is_featured'       => ['nullable', 'boolean'],
            'is_only_root'      => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'module_name.required'      => 'The module name field is required.',
            'module_name.max'           => 'The module name may not be greater than 35 characters.',
            'module_name.unique'        => 'The module name has already been taken.',
            'is_featured.boolean'       => 'The feature flag must be true or false.',
            'is_only_root.boolean'      => 'The feature flag must be true or false.',
        ];
    }
}
