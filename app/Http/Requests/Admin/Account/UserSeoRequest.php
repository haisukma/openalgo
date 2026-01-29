<?php

namespace App\Http\Requests\Admin\Account;

use Illuminate\Foundation\Http\FormRequest;

class UserSeoRequest extends FormRequest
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
            'meta_seo_title'       => 'required|string|max:255',
            'meta_seo_keyword'     => 'required|string|max:255',
            'meta_seo_description' => 'required|string|max:500',
            'meta_seo_image'       => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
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
            'meta_seo_title.required'       => 'The Meta Title field is required.',
            'meta_seo_title.string'         => 'The Meta Title must be a valid text.',
            'meta_seo_title.max'            => 'The Meta Title may not be greater than 255 characters.',

            'meta_seo_keyword.required'     => 'The Meta Keyword field is required.',
            'meta_seo_keyword.string'       => 'The Meta Keyword must be a valid text.',
            'meta_seo_keyword.max'          => 'The Meta Keyword may not be greater than 255 characters.',

            'meta_seo_description.required' => 'The Meta Description field is required.',
            'meta_seo_description.string'   => 'The Meta Description must be a valid text.',
            'meta_seo_description.max'      => 'The Meta Description may not be greater than 500 characters.',

            'meta_seo_image.image'          => 'The Meta Image must be an image file.',
            'meta_seo_image.mimes'          => 'The Meta Image must be a file of type: jpg, jpeg, png, gif, webp.',
            'meta_seo_image.max'            => 'The Meta Image may not be larger than 2 MB.',
        ];
    }
}
