<?php

namespace App\Exports;

use App\Models\Siswa;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class SiswaExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithColumnFormatting
{
    public function __construct(private bool $includeData = true) {}

    public function collection(): Collection
    {
        return $this->includeData
            ? Siswa::orderBy('nis')->get()
            : collect();
    }

    public function headings(): array
    {
        return [
            'nis',
            'nama',
            'jenjang',
            'kelas',
            'jenis_kelamin',
            'alamat',
            'nama_wali',
            'nomor_telepon',
            'nominal_spp',
            'periode_mulai',
            'periode_selesai',
            'aktif',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT,
            'H' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function map($siswa): array
    {
        return [
            $siswa->nis,
            $siswa->nama,
            $siswa->jenjang,
            $siswa->kelas,
            $siswa->jenis_kelamin,
            $siswa->alamat,
            $siswa->nama_wali,
            $siswa->nomor_telepon,
            $siswa->nominal_spp,
            $siswa->periode_mulai?->toDateString(),
            $siswa->periode_selesai?->toDateString(),
            $siswa->aktif ? 1 : 0,
        ];
    }
}
