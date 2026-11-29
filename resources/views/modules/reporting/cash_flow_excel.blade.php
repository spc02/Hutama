<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 8px; }
        th { background-color: #f1f5f9; font-weight: bold; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .title { font-size: 14px; font-weight: bold; margin-bottom: 2px; }
        .sub { color: #475569; margin-bottom: 10px; }
        .bold { font-weight: bold; }
    </style>
</head>
<body>
    <div class="title">{{ strtoupper($activeBranch?->name ?? 'APOTEK HUTAMA') }}</div>
    <div class="sub">Laporan Arus Kas Operasional &bull; Periode: {{ $startDate }} s/d {{ $endDate }}</div>

    <table>
        <thead>
            <tr>
                <th>Tgl</th>
                <th>Bukti</th>
                <th>Keterangan</th>
                <th class="text-right">Debet</th>
                <th class="text-right">Kredit</th>
                <th class="text-right">Saldo</th>
            </tr>
        </thead>
        <tbody>
            <tr class="bold">
                <td>KET</td>
                <td></td>
                <td>SALDO PER {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}</td>
                <td class="text-right"></td>
                <td class="text-right"></td>
                <td class="text-right">{{ number_format($openingBalance, 0, ',', '.') }}</td>
            </tr>
            @forelse($cashEntries as $row)
            <tr>
                <td>{{ $row['time'] }}</td>
                <td class="text-center">{{ $row['bukti'] }}</td>
                <td>{{ $row['description'] }}{{ ($row['staff'] ?? '-') !== '-' ? ' (' . $row['staff'] . ')' : '' }}</td>
                <td class="text-right">{{ $row['debet'] > 0 ? number_format($row['debet'], 0, ',', '.') : '' }}</td>
                <td class="text-right">{{ $row['kredit'] > 0 ? number_format($row['kredit'], 0, ',', '.') : '' }}</td>
                <td class="text-right">{{ number_format($row['saldo'], 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center">Tidak ada transaksi kas pada periode ini.</td>
            </tr>
            @endforelse
            <tr class="bold">
                <td colspan="3" class="text-right">Pendapatan (Total Masuk)</td>
                <td class="text-right">{{ number_format($totalInflow, 0, ',', '.') }}</td>
                <td></td>
                <td></td>
            </tr>
            <tr class="bold">
                <td colspan="3" class="text-right">Pengeluaran (Total Keluar)</td>
                <td></td>
                <td class="text-right">{{ number_format($totalOutflow, 0, ',', '.') }}</td>
                <td></td>
            </tr>
            <tr class="bold">
                <td colspan="3" class="text-right">Non-Tunai (QRIS / Bank)</td>
                <td colspan="3" class="text-right">{{ number_format($totalNonCashIn, 0, ',', '.') }}</td>
            </tr>
            <tr class="bold">
                <td colspan="3" class="text-right">Kas Actual (Saldo Akhir)</td>
                <td colspan="3" class="text-right">{{ number_format($endingBalance, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
