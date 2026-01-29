<?php

namespace App\Http\Requests\Admin\Role;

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
            'title'             => ['required','string','max:30','unique:roles,name,' . $this->role . ',id'],
            'user_permission'   => ['required', 'array', 'min:1'],
            'user_permission.*' => ['integer'],
        ];
    }

    /**
     * Return custom error messages for validator errors.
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
            'title.required'           => 'The role title field is required.',
            'title.string'             => 'The role title must be a valid string.',
            'title.max'                => 'The role title may not be greater than :max characters.',
            'title.unique'             => 'This role title already exists. Please choose a different one.',
            'user_permission.required' => 'You must select at least one permission.',
            'user_permission.array'    => 'Invalid format for permissions. Please try again.',
            'user_permission.min'      => 'You must select at least one permission.',
            'user_permission.*.integer'=> 'Each selected permission must be a valid ID.',
        ];
    }
}
