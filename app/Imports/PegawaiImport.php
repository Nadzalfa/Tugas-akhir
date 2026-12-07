<?php

namespace App\Imports;

use App\Http\Requests\SimpanPegawaiRequest;
use App\Models\Pegawai;
use App\Services\NipPegawaiService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class PegawaiImport implements ToCollection, WithHeadingRow
{
    public function __construct(private NipPegawaiService $nipService) {}

    public function collection(Collection $rows): void
    {
        $dataPegawai = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $data = $row->toArray();
            if (collect($data)->every(fn ($value) => $value === null || trim((string) $value) === '')) {
                continue;
            }

            foreach (['nomor_telepon', 'nomor_rekening'] as $kolomTeks) {
                if (isset($data[$kolomTeks]) && (is_int($data[$kolomTeks]) || is_float($data[$kolomTeks]))) {
                    $errors[] = 'Baris ' . ($index + 2) . ': format kolom ' . $kolomTeks . ' sebagai teks agar angka 0 di depan tidak hilang.';
                    continue 2;
                }
            }

            $validator = Validator::make($data, [
                'nama' => ['required', 'string', 'max:255'],
                'jabatan' => ['required', 'in:Guru,Staf,Kepala Sekolah'],
                'periode_mulai' => ['required', 'date'],
                'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
                'nomor_telepon' => ['nullable', 'string', 'min:10', 'max:12', 'regex:/^[0-9]+$/'],
                'nomor_rekening' => ['nullable', 'string', 'max:50'],
                'nama_bank' => ['nullable', 'string', 'max:50', Rule::in(SimpanPegawaiRequest::BANK_OPTIONS)],
                'aktif' => ['nullable', 'boolean'],
            ]);

            if ($validator->fails()) {
                $errors[] = 'Baris ' . ($index + 2) . ': ' . implode(' ', $validator->errors()->all());

                continue;
            }

            $validated = $validator->validated();
            $validated['aktif'] = array_key_exists('aktif', $validated) && $validated['aktif'] !== null
                ? filter_var($validated['aktif'], FILTER_VALIDATE_BOOLEAN)
                : true;
            $dataPegawai[] = $validated;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file_pegawai' => $errors]);
        }

        if ($dataPegawai === []) {
            throw ValidationException::withMessages(['file_pegawai' => 'File tidak berisi data pegawai.']);
        }

        foreach ($dataPegawai as $data) {
            Pegawai::create([
                ...$data,
                'nip' => $this->nipService->berikutnya($data['jabatan']),
            ]);
        }
    }
}
