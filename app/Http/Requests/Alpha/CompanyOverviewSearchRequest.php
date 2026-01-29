<?php

namespace App\Http\Requests\Alpha;

use Illuminate\Foundation\Http\FormRequest;

class CompanyOverviewSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ganti jika butuh policy/permission
    }

    // Trim & normalisasi sebelum divalidasi
    protected function prepareForValidation(): void
    {
        $this->merge([
            'q'     => trim((string) $this->input('q', '')),
            'limit' => (int) $this->input('limit', 10),
        ]);
    }

    public function rules(): array
    {
        return [
            'q'     => ['required', 'string', 'min:1', 'max:50'],
            // hindari karakter liar yang berat di query LIKE
            // (opsional) hanya izinkan huruf/angka/spasi/titik/dash/&/
            // 'q' => ['required','string','min:1','max:50','regex:/^[\pL\pN\.\-\&\s]+$/u'],

            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'q.required' => 'Kata kunci wajib diisi.',
            'q.min'      => 'Minimal 1 karakter.',
            'q.max'      => 'Maksimal 50 karakter.',
            'q.regex'    => 'Kata kunci mengandung karakter tidak didukung.',
            'limit.min'  => 'Limit minimal 1.',
            'limit.max'  => 'Limit maksimal 100.',
        ];
    }

    /** Helper untuk ambil data bersih */
    public function sanitized(): array
    {
        return [
            'q'     => $this->input('q'),
            'limit' => $this->input('limit', 10),
        ];
    }
}
