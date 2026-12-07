<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SimpanKasMasukRequest extends FormRequest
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
        return [
            'jenis_sumber' => ['required', 'in:SPP,Dana BOS,Donatur'],
            'siswa_id' => ['required_if:jenis_sumber,SPP', 'nullable', 'exists:siswa,id'],
            'sumber_dana_id' => ['required_unless:jenis_sumber,SPP', 'nullable', 'exists:sumber_dana,id'],
            'periode_spp' => ['required_if:jenis_sumber,SPP', 'nullable', 'date_format:Y-m-d'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required_unless:jenis_sumber,SPP', 'nullable', 'numeric', 'gt:0'],
            'keterangan' => ['required_if:jenis_sumber,SPP', 'nullable', 'string', 'max:255'],
            'metode_pembayaran' => ['required', 'in:Cash,Transfer'],
            'bukti_transfer' => ['required_if:metode_pembayaran,Transfer', 'prohibited_unless:metode_pembayaran,Transfer', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}
