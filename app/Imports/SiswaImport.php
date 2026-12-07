<?php

namespace App\Imports;

use App\Models\Siswa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SiswaImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows): void
    {
        $kelasByJenjang = [
            'SDLB' => ['1', '2', '3', '4', '5', '6'],
            'SMPLB' => ['1', '2', '3'],
            'SMALB' => ['1', '2', '3'],
        ];
        $dataSiswa = [];
        $errors = [];
        $nisDalamFile = [];

        foreach ($rows as $index => $row) {
            $data = $row->toArray();
            if (collect($data)->every(fn ($value) => $value === null || trim((string) $value) === '')) {
                continue;
            }

            if (isset($data['jenjang']) && is_string($data['jenjang'])) {
                $data['jenjang'] = strtoupper(trim($data['jenjang']));
            }
            if (isset($data['kelas']) && (is_string($data['kelas']) || is_numeric($data['kelas']))) {
                $data['kelas'] = trim((string) $data['kelas']);
            }
            if (isset($data['nis']) && (is_int($data['nis']) || is_float($data['nis']))) {
                $data['nis'] = (string) (int) $data['nis'];
            }
            if (isset($data['nomor_telepon']) && (is_int($data['nomor_telepon']) || is_float($data['nomor_telepon']))) {
                $errors[] = 'Baris ' . ($index + 2) . ': format kolom nomor_telepon sebagai teks agar angka 0 di depan tidak hilang.';
                continue;
            }

            if (isset($data['nis']) && in_array((string) $data['nis'], $nisDalamFile, true)) {
                $errors[] = 'Baris ' . ($index + 2) . ': NIS ' . $data['nis'] . ' muncul lebih dari sekali.';
                continue;
            }
            if (isset($data['nis'])) {
                $nisDalamFile[] = (string) $data['nis'];
            }

            $kelasDiJenjang = $kelasByJenjang[$data['jenjang'] ?? ''] ?? [];
            $validator = Validator::make($data, [
                'nis' => ['required', 'string', 'max:30', Rule::unique('siswa', 'nis')],
                'nama' => ['required', 'string', 'max:255'],
                'jenjang' => ['required', Rule::in(array_keys($kelasByJenjang))],
                'kelas' => ['required', Rule::in($kelasDiJenjang)],
                'jenis_kelamin' => ['nullable', 'string', 'max:20'],
                'alamat' => ['nullable', 'string', 'max:255'],
                'nama_wali' => ['nullable', 'string', 'max:255'],
                'nomor_telepon' => ['nullable', 'string', 'min:10', 'max:12', 'regex:/^[0-9]+$/'],
                'nominal_spp' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
                'periode_mulai' => ['required', 'date'],
                'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
                'aktif' => ['nullable', 'boolean'],
            ]);

            if ($validator->fails()) {
                $rowErrors = $validator->errors()->all();
                if ($validator->errors()->has('jenjang')) {
                    $rowErrors[] = 'Nilai jenjang terbaca "' . ($data['jenjang'] ?? '') . '". Gunakan SDLB, SMPLB, atau SMALB.';
                }
                if ($validator->errors()->has('kelas')) {
                    $rowErrors[] = 'Nilai kelas terbaca "' . ($data['kelas'] ?? '') . '". SDLB 1-6; SMPLB/SMALB 1-3.';
                }
                $errors[] = 'Baris ' . ($index + 2) . ': ' . implode(' ', $rowErrors);
                continue;
            }

            $validated = $validator->validated();
            $validated['aktif'] = array_key_exists('aktif', $validated) && $validated['aktif'] !== null
                ? filter_var($validated['aktif'], FILTER_VALIDATE_BOOLEAN)
                : true;
            $dataSiswa[] = $validated;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file_siswa' => $errors]);
        }

        if ($dataSiswa === []) {
            throw ValidationException::withMessages(['file_siswa' => 'File tidak berisi data siswa.']);
        }

        foreach ($dataSiswa as $data) {
            Siswa::create($data);
        }
    }
}
