<?php

namespace App\Http\Requests\Admin\PlanMembership;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeatureStore extends FormRequest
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
    /**
     * rules() returns the following rules:
     * feature_id:
     *  - required
     *  - unique within membership_plan_details if membership_plan_id is the same as the route parameter 'id'
     * status:
     *  - required
     *  - boolean
     * description:
     *  - nullable
     *  - string
     *  - max:50
     */
    public function rules()
    {
        $membershipPlanId = $this->route('id');
        return [
            'feature_id'    => [
                'required',
                Rule::unique('membership_plan_details', 'feature_id')
                    ->where(function ($query) use ($membershipPlanId) {
                        return $query->where('membership_plan_id', $membershipPlanId);
                    }),
            ],
            'status'        => ['required', 'boolean'],
            'description'   => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * Custom error messages for validation errors.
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
            'feature_id.required'       => 'The feature name field is required.',
            'feature_id.unique'         => 'This feature has already been added.',
            'status.required'           => 'The Status feature field is required.',
            'status.boolean'            => 'The Status feature must be either true or false.',
            'description.max'           => 'The description feature may not be greater than 80 characters.',
        ];
    }
}
