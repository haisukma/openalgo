<?php

namespace App\Http\Requests\Website;

use Illuminate\Foundation\Http\FormRequest;

class FooterStore extends FormRequest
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
    public function rules(): array
    {
        return [
            'footer_description'      => 'required|string|max:1000',
            'footer_appstore_link'    => 'nullable|string|max:255|url',
            'footer_playstore_link'   => 'nullable|string|max:255|url',
            'footer_address'          => 'required|string|max:500',
            'footer_email'            => 'required|email|max:255',
            'footer_phone_1'          => 'required|string|max:30',
            'footer_phone_2'          => 'nullable|string|max:30',
            'footer_facebook'         => ['nullable', 'url'],
            'footer_instagram'        => ['nullable', 'url'],
            'footer_linkedin'         => ['nullable', 'url'],
        ];
    }

/**
 * Return validation messages for footer store request.
 *
 * @return array
 */
    public function messages(): array
    {
        return [
            'footer_description.required'    => __('The footer description field is required.'),
            'footer_description.max'         => __('The footer description may not be greater than 1000 characters.'),
            'footer_appstore_link.url'       => __('The App Store link must be a valid URL.'),
            'footer_appstore_link.max'       => __('The App Store link may not be greater than 255 characters.'),
            'footer_playstore_link.url'      => __('The Play Store link must be a valid URL.'),
            'footer_playstore_link.max'      => __('The Play Store link may not be greater than 255 characters.'),
            'footer_address.required'        => __('The address field is required.'),
            'footer_address.max'             => __('The address may not be greater than 500 characters.'),
            'footer_email.required'          => __('The contact email field is required.'),
            'footer_email.email'             => __('Please enter a valid email address.'),
            'footer_email.max'               => __('The contact email may not be greater than 255 characters.'),
            'footer_phone_1.required'        => __('Phone number 1 is required.'),
            'footer_phone_1.max'             => __('Phone number 1 may not be greater than 30 characters.'),
            'footer_phone_2.max'             => __('Phone number 2 may not be greater than 30 characters.'),
            'footer_facebook.url'            => __('The Facebook link must be a valid URL.'),
            'footer_instagram.url'           => __('The Instagram link must be a valid URL.'),
            'footer_linkedin.url'            => __('The LinkedIn link must be a valid URL.'),
        ];
    }
}
