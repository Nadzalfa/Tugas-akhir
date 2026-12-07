<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $table = 'siswa';
    protected $fillable = ['nis', 'nama', 'jenjang', 'kelas', 'jenis_kelamin', 'alamat', 'nama_wali', 'nomor_telepon', 'nominal_spp', 'periode_mulai', 'periode_selesai', 'aktif'];
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'nominal_spp' => 'decimal:2',
            'periode_mulai' => 'date',
            'periode_selesai' => 'date',
        ];
    }

    public function dapatBayarSpp(): bool
    {
        $hariIni = now()->startOfDay();

        return $this->aktif
            && $this->nominal_spp !== null
            && (float) $this->nominal_spp > 0
            && $this->periode_mulai !== null
            && $this->periode_selesai !== null
            && $this->periode_mulai->lte($hariIni)
            && $this->periode_selesai->gte($hariIni);
    }

    public function masaAktifBerakhir(): bool
    {
        return $this->periode_selesai !== null && $this->periode_selesai->lt(now()->startOfDay());
    }

    public function statusMasaAktif(): string
    {
        if (!$this->aktif) {
            return 'Tidak Aktif';
        }
        if ($this->periode_mulai !== null && $this->periode_mulai->gt(now()->startOfDay())) {
            return 'Belum Aktif';
        }
        if ($this->masaAktifBerakhir()) {
            return 'Masa Aktif Berakhir';
        }
        if ($this->nominal_spp === null || (float) $this->nominal_spp <= 0 || !$this->periode_mulai || !$this->periode_selesai) {
            return 'SPP Belum Diatur';
        }

        return 'Aktif';
    }

    public function kasMasuk()
    {
        return $this->hasMany(KasMasuk::class, 'siswa_id');
    }
}
