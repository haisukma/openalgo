<?php

namespace App\Http\Requests\Admin\PlanMembership;

use Illuminate\Foundation\Http\FormRequest;

class PlanUpdate extends FormRequest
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
            'plan_name'        => ['required', 'string', 'max:30'],
            'plan_order'       => ['required', 'integer'],
            'price'            => ['required', 'numeric', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'price_discount'   => ['required', 'numeric', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'percent_discount' => ['required', 'numeric', 'regex:/^\d{1,6}(\.\d{1,2})?$/'],
            'qty'              => ['required', 'integer'],
            'duration'         => ['required', 'in:Month,Year'],
            'type_plan'        => ['required', 'boolean'],
            'plan_description' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * Custom error messages for validator errors.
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
            'plan_name.required'        => 'The plan name field is required.',
            'plan_name.max'             => 'The plan name may not be greater than 30 characters.',
            'plan_order.required'       => 'The plan order field is required.',
            'plan_order.integer'        => 'The plan order must be an integer.',
            'price.required'            => 'The price field is required.',
            'price.numeric'             => 'The price must be a number.',
            'price.regex'               => 'The price must be a valid decimal with up to 8 digits and 2 decimal places.',
            'price_discount.required'   => 'The price discount field is required.',
            'price_discount.numeric'    => 'The price discount must be a number.',
            'price_discount.regex'      => 'The price discount must be a valid decimal with up to 8 digits and 2 decimal places.',
            'percent_discount.required' => 'The percent discount field is required.',
            'percent_discount.numeric'  => 'The percent discount must be a number.',
            'percent_discount.regex'    => 'The percent discount must be a valid decimal with up to 8 digits and 2 decimal places.',
            'qty.required'              => 'The quantity field is required.',
            'qty.integer'               => 'The quantity must be an integer.',
            'duration.required'         => 'The duration field is required.',
            'duration.in'               => 'The duration must be either Month or Year.',
            'type_plan.required'        => 'The type plan field is required.',
            'type_plan.boolean'         => 'The type plan must be either true or false.',
            'plan_description.max'      => 'The plan description may not be greater than 30 characters.',
        ];
    }
}
