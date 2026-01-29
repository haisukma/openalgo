<?php

namespace App\Http\Requests\Admin\Account;

use Illuminate\Foundation\Http\FormRequest;

class UserPaymentRequest extends FormRequest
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
            'CURRENCY_SYMBOL'       => ['required', 'string', 'max:5'],
            'CURRENCY'              => ['required', 'string', 'size:3'],

            'stripe_payment'        => ['nullable', 'in:on'],
            'stripe_key'            => ['nullable', 'required_if:stripe_payment,on', 'string', 'max:255'],
            'stripe_secret'         => ['nullable', 'required_if:stripe_payment,on', 'string', 'max:255'],

            'paypal_payment'        => ['nullable', 'in:on'],
            'paypal_mode'           => ['nullable', 'required_if:paypal_payment,on', 'in:sandbox,live'],
            'paypal_client_id'      => ['nullable', 'required_if:paypal_payment,on', 'string', 'max:255'],
            'paypal_secret_key'     => ['nullable', 'required_if:paypal_payment,on', 'string', 'max:255'],

            'bank_transfer_payment' => ['nullable', 'in:on'],
            'bank_name'             => ['nullable', 'required_if:bank_transfer_payment,on', 'string', 'max:255'],
            'bank_holder_name'      => ['nullable', 'required_if:bank_transfer_payment,on', 'string', 'max:255'],
            'bank_account_number'   => ['nullable', 'required_if:bank_transfer_payment,on', 'string', 'max:50'],
            'bank_ifsc_code'        => ['nullable', 'string', 'max:50'],
            'bank_other_details'    => ['nullable', 'string', 'max:500'],

            'flutterwave_payment'   => ['nullable', 'in:on'],
            'flutterwave_public_key'=> ['nullable', 'required_if:flutterwave_payment,on', 'string', 'max:255'],
            'flutterwave_secret_key'=> ['nullable', 'required_if:flutterwave_payment,on', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'CURRENCY_SYMBOL.required'              => 'Currency icon is required.',
            'CURRENCY_SYMBOL.max'                   => 'Currency icon may not be longer than :max characters.',

            'CURRENCY.required'                     => 'Currency code is required.',
            'CURRENCY.size'                         => 'Currency code must be exactly :size letters (e.g. USD, IDR).',

            'stripe_key.required_if'                => 'Stripe key is required when Stripe payment is enabled.',
            'stripe_secret.required_if'             => 'Stripe secret is required when Stripe payment is enabled.',

            'paypal_mode.required_if'               => 'Paypal mode is required when Paypal payment is enabled.',
            'paypal_mode.in'                        => 'Paypal mode must be either sandbox or live.',
            'paypal_client_id.required_if'          => 'Paypal client ID is required when Paypal payment is enabled.',
            'paypal_secret_key.required_if'         => 'Paypal secret key is required when Paypal payment is enabled.',

            'bank_name.required_if'                 => 'Bank name is required when Bank Transfer is enabled.',
            'bank_holder_name.required_if'          => 'Bank holder name is required when Bank Transfer is enabled.',
            'bank_account_number.required_if'       => 'Bank account number is required when Bank Transfer is enabled.',

            'flutterwave_public_key.required_if'    => 'Flutterwave public key is required when Flutterwave payment is enabled.',
            'flutterwave_secret_key.required_if'    => 'Flutterwave secret key is required when Flutterwave payment is enabled.',
        ];
    }
}
