<section class="cash-flow-report">
    <header class="cash-flow-heading">
        <p>SLB MINI BAKTI</p>
        <h2>LAPORAN ARUS KAS</h2>
        <p>Periode {{ $periode }}</p>
    </header>
    <table class="cash-flow-table">
        <tbody>
            <tr class="cash-flow-section"><th colspan="2">Arus Kas dari Aktivitas Operasi</th></tr>
            <tr class="cash-flow-subsection"><td colspan="2">Arus Kas Masuk</td></tr>
            @foreach($arusKasMasuk as $baris)
                <tr>
                    <td>{{ $baris['label'] }}</td>
                    <td class="cash-flow-amount">Rp{{ number_format($baris['nominal'], 2, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="cash-flow-total">
                <td>Jumlah Arus Masuk Kas</td>
                <td class="cash-flow-amount">Rp{{ number_format($jumlahArusKasMasuk, 2, ',', '.') }}</td>
            </tr>
            <tr class="cash-flow-spacer"><td colspan="2"></td></tr>
            <tr class="cash-flow-subsection"><td colspan="2">Arus Kas Keluar</td></tr>
            @foreach($arusKasKeluar as $baris)
                <tr>
                    <td>{{ $baris['label'] }}</td>
                    <td class="cash-flow-amount">Rp{{ number_format($baris['nominal'], 2, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="cash-flow-total">
                <td>Jumlah Arus Keluar Kas</td>
                <td class="cash-flow-amount">Rp{{ number_format($jumlahArusKasKeluar, 2, ',', '.') }}</td>
            </tr>
            <tr class="cash-flow-spacer"><td colspan="2"></td></tr>
            <tr class="cash-flow-summary">
                <td>Arus Kas Bersih dari Aktivitas Operasi</td>
                <td class="cash-flow-amount">Rp{{ number_format($arusKasBersih, 2, ',', '.') }}</td>
            </tr>
            <tr class="cash-flow-summary">
                <td>Arus Kas dari Aktivitas Pembiayaan</td>
                <td class="cash-flow-amount">Rp{{ number_format(0, 2, ',', '.') }}</td>
            </tr>
            <tr class="cash-flow-summary">
                <td>Arus Kas dari Aktivitas Investasi</td>
                <td class="cash-flow-amount">Rp{{ number_format(0, 2, ',', '.') }}</td>
            </tr>
            <tr class="cash-flow-summary">
                <td>Arus Kas dari Aktivitas Non Anggaran</td>
                <td class="cash-flow-amount">Rp{{ number_format(0, 2, ',', '.') }}</td>
            </tr>
            <tr class="cash-flow-ending">
                <td>Saldo Kas Akhir</td>
                <td class="cash-flow-amount">Rp{{ number_format($saldoKas, 2, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
</section>
