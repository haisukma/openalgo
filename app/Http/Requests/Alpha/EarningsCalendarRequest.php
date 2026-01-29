<?php
// app/Http/Requests/EarningsCalendarRequest.php
namespace App\Http\Requests\Alpha;

use Illuminate\Foundation\Http\FormRequest;

class EarningsCalendarRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'horizon' => 'nullable|in:3month,6month,12month',
            'days'    => 'nullable|integer|min:1|max:90',
            'date'    => 'nullable|date_format:Y-m-d',
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
