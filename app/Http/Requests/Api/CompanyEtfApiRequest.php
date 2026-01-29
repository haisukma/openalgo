<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class CompanyEtfApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Kalau tidak pakai auth, bisa true langsung
        return true;
    }

    public function rules(): array
    {
        return [
            // symbol optional, max 10 char, hanya huruf besar A-Z, titik, atau strip
            'symbol' => ['nullable', 'string', 'max:10', 'regex:/^[A-Z.\-]{1,10}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'symbol.regex' => 'The symbol format is invalid. Only A-Z, dot, and dash allowed (max 10 chars).',
        ];
    }
}
