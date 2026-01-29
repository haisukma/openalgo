<?php

namespace App\Http\Requests\Admin\PlanMembership;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeatureUpdate extends FormRequest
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
        $detailId           = $this->route('membership_plan_id');
        $membershipPlanId   = $this->route('id');

        return [
            'feature_id' => [
                'required',
                Rule::unique('membership_plan_details', 'feature_id')
                    ->where(function ($query) use ($membershipPlanId, $detailId) {
                        return $query->where('membership_plan_id', $membershipPlanId)
                                    ->when($detailId, fn($q) => $q->where('id', '!=', $detailId));
                    }),
            ],
            'status' => ['required', 'boolean'],
            'description' => ['nullable', 'string', 'max:80'],
        ];
    }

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
