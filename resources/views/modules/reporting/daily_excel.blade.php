@php
    $branchName = $branch?->name ?? 'Apotek Hutama';
@endphp
<html>
<head>
    <meta charset="utf-8">
</head>
<body>
<table border="1" cellspacing="0" cellpadding="4">
    <tr>
        <th colspan="7" style="font-size:14px;font-weight:bold;">LAPORAN HARIAN &amp; BULANAN - {{ strtoupper($branchName) }}</th>
    </tr>
    <tr>
        <td colspan="7">Periode: {{ $startDate }} s/d {{ $endDate }} | Filter: {{ $keyword !== '' ? $keyword : $channel }}</td>
    </tr>
    <tr>
        <td colspan="2"><strong>Total Penjualan ({{ $totalTransactions }} trx)</strong></td>
        <td>{{ number_format($totalSales, 0, '.', '') }}</td>
        <td><strong>Pengeluaran &amp; Online</strong></td>
        <td>{{ number_format($totalExpenses, 0, '.', '') }}</td>
        <td><strong>Khusus Shopee</strong></td>
        <td>{{ number_format($totalShopeeExpenses, 0, '.', '') }}</td>
    </tr>
    <tr><td colspan="7"></td></tr>
    <tr style="background:#f1f5f9;font-weight:bold;">
        <th>Tanggal</th>
        <th>Jml Trx</th>
        <th>Penjualan</th>
        <th>Pengeluaran Total</th>
        <th>Belanja Shopee</th>
        <th>Pembelian Faktur</th>
        <th>Selisih Kas Bersih</th>
    </tr>
    @foreach($dailyRows as $row)
    <tr>
        <td>{{ $row['date'] }}</td>
        <td>{{ $row['sales_count'] }}</td>
        <td>{{ number_format($row['sales_total'], 0, '.', '') }}</td>
        <td>{{ number_format($row['expense_total'], 0, '.', '') }}</td>
        <td>{{ number_format($row['shopee_total'], 0, '.', '') }}</td>
        <td>{{ number_format($row['purchase_total'], 0, '.', '') }}</td>
        <td>{{ number_format($row['net_total'], 0, '.', '') }}</td>
    </tr>
    @endforeach
    <tr><td colspan="7"></td></tr>
    <tr style="background:#f1f5f9;font-weight:bold;">
        <th colspan="7">RINCIAN PENGELUARAN &amp; BELANJA ONLINE</th>
    </tr>
    <tr style="background:#f8fafc;font-weight:bold;">
        <th>Tanggal</th>
        <th>No Jurnal</th>
        <th colspan="2">Akun Beban</th>
        <th colspan="2">Keterangan / Sumber</th>
        <th>Nominal</th>
    </tr>
    @foreach($expenseLines as $line)
    <tr>
        <td>{{ $line->entry?->entry_date?->format('Y-m-d') }}</td>
        <td>{{ $line->entry?->entry_number }}</td>
        <td colspan="2">{{ $line->account?->code }} - {{ $line->account?->name }}</td>
        <td colspan="2">{{ $line->memo ?: $line->entry?->description }}</td>
        <td>{{ number_format($line->debit, 0, '.', '') }}</td>
    </tr>
    @endforeach
</table>
</body>
</html>
