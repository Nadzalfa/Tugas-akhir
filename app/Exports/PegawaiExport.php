<?php

namespace App\Exports;

use App\Models\Pegawai;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class PegawaiExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithColumnFormatting
{
    public function __construct(private bool $includeData = true) {}

    public function collection(): Collection
    {
        return $this->includeData
            ? Pegawai::orderBy('nip')->get()
            : collect();
    }

    public function headings(): array
    {
        return [
            'nip',
            'nama',
            'jabatan',
            'periode_mulai',
            'periode_selesai',
            'nomor_telepon',
            'nama_bank',
            'nomor_rekening',
            'aktif',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT,
            'F' => NumberFormat::FORMAT_TEXT,
            'H' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function map($pegawai): array
    {
        return [
            $pegawai->nip,
            $pegawai->nama,
            $pegawai->jabatan,
            $pegawai->periode_mulai?->toDateString(),
            $pegawai->periode_selesai?->toDateString(),
            $pegawai->nomor_telepon,
            $pegawai->nama_bank,
            $pegawai->nomor_rekening,
            $pegawai->aktif ? 1 : 0,
        ];
    }
}
