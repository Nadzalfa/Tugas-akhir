<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BayarBiayaOperasionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'metode_pembayaran' => ['required', Rule::in(['Cash', 'Transfer'])],
            'bukti_pembayaran' => [
                Rule::requiredIf(fn () => $this->input('metode_pembayaran') === 'Transfer'),
                'prohibited_unless:metode_pembayaran,Transfer',
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ];
    }
}
