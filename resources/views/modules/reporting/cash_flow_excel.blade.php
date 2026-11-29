<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        th { background-color: #f1f5f9; font-weight: bold; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .title { font-size: 14px; font-weight: bold; margin-bottom: 4px; }
        .sub { color: #475569; margin-bottom: 12px; }
    </style>
</head>
<body>
    <div class="title">LAPORAN ARUS KAS OPERASIONAL - {{ $activeBranch?->name ?? 'Apotek Hutama' }}</div>
    <div class="sub">Periode: {{ $startDate }} s/d {{ $endDate }}</div>

    <table>
        <thead>
            <tr>
                <th>Ringkasan Arus Kas</th>
                <th class="text-right">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Total Uang Masuk (Tunai + Non-Tunai)</td>
                <td class="text-right">{{ number_format($totalInflow, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>- Uang Masuk Tunai</td>
                <td class="text-right">{{ number_format($totalCashIn, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>- Uang Masuk Non-Tunai (QRIS / Debit / Transfer)</td>
                <td class="text-right">{{ number_format($totalNonCashIn, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Belanja &amp; Bayar Hutang PBF</td>
                <td class="text-right">-{{ number_format($pbfOutTotal, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Biaya Operasional &amp; Retur Tunai</td>
                <td class="text-right">-{{ number_format($expenseTotal + $cashReturnTotal, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td><strong>Arus Kas Bersih (Masuk - Keluar)</strong></td>
                <td class="text-right"><strong>{{ number_format($netCashFlow, 0, ',', '.') }}</strong></td>
            </tr>
        </tbody>
    </table>

    @if($shifts->isNotEmpty())
    <table>
        <thead>
            <tr>
                <th>Shift</th>
                <th>Petugas</th>
                <th>Jam</th>
                <th class="text-right">Modal Awal</th>
                <th class="text-right">Kas Masuk</th>
                <th class="text-right">Target Laci</th>
                <th class="text-right">Uang Fisik</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($shifts as $sh)
            <tr>
                <td>{{ $sh->shift_name }}</td>
                <td>{{ $sh->cashier?->name ?? '-' }}</td>
                <td>{{ $sh->started_at?->format('d/m H:i') ?? '-' }} - {{ $sh->ended_at?->format('H:i') ?? 'Aktif' }}</td>
                <td class="text-right">{{ number_format((float) $sh->starting_cash, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format((float) $sh->cash_in, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format((float) $sh->expected_cash, 0, ',', '.') }}</td>
                <td class="text-right">{{ $sh->status === 'closed' ? number_format((float) $sh->actual_cash, 0, ',', '.') : '-' }}</td>
                <td class="text-center">{{ strtoupper((string) $sh->status) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <table>
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Jenis</th>
                <th>Keterangan</th>
                <th>Petugas</th>
                <th class="text-right">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cashEntries as $row)
            <tr>
                <td>{{ $row['time'] }}</td>
                <td>{{ $row['badge'] }}</td>
                <td>{{ $row['description'] }}</td>
                <td>{{ $row['staff'] }}</td>
                <td class="text-right">{{ $row['direction'] === 'in' ? '' : '-' }}{{ number_format($row['amount'], 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="text-center">Tidak ada transaksi kas pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
