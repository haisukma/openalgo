<?php

namespace App\Http\Requests\Member\SubscriptionPlan;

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
            'plan_id' => ['required'],
            'start_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * Return custom error messages for validation
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'plan_id.required'          => __('Plan is required.'),

            'start_date.required'       => __('Start date is required.'),
            'start_date.date'           => __('Start date must be a valid date.'),

            'expiry_date.required'       => __('Expiry date is required.'),
            'expiry_date.date'           => __('Expiry date must be a valid date.'),
            'expiry_date.after_or_equal' => __('Expiry date must be after or equal to start date.'),
        ];
    }
}
