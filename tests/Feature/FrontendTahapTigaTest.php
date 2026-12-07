<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Akun;
use App\Models\Pegawai;
use App\Models\Siswa;
use App\Models\SumberDana;
use App\Services\PencatatanJurnalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendTahapTigaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_halaman_login_tampil(): void
    {
        $this->get('/login')->assertOk()->assertSee('SIDABAKTI');
    }

    public function test_akun_seeded_menggunakan_hash_password_bcrypt(): void
    {
        foreach (User::query()->get() as $user) {
            $this->assertSame('bcrypt', password_get_info($user->getAuthPassword())['algoName']);
        }
    }

    public function test_logout_mengarahkan_kembali_ke_login_dan_mengakhiri_sesi(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_tombol_keluar_mengirim_form_post(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('<form action="' . route('logout') . '" method="POST">', false)
            ->assertSee('<button type="submit" class="btn btn-secondary">Keluar</button>', false);
    }

    public function test_dashboard_memisahkan_master_data_dan_transaksi(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('<body class="compact-font" x-data="{ sidebar: false }">', false)
            ->assertSee('Master Data')
            ->assertSee('Transaksi')
            ->assertSee('Siswa Aktif')
            ->assertSee('Kas Masuk');
    }

    public function test_kepala_sekolah_juga_menggunakan_font_ringkas(): void
    {
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($pimpinan)
            ->get('/')
            ->assertOk()
            ->assertSee('<body class="compact-font" x-data="{ sidebar: false }">', false);
    }

    public function test_sidebar_memisahkan_master_data_penerimaan_pengeluaran_dan_laporan(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $response = $this->actingAs($admin)->get('/');
        $response->assertOk()
            ->assertSee('Master Data')
            ->assertSee('Penerimaan')
            ->assertSee('Pengeluaran')
            ->assertSee('Laporan')
            ->assertSee('Pembelian Perlengkapan')
            ->assertSee('Biaya Operasional')
            ->assertSee('Biaya Penggajian')
            ->assertSee('Biaya Renovasi')
            ->assertSee('Biaya Pemeliharaan')
            ->assertSee('Data Guru dan Pegawai')
            ->assertDontSee('Data Guru/Pegawai')
            ->assertSee('Daftar Akun (COA)')
            ->assertSee('Laporan Penerimaan Kas')
            ->assertSee('Laporan Pengeluaran Kas')
            ->assertSee('Biaya Penggajian')
            ->assertSee('Jurnal Umum')
            ->assertDontSee('Log Aktivitas');

        $isi = $response->getContent();
        $posisiMaster = strpos($isi, 'nav-heading">Master Data');
        $posisiCoa = strpos($isi, 'Daftar Akun (COA)');
        $posisiPenerimaan = strpos($isi, 'nav-heading">Penerimaan');
        $posisiPengeluaran = strpos($isi, 'nav-heading">Pengeluaran');
        $posisiLaporan = strpos($isi, 'nav-heading">Laporan');
        $posisiKasMasuk = strpos($isi, 'Laporan Penerimaan Kas');
        $posisiKasKeluar = strpos($isi, 'Laporan Pengeluaran Kas');

        $this->assertNotFalse($posisiMaster);
        $this->assertNotFalse($posisiCoa);
        $this->assertNotFalse($posisiPenerimaan);
        $this->assertNotFalse($posisiPengeluaran);
        $this->assertNotFalse($posisiLaporan);
        $this->assertNotFalse($posisiKasMasuk);
        $this->assertNotFalse($posisiKasKeluar);
        $this->assertLessThan($posisiPenerimaan, $posisiCoa);
        $this->assertLessThan($posisiKasMasuk, $posisiLaporan);
        $this->assertLessThan($posisiKasKeluar, $posisiLaporan);
    }

    public function test_halaman_akun_hanya_menyediakan_tambah_tanpa_status_atau_edit(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $akun = Akun::firstOrFail();

        $this->actingAs($admin)
            ->get(route('akun.index'))
            ->assertOk()
            ->assertSee('Tambah Akun')
            ->assertDontSee('<th>Status</th>', false)
            ->assertDontSee('<th>Aksi</th>', false)
            ->assertDontSee('Edit')
            ->assertDontSee('Tidak Aktif');

        $this->assertNull(\Illuminate\Support\Facades\Route::getRoutes()->getByName('akun.edit'));
        $this->assertNull(\Illuminate\Support\Facades\Route::getRoutes()->getByName('akun.update'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('akun.destroy'));
    }

    public function test_data_siswa_dan_pegawai_dapat_difilter_berdasarkan_status_aktif(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $siswaAktif = Siswa::where('aktif', true)->firstOrFail();
        $siswaTidakAktif = Siswa::where('aktif', true)
            ->where('id', '!=', $siswaAktif->id)
            ->firstOrFail();
        $pegawaiAktif = Pegawai::where('aktif', true)->firstOrFail();
        $pegawaiTidakAktif = Pegawai::where('aktif', true)
            ->where('id', '!=', $pegawaiAktif->id)
            ->firstOrFail();
        $pegawaiMasaBerakhir = Pegawai::create([
            'nip' => 'FILTER-EXP-001',
            'nama' => 'Pegawai Periode Berakhir',
            'jabatan' => 'Guru',
            'periode_mulai' => now()->subYear()->toDateString(),
            'periode_selesai' => now()->subDay()->toDateString(),
            'aktif' => true,
        ]);
        $pegawaiBelumAktif = Pegawai::create([
            'nip' => 'FILTER-FUT-001',
            'nama' => 'Pegawai Belum Aktif',
            'jabatan' => 'Guru',
            'periode_mulai' => now()->addDay()->toDateString(),
            'periode_selesai' => now()->addYear()->toDateString(),
            'aktif' => true,
        ]);
        $siswaTidakAktif->update(['aktif' => false]);
        $pegawaiTidakAktif->update(['aktif' => false]);

        $this->actingAs($admin)
            ->get(route('siswa.index', ['status' => 'aktif']))
            ->assertOk()
            ->assertSee($siswaAktif->nama)
            ->assertDontSee($siswaTidakAktif->nama);
        $this->get(route('siswa.index', ['status' => 'tidak_aktif']))
            ->assertOk()
            ->assertSee($siswaTidakAktif->nama)
            ->assertDontSee($siswaAktif->nama);

        $this->get(route('pegawai.index', ['status' => 'aktif']))
            ->assertOk()
            ->assertSee($pegawaiAktif->nama)
            ->assertDontSee($pegawaiTidakAktif->nama)
            ->assertDontSee($pegawaiMasaBerakhir->nama)
            ->assertDontSee($pegawaiBelumAktif->nama);
        $this->get(route('pegawai.index', ['status' => 'tidak_aktif']))
            ->assertOk()
            ->assertSee($pegawaiTidakAktif->nama)
            ->assertSee($pegawaiMasaBerakhir->nama)
            ->assertSee($pegawaiBelumAktif->nama)
            ->assertDontSee($pegawaiAktif->nama);
    }

    public function test_nip_dibuat_otomatis_berdasarkan_jabatan(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)->get('/pegawai/create')
            ->assertOk()
            ->assertSee('name="periode_mulai"', false)
            ->assertSee('name="periode_selesai"', false)
            ->assertSee('GR-001')
            ->assertSee('STF-001')
            ->assertSee('KPL-001')
            ->assertSee('x-model="jabatan"', false);

        $this->post('/pegawai', [
            'nip' => 'GR-999',
            'nama' => 'Guru Pertama',
            'jabatan' => 'Guru',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
        ])->assertRedirect('/pegawai');

        $guruPertama = Pegawai::where('nama', 'Guru Pertama')->firstOrFail();
        $this->assertSame('GR-001', $guruPertama->nip);

        $this->post('/pegawai', [
            'nama' => 'Guru Kedua',
            'jabatan' => 'Guru',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', ['nama' => 'Guru Kedua', 'nip' => 'GR-002']);

        $this->post('/pegawai', [
            'nama' => 'Staf Baru',
            'jabatan' => 'Staf',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', ['nama' => 'Staf Baru', 'nip' => 'STF-001']);

        $this->post('/pegawai', [
            'nama' => 'Kepala Baru',
            'jabatan' => 'Kepala Sekolah',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', ['nama' => 'Kepala Baru', 'nip' => 'KPL-001']);

        $this->put('/pegawai/' . $guruPertama->id, [
            'nip' => 'GR-777',
            'nama' => 'Guru Pertama Diperbarui',
            'jabatan' => 'Guru',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', [
            'id' => $guruPertama->id,
            'nip' => 'GR-001',
            'nama' => 'Guru Pertama Diperbarui',
        ]);

        $this->put('/pegawai/' . $guruPertama->id, [
            'nip' => 'GR-777',
            'nama' => 'Guru Pertama Diperbarui',
            'jabatan' => 'Staf',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', [
            'id' => $guruPertama->id,
            'nip' => 'STF-002',
            'jabatan' => 'Staf',
        ]);
    }

    public function test_nomor_telepon_siswa_dibatasi_maksimal_12_angka(): void
    {
        $payload = [
            'nis' => 'TEST-001',
            'nama' => 'Siswa Uji',
            'jenjang' => 'SMALB',
            'kelas' => '3',
            'nominal_spp' => 625000,
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
        ];

        $request12Digit = new \App\Http\Requests\SimpanSiswaRequest();
        $request12Digit->merge($payload + ['nomor_telepon' => str_repeat('1', 12)]);
        $validator12Digit = \Illuminate\Support\Facades\Validator::make(
            $request12Digit->all(),
            $request12Digit->rules()
        );
        $this->assertTrue($validator12Digit->passes());

        $request10Digit = new \App\Http\Requests\SimpanSiswaRequest();
        $request10Digit->merge($payload + ['nomor_telepon' => str_repeat('1', 10)]);
        $validator10Digit = \Illuminate\Support\Facades\Validator::make(
            $request10Digit->all(),
            $request10Digit->rules()
        );
        $this->assertTrue($validator10Digit->passes());

        $request9Digit = new \App\Http\Requests\SimpanSiswaRequest();
        $request9Digit->merge($payload + ['nomor_telepon' => str_repeat('1', 9)]);
        $validator9Digit = \Illuminate\Support\Facades\Validator::make(
            $request9Digit->all(),
            $request9Digit->rules()
        );
        $this->assertFalse($validator9Digit->passes());
        $this->assertArrayHasKey('nomor_telepon', $validator9Digit->errors()->toArray());

        $request13Digit = new \App\Http\Requests\SimpanSiswaRequest();
        $request13Digit->merge($payload + ['nomor_telepon' => str_repeat('1', 13)]);
        $validator13Digit = \Illuminate\Support\Facades\Validator::make(
            $request13Digit->all(),
            $request13Digit->rules()
        );
        $this->assertFalse($validator13Digit->passes());
        $this->assertArrayHasKey('nomor_telepon', $validator13Digit->errors()->toArray());

        $requestWithLetters = new \App\Http\Requests\SimpanSiswaRequest();
        $requestWithLetters->merge($payload + ['nomor_telepon' => '0812ABC345']);
        $validatorWithLetters = \Illuminate\Support\Facades\Validator::make(
            $requestWithLetters->all(),
            $requestWithLetters->rules()
        );
        $this->assertFalse($validatorWithLetters->passes());
        $this->assertArrayHasKey('nomor_telepon', $validatorWithLetters->errors()->toArray());

        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin)->get('/siswa/create')
            ->assertOk()
            ->assertSee('type="tel" name="nomor_telepon" minlength="10" maxlength="12" pattern="[0-9]*" inputmode="numeric"', false)
            ->assertSee('oninput="this.value = this.value.replace(/[^0-9]/g, \'\').slice(0, 12)"', false);
    }

    public function test_nomor_telepon_pegawai_dapat_disimpan_dan_dibatasi_10_sampai_12_digit(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin)->get('/pegawai/create')
            ->assertOk()
            ->assertSee('type="tel" name="nomor_telepon" minlength="10" maxlength="12"', false);

        $this->from('/pegawai/create')->post('/pegawai', [
            'nama' => 'Guru dengan Nomor Telepon',
            'jabatan' => 'Guru',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
            'nomor_telepon' => '081234567890',
        ])->assertRedirect('/pegawai');
        $pegawai = Pegawai::where('nama', 'Guru dengan Nomor Telepon')->firstOrFail();
        $this->assertSame('081234567890', $pegawai->nomor_telepon);

        $this->get(route('pegawai.show', $pegawai))
            ->assertOk()
            ->assertSee('081234567890');
        $this->get(route('pegawai.edit', $pegawai))
            ->assertOk()
            ->assertSee('name="periode_mulai"', false)
            ->assertSee('value="081234567890"', false);

        $this->put(route('pegawai.update', $pegawai), [
            'nama' => $pegawai->nama,
            'jabatan' => $pegawai->jabatan,
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
            'nomor_telepon' => '0812345678',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', [
            'id' => $pegawai->id,
            'nomor_telepon' => '0812345678',
        ]);

        $this->from('/pegawai/create')->post('/pegawai', [
            'nama' => 'Guru dengan Nomor Pendek',
            'jabatan' => 'Guru',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
            'nomor_telepon' => '123456789',
        ])->assertRedirect('/pegawai/create')->assertSessionHasErrors('nomor_telepon');
        $this->from('/pegawai/create')->post('/pegawai', [
            'nama' => 'Guru dengan Nomor Panjang',
            'jabatan' => 'Guru',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
            'nomor_telepon' => '1234567890123',
        ])->assertRedirect('/pegawai/create')->assertSessionHasErrors('nomor_telepon');
    }

    public function test_periode_pegawai_dan_status_masa_aktif_dapat_dilihat(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin);

        $this->from('/pegawai/create')->post('/pegawai', [
            'nama' => 'Guru dengan Periode',
            'jabatan' => 'Guru',
            'periode_mulai' => '2025-01-01',
            'periode_selesai' => '2025-12-31',
        ])->assertRedirect('/pegawai');

        $pegawai = Pegawai::where('nama', 'Guru dengan Periode')->firstOrFail();
        $this->assertSame('Masa Aktif Berakhir', $pegawai->statusMasaAktif());

        $this->get('/pegawai')
            ->assertOk()
            ->assertSee('Periode Aktif')
            ->assertSee('Masa Aktif Berakhir')
            ->assertSee('01/01/2025 - 31/12/2025');
        $this->get(route('pegawai.show', $pegawai))
            ->assertOk()
            ->assertSee('Status Masa Aktif')
            ->assertSee('Masa Aktif Berakhir');

        $this->from('/pegawai/create')->post('/pegawai', [
            'nama' => 'Guru dengan Periode Terbalik',
            'jabatan' => 'Guru',
            'periode_mulai' => '2027-01-01',
            'periode_selesai' => '2026-12-31',
        ])->assertRedirect('/pegawai/create')->assertSessionHasErrors('periode_selesai');
    }

    public function test_jenjang_siswa_mengatur_pilihan_kelas_dan_mencegah_kombinasi_tidak_valid(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin)->get('/siswa/create')
            ->assertOk()
            ->assertSee('name="jenjang"', false)
            ->assertDontSee('value="TK">TK', false)
            ->assertDontSee('value="SD">SD', false)
            ->assertDontSee('value="SMP">SMP', false)
            ->assertDontSee('value="SMA">SMA', false)
            ->assertSee('value="SDLB">SDLB', false)
            ->assertSee('value="SMPLB">SMPLB', false)
            ->assertSee('value="SMALB">SMALB', false)
            ->assertDontSee("'TK':", false)
            ->assertSee("'SDLB': 100000, 'SMPLB': 200000, 'SMALB': 300000", false)
            ->assertSee('nominalSpp = sppByJenjang[jenjang]', false)
            ->assertSee("'SDLB': ['1', '2', '3', '4', '5', '6']", false)
            ->assertSee("'SMPLB': ['1', '2', '3']", false)
            ->assertSee("'SMALB': ['1', '2', '3']", false);

        $this->from('/siswa/create')->post('/siswa', [
            'nis' => '2026998',
            'nama' => 'Siswa Jenjang Reguler',
            'jenjang' => 'SMA',
            'kelas' => '1',
            'nominal_spp' => 625000,
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
        ])->assertRedirect('/siswa/create')->assertSessionHasErrors('jenjang');
        $this->assertDatabaseMissing('siswa', ['nis' => '2026998']);

        $this->post('/siswa', [
            'nis' => '2026999',
            'nama' => 'Siswa SMPLB',
            'jenjang' => 'SMPLB',
            'kelas' => '3',
            'nominal_spp' => 200000,
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
        ])->assertRedirect('/siswa')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('siswa', ['nis' => '2026999', 'jenjang' => 'SMPLB', 'kelas' => '3']);
    }

    public function test_data_siswa_dapat_diimpor_dan_diekspor_dengan_excel(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin)->get('/siswa/create')
            ->assertOk()
            ->assertSee('name="nominal_spp"', false)
            ->assertSee('name="periode_mulai"', false)
            ->assertSee('name="periode_selesai"', false);

        $csv = implode("\n", [
            'nis,nama,jenjang,kelas,jenis_kelamin,alamat,nama_wali,nomor_telepon,nominal_spp,periode_mulai,periode_selesai,aktif',
            '2099001,Siswa Excel,SMALB,1,Perempuan,Alamat,Nama Wali,,650000,2026-01-01,2027-12-31,1',
            '2099005,Siswa SMPLB,SMPLB,3,Perempuan,Alamat,Nama Wali,,200000,2026-01-01,2027-12-31,1',
            '2099004,Siswa SMALB,SMALB,3,Perempuan,Alamat,Nama Wali,,300000,2026-01-01,2027-12-31,1',
        ]);
        $this->from('/siswa')->post(route('siswa.import'), [
            'file_siswa' => \Illuminate\Http\UploadedFile::fake()->createWithContent('data-siswa.csv', $csv),
        ])->assertRedirect('/siswa');

        $this->assertDatabaseHas('siswa', [
            'nis' => '2099001',
            'nama' => 'Siswa Excel',
            'nominal_spp' => 650000,
        ]);
        $this->assertDatabaseHas('siswa', [
            'nis' => '2099005',
            'jenjang' => 'SMPLB',
            'kelas' => '3',
            'nominal_spp' => 200000,
        ]);
        $this->assertDatabaseHas('siswa', [
            'nis' => '2099004',
            'jenjang' => 'SMALB',
            'kelas' => '3',
            'nominal_spp' => 300000,
        ]);
        $siswaExcel = Siswa::where('nis', '2099001')->firstOrFail();
        $this->assertSame('2026-01-01', $siswaExcel->periode_mulai->toDateString());
        $this->assertSame('2027-12-31', $siswaExcel->periode_selesai->toDateString());
        $this->get(route('siswa.template'))->assertOk();
        $this->get(route('siswa.export'))->assertOk();

        $csvJenjangReguler = implode("\n", [
            'nis,nama,jenjang,kelas,jenis_kelamin,alamat,nama_wali,nomor_telepon,nominal_spp,periode_mulai,periode_selesai,aktif',
            '2099002,Siswa Reguler,SMA,1,Perempuan,Alamat,Nama Wali,,650000,2026-01-01,2027-12-31,1',
        ]);
        $response = $this->post(route('siswa.import'), [
            'file_siswa' => \Illuminate\Http\UploadedFile::fake()->createWithContent('data-siswa-reguler.csv', $csvJenjangReguler),
        ])->assertRedirect('/siswa')->assertSessionHasErrors('file_siswa');
        $this->assertStringContainsString(
            'Nilai jenjang terbaca "SMA"',
            implode(' ', $response->getSession()->get('errors')->get('file_siswa'))
        );
        $this->assertDatabaseMissing('siswa', ['nis' => '2099002']);
    }

    public function test_impor_siswa_menormalkan_spasi_dan_huruf_jenjang_dan_kelas(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $csv = implode("\n", [
            'nis,nama,jenjang,kelas,jenis_kelamin,alamat,nama_wali,nomor_telepon,nominal_spp,periode_mulai,periode_selesai,aktif',
            '2099003,Siswa Normalisasi, sdlb , 2 ,Perempuan,Alamat,Nama Wali,,100000,2026-01-01,2027-12-31,1',
        ]);

        $this->actingAs($admin)->post(route('siswa.import'), [
            'file_siswa' => \Illuminate\Http\UploadedFile::fake()->createWithContent('data-siswa-normalisasi.csv', $csv),
        ])->assertRedirect('/siswa')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('siswa', [
            'nis' => '2099003',
            'jenjang' => 'SDLB',
            'kelas' => '2',
        ]);
    }

    public function test_nama_bank_harus_dipilih_dari_daftar_dan_bank_lama_tetap_dapat_diedit(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)->get('/pegawai/create')
            ->assertOk()
            ->assertSee('<select name="nama_bank">', false)
            ->assertSee('value="BCA"', false)
            ->assertSee('value="BRI"', false)
            ->assertSee('value="Bank Mandiri"', false);

        $this->post('/pegawai', [
            'nama' => 'Guru dengan BCA',
            'jabatan' => 'Guru',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
            'nama_bank' => 'BCA',
        ])->assertRedirect('/pegawai');
        $this->assertDatabaseHas('pegawai', ['nama' => 'Guru dengan BCA', 'nama_bank' => 'BCA']);

        $this->from('/pegawai/create')->post('/pegawai', [
            'nama' => 'Guru dengan Bank Bebas',
            'jabatan' => 'Guru',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
            'nama_bank' => 'Bank Bebas',
        ])->assertRedirect('/pegawai/create')->assertSessionHasErrors('nama_bank');
        $this->assertDatabaseMissing('pegawai', ['nama' => 'Guru dengan Bank Bebas']);
        $this->get('/pegawai/create')->assertOk();

        $pegawaiLama = Pegawai::create([
            'nip' => 'LEGACY-001',
            'nama' => 'Pegawai dengan Bank Lama',
            'jabatan' => 'Guru',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
            'nama_bank' => 'Bank Lama',
            'aktif' => true,
        ]);
        $this->get('/pegawai/' . $pegawaiLama->id . '/edit')
            ->assertOk()
            ->assertSee('<option value="Bank Lama" selected>Bank Lama</option>', false);

        $this->put('/pegawai/' . $pegawaiLama->id, [
            'nama' => 'Pegawai dengan Bank Lama',
            'jabatan' => 'Guru',
            'periode_mulai' => '2026-01-01',
            'periode_selesai' => '2027-12-31',
            'nama_bank' => 'Bank Lama',
        ])->assertRedirect('/pegawai');
    }

    public function test_data_pegawai_dapat_diimpor_dan_diekspor_dengan_excel(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $this->actingAs($admin)->get(route('pegawai.index'))
            ->assertOk()
            ->assertSee(route('pegawai.template'), false)
            ->assertSee(route('pegawai.export'), false)
            ->assertSee('name="file_pegawai"', false)
            ->assertSee('NIP dibuat otomatis');

        $csv = implode("\n", [
            'nip,nama,jabatan,periode_mulai,periode_selesai,nomor_telepon,nama_bank,nomor_rekening,aktif',
            ',Guru Excel,Guru,2027-01-01,2027-12-31,081234567890,BCA,00112233,1',
            ',Staf Excel,Staf,2027-01-01,2027-12-31,,,,',
        ]);
        $this->from('/pegawai')->post(route('pegawai.import'), [
            'file_pegawai' => \Illuminate\Http\UploadedFile::fake()->createWithContent('data-pegawai.csv', $csv),
        ])->assertRedirect('/pegawai')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pegawai', [
            'nip' => 'GR-001',
            'nama' => 'Guru Excel',
            'nomor_telepon' => '081234567890',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '00112233',
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('pegawai', [
            'nip' => 'STF-001',
            'nama' => 'Staf Excel',
            'aktif' => true,
        ]);
        $this->get(route('pegawai.template'))->assertDownload('template-data-pegawai.xlsx');
        $this->get(route('pegawai.export'))->assertDownload('data-pegawai.xlsx');
    }

    public function test_admin_dapat_membuka_halaman_modul_utama(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        foreach ([
            '/',
            '/siswa',
            '/pegawai',
            '/komponen-gaji',
            '/sumber-dana',
            '/data-spp',
            '/kas-masuk',
            '/penggajian',
            '/pembayaran-penggajian',
            '/kas-keluar',
            '/akun',
            '/jurnal',
            '/buku-besar',
            '/laporan-keuangan',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($admin)->get('/data-spp')
            ->assertDontSee('Tambah Pembayaran');

        $this->actingAs($admin)->get('/kas-masuk')
            ->assertOk()
            ->assertSee('Dana BOS')
            ->assertSee('Donatur')
            ->assertDontSee('Tambah Transaksi');
        $this->actingAs($admin)->get('/kas-keluar')
            ->assertOk()
            ->assertSee('Biaya Penggajian')
            ->assertSee('Pembelian Perlengkapan')
            ->assertDontSee('Tambah Pengeluaran');

        $this->actingAs($admin)->get('/jurnal/buat/manual')
            ->assertOk()
            ->assertSee('<optgroup label="Pendapatan">', false)
            ->assertSee('Beban Penggajian');

        $this->actingAs($admin)->get('/log-aktivitas')->assertNotFound();
    }

    public function test_jurnal_umum_menampilkan_baris_debit_kredit_dan_total(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();
        $akunKas = Akun::where('kode', '1001')->firstOrFail();
        $akunEkuitas = Akun::where('kode', '3001')->firstOrFail();

        $jurnal = app(PencatatanJurnalService::class)->buat(
            now()->toDateString(),
            'Pencatatan kas awal',
            'Manual',
            987654,
            [
                ['akun_id' => $akunKas->id, 'debit' => 125000, 'kredit' => 0],
                ['akun_id' => $akunEkuitas->id, 'debit' => 0, 'kredit' => 125000],
            ],
            $admin->id
        );

        $this->actingAs($admin)->get('/jurnal')
            ->assertOk()
            ->assertDontSee('Tambah Jurnal Manual')
            ->assertSee('SLB MINI BAKTI')
            ->assertSee('Periode Semua Tanggal')
            ->assertSee($jurnal->tanggal->format('d/m/Y'))
            ->assertSee('<th class="journal-date">Tgl</th><th>Perkiraan</th><th class="journal-ref">Ref.</th><th class="journal-amount">Debet</th><th class="journal-amount">Kredit</th>', false)
            ->assertSee('Kredit')
            ->assertSee('Kas')
            ->assertSee('Ekuitas Awal')
            ->assertSee('1001')
            ->assertSee('3001')
            ->assertSee('Jumlah')
            ->assertSee('Rp 125.000', false);

        $this->get('/jurnal/' . $jurnal->id)
            ->assertOk()
            ->assertSee('<th>Tanggal</th><th>Keterangan</th><th>Ref</th><th>Debet</th><th>Kredit</th>', false)
            ->assertSee('1001')
            ->assertSee('3001');
    }

    public function test_pimpinan_dapat_membuka_persetujuan_dan_dilarang_modul_admin(): void
    {
        $pimpinan = User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail();

        $dashboard = $this->actingAs($pimpinan)->get('/');
        $dashboard->assertOk()
            ->assertSee('<h1>Dana Sekolah</h1>', false)
            ->assertSee('Ringkasan Keuangan')
            ->assertSee('Master Data')
            ->assertSee('Transaksi')
            ->assertSee('Penerimaan')
            ->assertSee('Pengeluaran')
            ->assertDontSee('Persetujuan Pembelian Perlengkapan')
            ->assertSee('Persetujuan Biaya Renovasi')
            ->assertSee('Persetujuan Biaya Pemeliharaan')
            ->assertSee('Laporan')
            ->assertSee('Pembelian Perlengkapan')
            ->assertSee('Biaya Operasional')
            ->assertSee('Biaya Penggajian')
            ->assertSee('Biaya Renovasi')
            ->assertSee('Biaya Pemeliharaan')
            ->assertSee('Siswa Aktif')
            ->assertSee('Data Siswa')
            ->assertSee('Pembayaran SPP')
            ->assertDontSee('Riwayat Pembayaran SPP')
            ->assertDontSee('Data SPP')
            ->assertSee('Data Guru dan Pegawai')
            ->assertSee('Sumber Dana')
            ->assertSee('Kas Masuk')
            ->assertSee('Kas Keluar')
            ->assertSee('Arus Kas')
            ->assertSee('Dana Sekolah Terbaru')
            ->assertDontSee('Penggajian Terbaru')
            ->assertSee('Guru dan Pegawai Aktif')
            ->assertDontSee('Komponen Gaji Aktif')
            ->assertDontSee('Sumber Dana Aktif')
            ->assertDontSee('Kelola Data Siswa')
            ->assertDontSee('Kelola Data Pegawai');

        $this->get('/persetujuan-penggajian')->assertOk();
        $this->get(route('persetujuan-pengeluaran.index', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']))
            ->assertNotFound();
        $this->get(route('persetujuan-pengeluaran.index', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->assertOk()
            ->assertSee('<h1>Persetujuan Biaya Renovasi</h1>', false);
        $this->get(route('persetujuan-pengeluaran.index', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']))
            ->assertOk()
            ->assertSee('<h1>Persetujuan Biaya Pemeliharaan</h1>', false);
        $this->get('/data-spp')->assertOk()
            ->assertSee('Pembayaran SPP')
            ->assertDontSee('Tambah Pembayaran');
        $this->get('/kas-masuk')->assertOk()->assertDontSee('Tambah Transaksi');
        $this->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']))
            ->assertOk()
            ->assertSee('<h1>Pembelian Perlengkapan</h1>', false)
            ->assertDontSee('<select name="jenis_pengeluaran"', false)
            ->assertSee('name="jenis_pengeluaran" value="Pembelian Perlengkapan"', false)
            ->assertDontSee('Tambah Pembelian');
        $this->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Penggajian']))
            ->assertOk()
            ->assertSee('<h1>Biaya Penggajian</h1>', false)
            ->assertDontSee('<select name="jenis_pengeluaran"', false);
        $this->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Renovasi']))
            ->assertOk()
            ->assertSee('<h1>Biaya Renovasi</h1>', false)
            ->assertDontSee('Tambah Biaya Renovasi');
        $this->get(route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']))
            ->assertOk()
            ->assertSee('<h1>Biaya Pemeliharaan</h1>', false)
            ->assertDontSee('Tambah Biaya Pemeliharaan');
        $this->get('/kas-masuk/create')->assertForbidden();
        $this->post('/kas-masuk')->assertForbidden();
        $this->get('/kas-keluar/create')->assertForbidden();
        $this->post('/kas-keluar')->assertForbidden();
        $this->get('/laporan-keuangan?tahun=2025')
            ->assertOk()
            ->assertSee('<h1>Laporan Arus Kas</h1>', false)
            ->assertSee('<h2>LAPORAN ARUS KAS</h2>', false)
            ->assertSee('Periode Tahun 2025')
            ->assertSee('Arus Kas dari Aktivitas Operasi')
            ->assertSee('Arus Kas Masuk')
            ->assertSee('Penerimaan Dana BOS')
            ->assertSee('Download PDF')
            ->assertSee('formaction="' . route('laporan-keuangan.pdf') . '"', false)
            ->assertViewHas('dari', '2025-01-01')
            ->assertViewHas('sampai', '2025-12-31');
        $this->get('/laporan-keuangan/pdf?tahun=2025')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('laporan-arus-kas-2025-01-01-2025-12-31.pdf');
        $this->get('/laporan-keuangan/excel')->assertOk();
        $this->get('/siswa')
            ->assertOk()
            ->assertSee('Data Siswa')
            ->assertDontSee('Tambah Siswa')
            ->assertDontSee('Edit');
        $this->get('/pegawai')
            ->assertOk()
            ->assertSee('Data Pegawai')
            ->assertDontSee('Tambah Pegawai')
            ->assertDontSee('Edit');
        $siswa = Siswa::firstOrFail();
        $pegawai = Pegawai::firstOrFail();
        $this->get('/siswa/' . $siswa->id)->assertOk();
        $this->get('/pegawai/' . $pegawai->id)->assertOk();
        $sumberDana = SumberDana::firstOrFail();
        $this->get('/sumber-dana')
            ->assertOk()
            ->assertSee('Sumber Dana')
            ->assertDontSee('Tambah Sumber Dana')
            ->assertDontSee('Edit')
            ->assertDontSee('Nonaktifkan');
        $this->get('/sumber-dana/' . $sumberDana->id)->assertOk();
        $this->get('/sumber-dana/create')->assertForbidden();
        $this->get('/sumber-dana/' . $sumberDana->id . '/edit')->assertForbidden();
        $this->post('/sumber-dana')->assertForbidden();
        $this->put('/sumber-dana/' . $sumberDana->id)->assertForbidden();
        $this->delete('/sumber-dana/' . $sumberDana->id)->assertForbidden();
        $this->get('/data-spp')
            ->assertOk()
            ->assertViewIs('siswa.spp')
            ->assertSee('Pembayaran SPP')
            ->assertSee('Nama Siswa')
            ->assertSee('Riwayat Pembayaran SPP per Siswa')
            ->assertDontSee('Edit')
            ->assertDontSee('Tambah Pembayaran');
        $this->get('/siswa/create')->assertForbidden();
        $this->post('/siswa')->assertForbidden();
        $this->put('/siswa/' . $siswa->id)->assertForbidden();
        $this->delete('/siswa/' . $siswa->id)->assertForbidden();
        $this->get('/pegawai/create')->assertForbidden();
        $this->get('/pegawai/' . $pegawai->id . '/edit')->assertForbidden();
        $this->post('/pegawai')->assertForbidden();
        $this->put('/pegawai/' . $pegawai->id)->assertForbidden();
        $this->delete('/pegawai/' . $pegawai->id)->assertForbidden();
        $this->get('/penggajian')->assertForbidden();
        $this->get('/kas-keluar')->assertOk();
        $this->get('/pembayaran-penggajian')->assertForbidden();
        $this->get('/jurnal')->assertOk()->assertDontSee('Tambah Jurnal Manual');
        $this->get('/jurnal/buat/manual')->assertForbidden();
        $this->post('/jurnal/buat/manual')->assertForbidden();
        $this->get('/buku-besar')->assertOk();
        $this->get('/log-aktivitas')->assertNotFound();
    }

    public function test_bendahara_dan_pimpinan_menggunakan_tampilan_laporan_yang_sama(): void
    {
        $roles = [
            User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail(),
            User::where('email', 'kepala@slbminibakti.sch.id')->firstOrFail(),
        ];
        $halaman = [
            '/kas-masuk' => 'kas-masuk.index',
            '/kas-keluar' => 'kas-keluar.index',
            '/jurnal' => 'jurnal.index',
            '/buku-besar' => 'buku-besar.index',
            '/laporan-keuangan' => 'laporan.index',
            '/sumber-dana' => 'sumber-dana.index',
            '/data-spp' => 'siswa.spp',
        ];

        foreach ($roles as $pengguna) {
            foreach ($halaman as $url => $view) {
                $this->actingAs($pengguna)->get($url)
                    ->assertOk()
                    ->assertViewIs($view);
            }
        }
    }

    public function test_bendahara_tidak_mendapatkan_menu_persetujuan_penggajian(): void
    {
        $admin = User::where('email', 'bendahara@slbminibakti.sch.id')->firstOrFail();

        $this->actingAs($admin)->get('/')
            ->assertOk()
            ->assertSee('Biaya Penggajian')
            ->assertDontSee('Persetujuan Penggajian')
            ->assertDontSee('Persetujuan Pembelian Perlengkapan')
            ->assertDontSee('Persetujuan Biaya Renovasi')
            ->assertDontSee('Persetujuan Biaya Pemeliharaan');

        $this->get('/persetujuan-penggajian')->assertForbidden();
        $this->get(route('persetujuan-pengeluaran.index', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']))->assertForbidden();
    }
}
