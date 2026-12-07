<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SimpanSumberDanaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'jenis' => ['required', 'in:Dana BOS,Donatur'],
            'nama' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'aktif' => ['sometimes', 'boolean'],
        ];

        if ($this->isMethod('post')) {
            $rules['metode_pembayaran'] = ['sometimes', 'required', 'in:Cash,Transfer'];
            $rules['bukti_transfer'] = ['required_if:metode_pembayaran,Transfer', 'prohibited_unless:metode_pembayaran,Transfer', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'];
        }

        return $rules;
    }
}
