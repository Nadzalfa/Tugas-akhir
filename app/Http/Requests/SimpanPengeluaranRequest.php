<?php

namespace App\Http\Requests;

use App\Models\KasKeluar;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanPengeluaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('jenis_pengeluaran') === 'Biaya Renovasi') {
            $tanggalRenovasi = $this->input('tanggal_renovasi', $this->input('tanggal'));
            if ($tanggalRenovasi !== null) {
                $this->merge([
                    'tanggal' => $tanggalRenovasi,
                    'tanggal_renovasi' => $tanggalRenovasi,
                ]);
            }
        }

        if ($this->input('jenis_pengeluaran') === 'Biaya Pemeliharaan' && $this->input('tanggal') !== null) {
            $this->merge(['tanggal_pemeliharaan' => $this->input('tanggal')]);
        }

        if ($this->input('jenis_pengeluaran') !== 'Pembelian Perlengkapan' || is_array($this->input('items'))) {
            return;
        }

        if ($this->hasAny(['nama_perlengkapan', 'jumlah', 'satuan', 'harga_satuan'])) {
            $this->merge([
                'items' => [[
                    'nama_perlengkapan' => $this->input('nama_perlengkapan'),
                    'jumlah' => $this->input('jumlah'),
                    'satuan' => $this->input('satuan'),
                    'harga_satuan' => $this->input('harga_satuan'),
                ]],
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'jenis_pengeluaran' => ['required', Rule::in(array_keys(KasKeluar::JENIS_PENGELUARAN))],
            'tanggal' => ['required', 'date'],
            'tanggal_renovasi' => ['required_if:jenis_pengeluaran,Biaya Renovasi', 'nullable', 'date'],
            'tanggal_pemeliharaan' => ['required_if:jenis_pengeluaran,Biaya Pemeliharaan', 'nullable', 'date'],
            'nomor_transaksi' => ['nullable', 'string', 'max:50', 'regex:/^KK-\d{6,}$/', 'unique:kas_keluar,nomor_transaksi'],
            'nominal' => ['required_unless:jenis_pengeluaran,Pembelian Perlengkapan', 'nullable', 'numeric', 'gt:0', 'decimal:0,2'],
            'keterangan' => ['required', 'string', 'max:255'],
            'nama_toko' => ['required_if:jenis_pengeluaran,Pembelian Perlengkapan', 'nullable', 'string', 'max:150'],
            'items' => ['required_if:jenis_pengeluaran,Pembelian Perlengkapan', 'array', 'min:1'],
            'items.*.nama_perlengkapan' => ['required_if:jenis_pengeluaran,Pembelian Perlengkapan', 'string', 'max:150'],
            'items.*.jumlah' => ['required_if:jenis_pengeluaran,Pembelian Perlengkapan', 'numeric', 'gt:0', 'decimal:0,3'],
            'items.*.satuan' => ['required_if:jenis_pengeluaran,Pembelian Perlengkapan', 'string', 'max:50'],
            'items.*.harga_satuan' => ['required_if:jenis_pengeluaran,Pembelian Perlengkapan', 'numeric', 'gt:0', 'decimal:0,2'],
            'metode_pembayaran' => ['required_if:jenis_pengeluaran,Pembelian Perlengkapan', 'nullable', Rule::in(['Cash', 'Transfer'])],
            'nama_penerima' => ['required_if:jenis_pengeluaran,Biaya Renovasi', 'nullable', 'string', 'max:150'],
            'jenis_renovasi' => ['required_if:jenis_pengeluaran,Biaya Renovasi', 'nullable', 'string', 'max:150'],
            'deskripsi_pekerjaan' => ['required_if:jenis_pengeluaran,Biaya Renovasi', 'nullable', 'string', 'max:2000'],
            'nama_aset' => ['required_if:jenis_pengeluaran,Biaya Pemeliharaan', 'nullable', 'string', 'max:150'],
            'jenis_pemeliharaan' => ['required_if:jenis_pengeluaran,Biaya Pemeliharaan', 'nullable', Rule::in(['Perawatan', 'Perbaikan'])],
            'deskripsi_pemeliharaan' => ['required_if:jenis_pengeluaran,Biaya Pemeliharaan', 'nullable', 'string', 'max:2000'],
            'bukti_transaksi' => [
                Rule::prohibitedIf(fn () => $this->input('jenis_pengeluaran') === 'Biaya Pemeliharaan'),
                Rule::requiredIf(fn () => $this->input('jenis_pengeluaran') === 'Pembelian Perlengkapan'
                    && $this->input('metode_pembayaran') === 'Transfer'
                    && ! $this->hasFile('bukti_transaksi')
                    && ! $this->hasExistingTransferProof()),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ];
    }

    private function hasExistingTransferProof(): bool
    {
        $pengeluaran = $this->route('kas_keluar');

        return $pengeluaran instanceof KasKeluar
            && $pengeluaran->metode_pembayaran === 'Transfer'
            && filled($pengeluaran->bukti_transaksi);
    }
}
