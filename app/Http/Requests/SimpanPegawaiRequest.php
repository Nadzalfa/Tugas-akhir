<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanPegawaiRequest extends FormRequest
{
    public const BANK_OPTIONS = [
        'BCA',
        'BRI',
        'BNI',
        'Bank Mandiri',
        'BTN',
        'BSI',
        'CIMB Niaga',
        'Bank Danamon',
    ];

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
        $bankDiizinkan = self::BANK_OPTIONS;
        $pegawai = $this->route('pegawai');
        if ($pegawai?->nama_bank && ! in_array($pegawai->nama_bank, $bankDiizinkan, true)) {
            $bankDiizinkan[] = $pegawai->nama_bank;
        }

        return [
            'nama' => ['required', 'string', 'max:255'],
            'jabatan' => ['required', 'in:Guru,Staf,Kepala Sekolah'],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
            'nomor_telepon' => ['nullable', 'string', 'min:10', 'max:12', 'regex:/^[0-9]+$/'],
            'nomor_rekening' => ['nullable', 'string', 'max:50'],
            'nama_bank' => ['nullable', 'string', 'max:50', Rule::in($bankDiizinkan)],
            'aktif' => ['sometimes', 'boolean'],
        ];
    }
}
