<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    protected $table = 'pegawai';
    protected $fillable = ['nip', 'nama', 'jabatan', 'periode_mulai', 'periode_selesai', 'nomor_telepon', 'nomor_rekening', 'nama_bank', 'aktif'];
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'periode_mulai' => 'date',
            'periode_selesai' => 'date',
        ];
    }

    public function statusMasaAktif(): string
    {
        if (! $this->aktif) {
            return 'Tidak Aktif';
        }
        if (! $this->periode_mulai || ! $this->periode_selesai) {
            return 'Periode Belum Diatur';
        }
        if ($this->periode_mulai->gt(now()->startOfDay())) {
            return 'Belum Aktif';
        }
        if ($this->periode_selesai->lt(now()->startOfDay())) {
            return 'Masa Aktif Berakhir';
        }

        return 'Aktif';
    }
    public function komponenGaji()
    {
        return $this->hasMany(KomponenGaji::class, 'pegawai_id');
    }
    public function detailPenggajian()
    {
        return $this->hasMany(DetailPenggajian::class, 'pegawai_id');
    }
}
