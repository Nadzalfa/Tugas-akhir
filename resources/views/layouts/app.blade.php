<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIDABAKTI')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @livewireStyles
</head>
<body class="{{ auth()->user()->hasAnyRole(['Admin Keuangan', 'Pimpinan']) ? 'compact-font' : '' }}" x-data="{ sidebar: false }">
    <div class="app-shell">
        <aside class="sidebar" :class="{ 'open': sidebar }">
            <div class="brand">
                <div class="brand-mark">S</div>
                <div><strong>SIDABAKTI</strong></div>
            </div>
            <nav class="nav">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                @role('Admin Keuangan')
                    <div class="nav-heading">Master Data</div>
                    <a href="{{ route('siswa.index') }}" class="{{ request()->routeIs('siswa.*') ? 'active' : '' }}">Data Siswa</a>
                    <a href="{{ route('pegawai.index') }}" class="{{ request()->routeIs('pegawai.*') ? 'active' : '' }}">Data Guru dan Pegawai</a>
                    <a href="{{ route('komponen-gaji.index') }}" class="{{ request()->routeIs('komponen-gaji.*') ? 'active' : '' }}">Komponen Gaji</a>
                    <a href="{{ route('sumber-dana.index') }}" class="{{ request()->routeIs('sumber-dana.*') ? 'active' : '' }}">Sumber Dana</a>
                    <a href="{{ route('akun.index') }}" class="{{ request()->routeIs('akun.*') ? 'active' : '' }}">Daftar Akun (COA)</a>
                    <div class="nav-heading">Penerimaan</div>
                    <a href="{{ route('data-spp.index') }}" class="{{ request()->routeIs('data-spp.*') || (request()->routeIs('kas-masuk.create') && request('jenis_sumber') === 'SPP') ? 'active' : '' }}">Pembayaran SPP</a>
                    <div class="nav-heading">Pengeluaran</div>
                    <a href="{{ route('penggajian.index') }}" class="{{ request()->routeIs('penggajian.*') ? 'active' : '' }}">Penggajian</a>
                    <a href="{{ route('kas-keluar.index', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']) }}" class="{{ request()->routeIs('kas-keluar.*') && request('jenis_pengeluaran') === 'Pembelian Perlengkapan' ? 'active' : '' }}">Pembelian Perlengkapan</a>
                    <div class="nav-heading">Biaya Operasional</div>
                    <a href="{{ route('pembayaran-penggajian.index') }}" class="{{ request()->routeIs('pembayaran-penggajian.*') ? 'active' : '' }}">Biaya Penggajian</a>
                    <a href="{{ route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Renovasi']) }}" class="{{ request()->routeIs('kas-keluar.*') && request('jenis_pengeluaran') === 'Biaya Renovasi' ? 'active' : '' }}">Biaya Renovasi</a>
                    <a href="{{ route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']) }}" class="{{ request()->routeIs('kas-keluar.*') && request('jenis_pengeluaran') === 'Biaya Pemeliharaan' ? 'active' : '' }}">Biaya Pemeliharaan</a>
                    <div class="nav-heading">Laporan</div>
                    <a href="{{ route('kas-masuk.index') }}" class="{{ request()->routeIs('kas-masuk.*') ? 'active' : '' }}">Laporan Penerimaan Kas</a>
                    <a href="{{ route('kas-keluar.index') }}" class="{{ request()->routeIs('kas-keluar.*') && !in_array(request('jenis_pengeluaran'), ['Pembelian Perlengkapan', 'Biaya Renovasi', 'Biaya Pemeliharaan'], true) ? 'active' : '' }}">Laporan Pengeluaran Kas</a>
                    <a href="{{ route('jurnal.index') }}" class="{{ request()->routeIs('jurnal.*') ? 'active' : '' }}">Jurnal Umum</a>
                    <a href="{{ route('buku-besar.index') }}" class="{{ request()->routeIs('buku-besar.*') ? 'active' : '' }}">Buku Besar</a>
                    <a href="{{ route('laporan-keuangan.index') }}" class="{{ request()->routeIs('laporan-keuangan.*') ? 'active' : '' }}">Laporan Arus Kas</a>
                @endrole
                @role('Pimpinan')
                    <div class="nav-heading">Master Data</div>
                    <a href="{{ route('siswa.index') }}" class="{{ request()->routeIs('siswa.*') ? 'active' : '' }}">Data Siswa</a>
                    <a href="{{ route('pegawai.index') }}" class="{{ request()->routeIs('pegawai.*') ? 'active' : '' }}">Data Guru dan Pegawai</a>
                    <a href="{{ route('sumber-dana.index') }}" class="{{ request()->routeIs('sumber-dana.*') ? 'active' : '' }}">Sumber Dana</a>
                    <div class="nav-heading">Penerimaan</div>
                    <a href="{{ route('data-spp.index') }}" class="{{ request()->routeIs('data-spp.*') ? 'active' : '' }}">Pembayaran SPP</a>
                    <div class="nav-heading">Pengeluaran</div>
                    <a href="{{ route('persetujuan-penggajian.index') }}" class="{{ request()->routeIs('persetujuan-penggajian.*') ? 'active' : '' }}">Persetujuan Penggajian</a>
                    <a href="{{ route('persetujuan-pengeluaran.index', ['jenis_pengeluaran' => 'Biaya Renovasi']) }}" class="{{ request()->routeIs('persetujuan-pengeluaran.*') && request('jenis_pengeluaran') === 'Biaya Renovasi' ? 'active' : '' }}">Persetujuan Biaya Renovasi</a>
                    <a href="{{ route('persetujuan-pengeluaran.index', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']) }}" class="{{ request()->routeIs('persetujuan-pengeluaran.*') && request('jenis_pengeluaran') === 'Biaya Pemeliharaan' ? 'active' : '' }}">Persetujuan Biaya Pemeliharaan</a>
                    <a href="{{ route('kas-keluar.index', ['jenis_pengeluaran' => 'Pembelian Perlengkapan']) }}" class="{{ request()->routeIs('kas-keluar.*') && request('jenis_pengeluaran') === 'Pembelian Perlengkapan' ? 'active' : '' }}">Pembelian Perlengkapan</a>
                    <div class="nav-heading">Biaya Operasional</div>
                    <a href="{{ route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Penggajian']) }}">Biaya Penggajian</a>
                    <a href="{{ route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Renovasi']) }}" class="{{ request()->routeIs('kas-keluar.*') && request('jenis_pengeluaran') === 'Biaya Renovasi' ? 'active' : '' }}">Biaya Renovasi</a>
                    <a href="{{ route('kas-keluar.index', ['jenis_pengeluaran' => 'Biaya Pemeliharaan']) }}" class="{{ request()->routeIs('kas-keluar.*') && request('jenis_pengeluaran') === 'Biaya Pemeliharaan' ? 'active' : '' }}">Biaya Pemeliharaan</a>
                    <div class="nav-heading">Laporan</div>
                    <a href="{{ route('kas-masuk.index') }}" class="{{ request()->routeIs('kas-masuk.*') ? 'active' : '' }}">Laporan Penerimaan Kas</a>
                    <a href="{{ route('kas-keluar.index') }}" class="{{ request()->routeIs('kas-keluar.*') && !in_array(request('jenis_pengeluaran'), ['Pembelian Perlengkapan', 'Biaya Renovasi', 'Biaya Pemeliharaan'], true) ? 'active' : '' }}">Laporan Pengeluaran Kas</a>
                    <a href="{{ route('jurnal.index') }}" class="{{ request()->routeIs('jurnal.*') ? 'active' : '' }}">Jurnal Umum</a>
                    <a href="{{ route('buku-besar.index') }}" class="{{ request()->routeIs('buku-besar.*') ? 'active' : '' }}">Buku Besar</a>
                    <a href="{{ route('laporan-keuangan.index') }}" class="{{ request()->routeIs('laporan-keuangan.*') ? 'active' : '' }}">Laporan Arus Kas</a>
                @endrole
            </nav>
        </aside>
        <main class="main">
            <header class="topbar">
                <button class="btn btn-secondary mobile-menu" @click="sidebar = true">Menu</button>
                <strong>@yield('title', 'SIDABAKTI')</strong>
                <div class="user-chip">
                    <div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                    <div>
                        <strong>{{ auth()->user()->name }}</strong>
                        <div style="font-size:12px;color:#7b8792">{{ auth()->user()->getRoleNames()->join(', ') }}</div>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-secondary">Keluar</button>
                    </form>
                </div>
            </header>
            <div class="content">
                @if(session('berhasil'))<div class="alert alert-success">{{ session('berhasil') }}</div>@endif
                @if($errors->any())
                    <div class="alert alert-error">
                        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
    @livewireScripts
    @stack('scripts')
</body>
</html>
