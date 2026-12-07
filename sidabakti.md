# Product Requirements Document (PRD)

**Nama Proyek:** Sistem Informasi Kas & Penggajian Berbasis Web

**Versi Dokumen:** 1.3

**Platform:** Aplikasi Web

**Fokus Utama:** Manajemen Kas Masuk dan Kas Keluar (Khusus Penggajian: Gaji Pokok & Tunjangan)

---

## 1. Ringkasan Eksekutif (Executive Summary)

Aplikasi ini adalah sistem informasi berbasis web yang dirancang khusus untuk mencatat dan mengelola arus kas masuk serta kas keluar yang berfokus secara eksklusif pada transaksi **penggajian** (meliputi gaji pokok dan tunjangan). Dengan ruang lingkup yang terfokus, aplikasi ini memastikan pencatatan dana masuk hingga penyalurannya ke gaji pegawai berjalan akurat, transparan, dan minim kesalahan hitung.

## 2. Tujuan & Sasaran (Goals & Objectives)

* **Pencatatan Kas Terpusat:** Memudahkan pencatatan sumber dana (kas masuk) yang dialokasikan untuk kebutuhan penggajian.
* **Otomatisasi Penggajian:** Menghitung total gaji pegawai berdasarkan komponen **Gaji Pokok** dan **Tunjangan** secara otomatis.
* **Integrasi Kas Keluar Otomatis:** Memastikan setiap transaksi pengeluaran kas hanya berasal dari pembayaran gaji yang telah terkonfirmasi, sehingga saldo kas selalu akurat secara *real-time*.
* **Validasi Nominal (Deteksi Anomali):** Memberikan peringatan dini apabila terdapat kejanggalan pada nominal gaji sebelum dana dicairkan.

## 3. Ruang Lingkup Proyek (Scope)

### Dalam Ruang Lingkup (In-Scope)

* Manajemen data master pegawai dan komponen gaji (Gaji Pokok dan Tunjangan).
* Pencatatan transaksi **Kas Masuk** (pemasukan dana operasional/penggajian).
* Manajemen **Sumber Dana** untuk mengelola data Dana BOS dan nama Donatur.
* Data siswa dan pembayaran SPP dikelola terpisah. Menambah data siswa tidak membuat transaksi Kas Masuk.
* Penambahan sumber Dana BOS atau Donatur membuat transaksi Kas Masuk otomatis berdasarkan tanggal dan nominal pada master sumber dana.
* Pembuatan (*generate*) daftar penggajian bulanan dan kalkulasi otomatis.
* Konfirmasi pembayaran gaji yang otomatis tercatat sebagai transaksi **Kas Keluar**.
* Pembuatan slip gaji dan laporan mutasi kas (Kas Masuk & Kas Keluar).

### Di Luar Ruang Lingkup (Out-of-Scope)

* Pencatatan kas keluar di luar kebutuhan penggajian (seperti pembelian ATK, tagihan listrik/air, pemeliharaan gedung, dll.).
* Sistem absensi/presensi harian pegawai.
* Manajemen inventaris, aset, dan stok barang.
* Perhitungan pajak penghasilan kompleks atau potongan pinjaman/koperasi.

## 4. Peran Pengguna (User Roles)

1. **Admin Keuangan / Bendahara:**
   * Mengelola data pegawai dan besaran gaji pokok serta tunjangan.
   * Mencatat transaksi kas masuk dan mengajukan pembelian perlengkapan serta biaya operasional.
   * Melakukan *generate* gaji bulanan; seluruh baris gaji otomatis masuk antrean persetujuan Kepala Sekolah untuk ditinjau per pegawai.
   * Mencatat pembayaran aktual untuk gaji yang telah disetujui. Bendahara tidak menyetujui atau menolak status penggajian.
   * Mencetak slip gaji dan laporan arus kas.
2. **Kepala Sekolah / Pimpinan / Approver:**
   * Melihat riwayat Kas Masuk/Kas Keluar, Jurnal Umum, Buku Besar, dan laporan keuangan; laporan dapat diunduh dalam PDF/Excel.
   * Menyetujui atau menolak status penggajian untuk setiap pegawai secara terpisah.
   * Menyetujui atau menolak pengajuan melalui menu terpisah: **Persetujuan Pembelian Perlengkapan**, **Persetujuan Biaya Renovasi**, dan **Persetujuan Biaya Pemeliharaan**.
   * Akses ke riwayat kas, jurnal, buku besar, dan laporan bersifat baca-saja; tidak dapat menambah, mengubah, atau membatalkan data.
   * Dapat melihat daftar dan detail Data Siswa, Riwayat Pembayaran SPP, Data Guru, dan Sumber Dana. Seluruh akses tersebut hanya-baca; tidak dapat menambah, mengubah, atau menghapus data. Tidak mengakses master data lainnya, pembayaran aktual, slip gaji, atau log aktivitas.

## 5. Kebutuhan Fungsional (Functional Requirements)

* Data Siswa menyimpan jenjang pendidikan **SD**, **SMP**, atau **SMA**. Pilihan kelas menyesuaikan jenjang: **SD 1-6** dan **SMP/SMA 1-3**; kombinasi jenjang dan kelas divalidasi saat penyimpanan.
* NIS dapat diisi manual atau dikelola melalui impor/ekspor Excel. Template Excel memuat identitas siswa, nominal SPP per bulan, dan tanggal mulai/akhir periode siswa.
* Data siswa menyimpan nominal SPP dan periode mulai/akhir. Pembayaran SPP hanya diizinkan selama masa aktif dan nominal harus mengikuti data siswa.
* Daftar Data Siswa dan Data Guru/Pegawai menyediakan filter **Semua**, **Aktif**, dan **Tidak Aktif**.

### 5.1. Modul Master Data Pegawai & Komponen Gaji
* Menyimpan informasi dasar pegawai (ID/NIP, Nama Lengkap, Jabatan, Nomor Telepon, Status Aktif, Nomor Rekening). Nomor telepon opsional dan dibatasi 10–12 digit angka.
* Jabatan dipilih dari kategori **Guru**, **Staf**, atau **Kepala Sekolah**. NIP dibuat otomatis berurutan per kategori: **GR-001** untuk Guru, **STF-001** untuk Staf, dan **KPL-001** untuk Kepala Sekolah.
* NIP tidak dapat diedit manual. Jika kategori jabatan berubah, sistem membuat NIP berikutnya dengan prefix kategori baru; data jabatan lama seperti “Staf Tata Usaha” dinormalisasi menjadi “Staf”.
* Data Pegawai dapat diimpor dan diekspor melalui Excel/CSV menggunakan template; NIP tetap dibuat otomatis oleh sistem.
* Nama Bank dipilih melalui dropdown yang berisi BCA, BRI, BNI, Bank Mandiri, BTN, BSI, CIMB Niaga, dan Bank Danamon; pilihan bank boleh dikosongkan.
* Mengatur nominal **Gaji Pokok** dan **Tunjangan** untuk masing-masing pegawai.
* Komponen tunjangan untuk masing-masing pegawai dipisahkan menjadi **Transportasi**, **BPJS**, dan **Tunjangan Lainnya**.
* Penggajian mengambil snapshot gaji pokok dan seluruh rincian tunjangan langsung dari data pegawai/guru.

### 5.2. Modul Kas Masuk
* **Input Kas Masuk:** Admin dapat mencatat setiap pemasukan dana dengan mengisi tanggal transaksi, sumber dana, nominal pemasukan, dan keterangan.
* **Pembayaran SPP:** Form menyediakan pencarian nama/NIS dengan pilihan siswa berbentuk dropdown. Setelah siswa dipilih, nominal diisi otomatis dari Data Siswa dan Bendahara memilih bulan SPP yang belum dibayar. Pembayaran bersifat lunas per bulan kalender; nominal tidak dapat diubah dari form pembayaran.
* **Riwayat dan Tunggakan SPP:** Riwayat ditampilkan per siswa dan per bulan selama periode sekolah. Bulan yang belum dibayar sebelum bulan berjalan ditandai sebagai tunggakan; tunggakan disorot mulai satu bulan sebelum masa aktif berakhir. Pembayaran baru diblokir setelah masa aktif berakhir.
* **Pencegahan Duplikasi:** Pembayaran SPP aktif hanya dapat dicatat satu kali per siswa untuk setiap bulan tagihan, termasuk jika transaksi dibayar belakangan. Kas Masuk non-SPP ditolak jika sumber, tanggal, nominal, dan keterangannya sama dengan transaksi aktif yang sudah tercatat.
* **Riwayat Kas Masuk:** Menampilkan daftar seluruh dana yang masuk beserta total akumulasinya.
* Setiap transaksi kas masuk otomatis menjurnal debit ke akun **Kas** dan kredit ke akun pendapatan yang sesuai sumbernya (**Pendapatan SPP**, **Pendapatan Dana BOS**, atau **Pendapatan Donatur**) dari daftar COA.

### 5.2.1. Modul Master Sumber Dana
* Admin dapat menambah, mengubah, melihat, dan menonaktifkan sumber Dana BOS dan Donatur.
* Saat menambah Sumber Dana, Admin memilih metode penerimaan **Cash** atau **Transfer**. Transfer wajib melampirkan bukti JPG/PNG/PDF maksimal 5 MB; metode dan bukti disimpan bersama transaksi Kas Masuk otomatis dan dapat dilihat/diunduh dari detail Sumber Dana.
* Sumber Dana menyimpan jenis, nama, tanggal, nominal, keterangan, dan status aktif.
* Menambah sumber Dana BOS atau Donatur otomatis membuat satu transaksi Kas Masuk sesuai nominal dan tanggal.
* Nama Dana BOS atau nama Donatur tetap dapat dipilih pada form Kas Masuk Dana BOS/Donatur untuk pencatatan tambahan.

### 5.3. Modul Penggajian & Kas Keluar
* **Generate Gaji Bulanan:** Sistem menghitung total gaji setiap pegawai aktif pada periode bulan/tahun yang dipilih dengan rumus:
  $$\text{Total Gaji} = \text{Gaji Pokok} + \text{Tunjangan}$$
* Halaman Penggajian menyediakan filter untuk melihat semua data, gaji yang sudah dibayarkan, atau yang belum dibayarkan.
* Setiap pegawai memiliki satu baris penggajian mandiri dalam periode tersebut. Bulan/tahun hanya menjadi penanda periode, bukan satu transaksi gabungan.
* Tautan **Rincian Penggajian** membuka rincian satu pegawai untuk satu periode, termasuk identitas pegawai dan rincian tiap komponen gaji yang tersimpan pada periode tersebut.
* Pengajuan, status persetujuan, pembayaran, transaksi Kas Keluar, dan slip dicatat secara terpisah untuk masing-masing pegawai.
* **Validasi Saldo Kas:** Sebelum pembayaran gaji seorang pegawai dikonfirmasi, sistem mengecek apakah saldo kas saat itu mencukupi untuk nominal gaji pegawai tersebut.
* **Persetujuan dan Pembayaran Massal:** Kepala Sekolah dapat menyetujui beberapa atau seluruh penggajian yang menunggu; Bendahara dapat membayar beberapa atau seluruh gaji yang disetujui, termasuk lintas halaman. Setiap pegawai tetap memiliki transaksi kas keluar dan slip tersendiri, dan pembayaran massal dibatalkan seluruhnya jika saldo tidak mencukupi.
* Kas Keluar juga mencatat **Pembelian Perlengkapan**, **Biaya Renovasi**, dan **Biaya Pemeliharaan**. Form Pembelian Perlengkapan mencatat toko/pemasok, nama barang, jumlah, satuan, harga satuan, total otomatis, keterangan, dan bukti transaksi (JPG/PNG/PDF maksimal 5 MB). Form Biaya Renovasi mencatat penerima, jenis renovasi, deskripsi pekerjaan, nominal biaya, keterangan, dan bukti transaksi. Form Biaya Pemeliharaan mencatat penerima, nama aset, jenis pemeliharaan (Perawatan/Perbaikan), deskripsi pemeliharaan, nominal biaya, keterangan, dan bukti transaksi. Nomor transaksi dibuat otomatis; rincian dan bukti tersedia pada halaman detail. Setiap jenis pengeluaran otomatis dijurnal ke akun beban yang sesuai dan akun Kas; pencatatan manual Biaya Penggajian tetap melalui alur pembayaran gaji.
* Halaman Kas Masuk dan Kas Keluar hanya menampilkan serta memfilter transaksi yang berasal dari modul Penerimaan dan Pengeluaran; tidak menyediakan tombol tambah transaksi umum. Pencatatan dilakukan melalui alur khusus seperti Pembayaran SPP dan kategori pengeluaran terkait.
* Transaksi Kas Keluar lain ditolak bila kategori, tanggal, nominal, dan keterangannya identik dengan transaksi yang sudah tercatat. Pembayaran gaji tetap dibatasi satu kali per pegawai dalam periode penggajian.
* **Perbaikan Penggajian Ditolak:** Bendahara dapat memperbaiki gaji pokok dan rincian tunjangan pada baris yang ditolak. Sistem menghitung ulang total gaji dan total periode, menghapus metadata penolakan sebelumnya, lalu mengirim baris tersebut kembali ke antrean persetujuan Kepala Sekolah.
* **Pengajuan Ulang Pengeluaran Ditolak:** Pengaju dapat melihat pengeluaran yang ditolak di dashboard dan riwayat kategorinya, memperbaiki rincian atau bukti transaksi, lalu mengajukan ulang transaksi yang sama kepada Kepala Sekolah. Pengajuan ulang hanya masuk antrean persetujuan; jurnal dan saldo kas tidak berubah sampai disetujui.
* Jurnal pembayaran gaji otomatis menggunakan akun **Beban Penggajian** sebagai debit dan akun **Kas** sebagai kredit, keduanya diambil dari COA.
* Form jurnal manual mengambil akun aktif dari COA dan mengelompokkannya menurut jenis akun, termasuk Pendapatan dan Beban.
* Jurnal Umum menggunakan format laporan modern dengan nama sekolah, periode, nomor halaman, serta kolom **Tgl**, **Perkiraan**, **Ref.**, **Debet**, dan **Kredit**. Tanggal ditampilkan per kelompok jurnal dan laporan menampilkan jumlah debit/kredit pada bagian bawah.
* **Slip Gaji:** Slip PDF dibuat dan tersedia pada baris pegawai setelah pembayaran individualnya berstatus Dibayarkan. Sebelum pembayaran, rincian penggajian menampilkan petunjuk dan tautan ke halaman Pembayaran Gaji.
* Isi slip gaji mencakup nomor slip unik, nama pegawai/guru, periode penggajian, gaji pokok, tunjangan transportasi, tunjangan BPJS, tunjangan lainnya, total penghasilan, tanggal pembayaran, dan status pembayaran.

### 5.4. Modul Dashboard & Pelaporan
* Sidebar menampilkan menu sesuai peran dan memisahkan navigasi ke bagian **Master Data**, **Penerimaan**, **Pengeluaran**, dan **Laporan**.
* Bagian Pengeluaran menyediakan Pembelian Perlengkapan serta Biaya Operasional berupa Biaya Penggajian, Biaya Renovasi, dan Biaya Pemeliharaan.
* Menu Pembelian Perlengkapan membuka riwayat pembelian; Bendahara dapat menambahkan pembelian dari tombol pada halaman yang sama, sedangkan Kepala Sekolah hanya melihat riwayat.
* Menu Biaya Renovasi membuka riwayat renovasi; Bendahara dapat menambahkan biaya dari tombol pada halaman yang sama, sedangkan Kepala Sekolah hanya melihat riwayat.
* Menu Biaya Pemeliharaan membuka riwayat pemeliharaan; Bendahara dapat menambahkan biaya dari tombol pada halaman yang sama, sedangkan Kepala Sekolah hanya melihat riwayat.
* Menu Biaya Pemeliharaan membuka riwayat pemeliharaan; Bendahara dapat menambahkan biaya dari tombol pada halaman yang sama, sedangkan Kepala Sekolah hanya melihat riwayat.
* Pada sidebar, menu pengelolaan pegawai ditampilkan dengan label **Data Guru dan Pegawai**.
* Dashboard Bendahara menampilkan area **Master Data** dan **Transaksi**, termasuk akses kelola data, gaji, pembayaran aktual, kas, jurnal, dan laporan.
* Dashboard Kepala Sekolah menggunakan susunan yang sama dengan dashboard Bendahara untuk ringkasan transaksi, grafik arus kas, dan ringkasan Dana Sekolah terbaru. Pada bagian Master Data, Kepala Sekolah hanya melihat kartu jumlah Siswa Aktif dan Guru dan Pegawai Aktif; kartu Komponen Gaji dan Sumber Dana serta tautan pengelolaan tidak ditampilkan.
* Sidebar menampilkan satu menu **Pembayaran SPP** yang membuka halaman riwayat dengan filter siswa, jenjang, dan tanggal. Bendahara dapat menambah pembayaran dari tombol di halaman tersebut; Kepala Sekolah hanya dapat melihat riwayat.
* Menu **Laporan Penerimaan Kas** dan **Laporan Pengeluaran Kas** berada di bagian Laporan dan membuka riwayat Kas Masuk/Keluar dengan filter tanggal. Halaman Jurnal Umum, Buku Besar, dan Laporan Arus Kas menggunakan tampilan yang sama untuk Bendahara dan Kepala Sekolah. Perbedaan aksesnya adalah Kepala Sekolah hanya dapat melihat atau mengekspor laporan; ia tidak dapat membuat, mengubah, atau menghapus data keuangan.
* Semua halaman keuangan yang tersedia untuk Kepala Sekolah hanya-baca. Aksi yang dapat mengubah data adalah persetujuan/penolakan penggajian dan pengeluaran.
* **Ringkasan Saldo Real-Time:** Menampilkan informasi total Kas Masuk, total seluruh Kas Keluar, dan Saldo Akhir saat ini:
  $$\text{Saldo Akhir} = \sum \text{Kas Masuk aktif} - \sum \text{Kas Keluar}$$
* **Laporan Buku Kas:** Laporan mutasi kas masuk dan kas keluar berdasarkan filter periode (bulanan/tahunan) yang dapat diekspor ke format PDF atau Excel.

### 5.5. Integrasi Antarmodul
* Alur integrasi penggajian mencakup pencatatan Kas Masuk, generate gaji per pegawai, pengajuan, penolakan dan perbaikan, persetujuan, pembayaran, pembentukan Kas Keluar dan jurnal, pembaruan laporan serta buku besar, dan penerbitan slip PDF.
* Nilai transaksi harus konsisten pada modul sumber dan turunannya: jurnal debit/kredit seimbang, buku besar memuat transaksi terkait, laporan dan dashboard menghitung saldo dari kas aktif, serta pembayaran satu pegawai tidak mengubah status pegawai lain.
* Alur lintas modul divalidasi melalui tes fitur end-to-end yang menggunakan route aplikasi dan memeriksa perubahan status, nominal, jurnal, laporan, dan slip.

## 6. Kebutuhan Non-Fungsional (Non-Functional Requirements)

* **Integritas Data Transaksi:** Proses konfirmasi pembayaran gaji dan pencatatan ke kas keluar harus dieksekusi dalam satu transaksi basis data (*atomic transaction*) agar tidak terjadi selisih antara data gaji yang dibayar dan saldo kas.
* **Keamanan Akses:** Sistem dilengkapi halaman *login* dan pembatasan hak akses sesuai peran pengguna. Password akun, termasuk akun yang dibuat melalui seeder, wajib disimpan sebagai hash bcrypt menggunakan mekanisme hashing Laravel dan tidak boleh disimpan sebagai teks biasa. Kepala Sekolah hanya dapat membuka persetujuan penggajian dan halaman laporan/riwayat keuangan dalam mode baca-saja; Bendahara tidak dapat menyetujui atau menolak penggajian.
* **Audit Trail:** Aktivitas penting tetap dicatat di backend, tanpa menyediakan halaman atau menu Log Aktivitas.
* **Antarmuka Responsif:** Tampilan menyesuaikan berbagai lebar layar komputer, laptop, tablet, dan ponsel; kartu, form, header, serta konten dapat mengalir ulang tanpa mengunci aplikasi pada satu ukuran layar. Tabel tetap dapat digulir horizontal pada layar sempit.

## 7. Alur Kerja Utama (Core User Flow)

1. **Pencatatan Dana:** Admin mencatat dana masuk pada menu **Kas Masuk**, sehingga saldo kas bertambah.
2. **Persiapan Gaji:** Pada akhir bulan, Admin membuka menu **Penggajian** dan memilih periode bulan berjalan.
3. **Kalkulasi:** Sistem membuat baris penggajian per pegawai aktif dan menghitung `Gaji Pokok + Tunjangan`.
4. **Persetujuan:** Setelah gaji digenerate, setiap baris pegawai otomatis masuk ke antrean **Persetujuan Penggajian**. Pengajuan pembelian perlengkapan, renovasi, dan pemeliharaan masuk ke menu persetujuan masing-masing. Kepala Sekolah menyetujui atau menolak setiap pengajuan; pengeluaran non-gaji baru mengurangi saldo dan membentuk jurnal setelah disetujui.
5. **Perbaikan Pengajuan Ditolak:** Jika gaji atau pengeluaran ditolak, Bendahara melihat alasan penolakan, memperbaiki rinciannya, lalu menyimpan untuk mengajukannya kembali kepada Kepala Sekolah. Pengeluaran tetap belum masuk kas dan jurnal sampai disetujui ulang.
6. **Pembayaran & Pencatatan Kas Keluar:** Setelah pembayaran aktual dilakukan, Bendahara mencatat pembayaran pegawai yang telah disetujui. Setiap pembayaran membuat transaksi **Kas Keluar** individual dan mengurangi saldo kas sesuai nominal pegawai. Tindakan Bendahara ini bukan persetujuan status penggajian.
7. **Pelaporan:** Bendahara mencetak slip gaji individual; Kepala Sekolah melihat dan mengunduh laporan keuangan.