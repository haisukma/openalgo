<?php

namespace App\Http\Requests\Admin\Account;

use Illuminate\Foundation\Http\FormRequest;

class UserCompanyRequest extends FormRequest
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
            'company_name'          => 'required|string|max:255',
            'company_email'         => 'required|email|max:255',
            'company_phone'         => 'required|string|max:50',
            'company_address'       => 'required|string',
            'timezone'              => 'required|string',
            'CURRENCY_SYMBOL'       => 'required|string|max:10',
            'invoice_number_prefix' => 'required|string|max:50',
            'expense_number_prefix' => 'required|string|max:50',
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
            'company_name.required'          => 'Company name is required.',
            'company_name.string'            => 'Company name must be a valid text.',
            'company_name.max'               => 'Company name cannot exceed 255 characters.',

            'company_email.required'         => 'Company email is required.',
            'company_email.email'            => 'Please enter a valid email address.',
            'company_email.max'              => 'Company email cannot exceed 255 characters.',

            'company_phone.required'         => 'Company phone number is required.',
            'company_phone.string'           => 'Company phone number must be a valid text.',
            'company_phone.max'              => 'Company phone number cannot exceed 50 characters.',

            'company_address.required'       => 'Company address is required.',
            'company_address.string'         => 'Company address must be a valid text.',

            'timezone.required'              => 'Timezone selection is required.',
            'timezone.string'                => 'Timezone must be a valid text.',

            'CURRENCY_SYMBOL.required'       => 'Currency symbol is required.',
            'CURRENCY_SYMBOL.string'         => 'Currency symbol must be a valid text.',
            'CURRENCY_SYMBOL.max'            => 'Currency symbol cannot exceed 10 characters.',

            'invoice_number_prefix.required' => 'Invoice number prefix is required.',
            'invoice_number_prefix.string'   => 'Invoice number prefix must be a valid text.',
            'invoice_number_prefix.max'      => 'Invoice number prefix cannot exceed 20 characters.',

            'expense_number_prefix.required' => 'Expense number prefix is required.',
            'expense_number_prefix.string'   => 'Expense number prefix must be a valid text.',
            'expense_number_prefix.max'      => 'Expense number prefix cannot exceed 20 characters.',
        ];
    }
}
