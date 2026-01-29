<?php

namespace App\Http\Requests\Admin\Suspension;

use Illuminate\Foundation\Http\FormRequest;

class StoreSuspension extends FormRequest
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
            'member_id'  => ['required', 'uuid', 'exists:members,id'],
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'status'     => ['required', 'in:Approved,Permanent,Pending,Rejected'],
            'reason'     => ['required', 'string', 'max:1000'],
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
            'member_id.required'      => 'The member field is required.',
            'member_id.uuid'          => 'The member ID format is invalid.',
            'member_id.exists'        => 'The selected member was not found in the system.',
            'start_date.required'     => 'The start date is required.',
            'start_date.date'         => 'The start date must be a valid date.',
            'end_date.required'       => 'The end date is required.',
            'end_date.date'           => 'The end date must be a valid date.',
            'end_date.after_or_equal' => 'The end date must be the same as or later than the start date.',
            'status.required'         => 'The status field is required.',
            'status.in'               => 'The status must be one of the following: Approved, Pending, Rejected.',
            'reason.required'         => 'The reason field is required.',
            'reason.string'           => 'The reason must be a valid string.',
            'reason.max'              => 'The reason may not be greater than 1000 characters.',
        ];
    }
}
