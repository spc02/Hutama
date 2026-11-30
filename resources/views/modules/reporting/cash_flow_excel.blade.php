<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Segoe UI', Calibri, Arial, sans-serif; font-size: 11px; color: #1e293b; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 10px; vertical-align: middle; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: Consolas, 'Courier New', monospace; }
        .num { font-family: Consolas, 'Courier New', monospace; mso-number-format: "\#\,\#\#0"; }
        .banner-title { background-color: #0f172a; color: #ffffff; font-size: 15px; font-weight: bold; padding: 12px 14px; border: 1px solid #0f172a; }
        .banner-sub { background-color: #1e293b; color: #cbd5e1; font-size: 11px; padding: 7px 14px; border: 1px solid #1e293b; }
        .section-title { background-color: #f1f5f9; color: #0f172a; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; padding: 8px 10px; }
        .th-dark { background-color: #0f172a; color: #ffffff; font-weight: bold; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; border-color: #0f172a; }
        .th-slate { background-color: #334155; color: #ffffff; font-weight: bold; font-size: 10px; text-transform: uppercase; border-color: #334155; }
        .kpi-label { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #475569; background-color: #f8fafc; }
        .kpi-val { font-size: 13px; font-weight: bold; padding: 9px 10px; }
        .kpi-in-bg { background-color: #ecfdf5; color: #047857; }
        .kpi-out-bg { background-color: #fff1f2; color: #be123c; }
        .kpi-final-bg { background-color: #059669; color: #ffffff; border-color: #047857; }
        .badge-km { background-color: #d1fae5; color: #065f46; font-weight: bold; }
        .badge-nt { background-color: #e0f2fe; color: #0369a1; font-weight: bold; }
        .badge-kk { background-color: #ffe4e6; color: #9f1239; font-weight: bold; }
        .row-even { background-color: #ffffff; }
        .row-odd { background-color: #f8fafc; }
        .row-opening { background-color: #f1f5f9; font-weight: bold; color: #0f172a; }
        .row-total-in { background-color: #ecfdf5; font-weight: bold; color: #065f46; }
        .row-total-out { background-color: #fff1f2; font-weight: bold; color: #9f1239; }
        .row-total-nt { background-color: #f0f9ff; font-weight: bold; color: #0369a1; }
        .row-grand { background-color: #0f172a; color: #ffffff; font-weight: bold; font-size: 12px; border-color: #0f172a; }
    </style>
</head>
<body>
    <!-- Header Banner -->
    <table>
        <tr>
            <td colspan="7" class="banner-title">
                {{ strtoupper($activeBranch?->name ?? 'APOTEK HUTAMA') }} &mdash; LAPORAN ARUS KAS OPERASIONAL
            </td>
        </tr>
        <tr>
            <td colspan="7" class="banner-sub">
                Periode: <strong>{{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}</strong> s/d <strong>{{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</strong>
                &nbsp;&bull;&nbsp; Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
            </td>
        </tr>
    </table>

    <!-- Executive KPI Summary -->
    <table>
        <tr>
            <td class="kpi-label" colspan="2">Saldo Awal Periode</td>
            <td class="kpi-label kpi-in-bg" colspan="2">Total Uang Masuk (KM)</td>
            <td class="kpi-label kpi-out-bg">Total Uang Keluar (KK)</td>
            <td class="kpi-label kpi-final-bg" colspan="2">Saldo Akhir (Kas Aktual)</td>
        </tr>
        <tr>
            <td class="kpi-val num text-right" colspan="2" style="background-color:#f8fafc; color:#0f172a;">{{ round($openingBalance) }}</td>
            <td class="kpi-val num text-right kpi-in-bg" colspan="2">{{ round($totalInflow) }}</td>
            <td class="kpi-val num text-right kpi-out-bg">{{ round($totalOutflow) }}</td>
            <td class="kpi-val num text-right kpi-final-bg" colspan="2">{{ round($endingBalance) }}</td>
        </tr>
        <tr>
            <td colspan="2" style="background-color:#ffffff; color:#475569;">
                Tunai Masuk: <strong class="num">{{ round($totalCashIn) }}</strong>
            </td>
            <td colspan="2" style="background-color:#ffffff; color:#0369a1;">
                Non-Tunai (QRIS/Bank): <strong class="num">{{ round($totalNonCashIn) }}</strong>
            </td>
            <td style="background-color:#ffffff; color:#b45309;">
                Bayar PBF: <strong class="num">{{ round($pbfOutTotal) }}</strong>
            </td>
            <td colspan="2" style="background-color:#ffffff; color:#be123c;">
                Biaya &amp; Retur: <strong class="num">{{ round($expenseTotal + $cashReturnTotal) }}</strong>
            </td>
        </tr>
    </table>

    <!-- Rekap Shift Kasir -->
    @if($shifts->isNotEmpty())
    <table>
        <tr>
            <td colspan="7" class="section-title">Rekap Shift Kasir</td>
        </tr>
        <tr>
            <th class="th-slate">Shift</th>
            <th class="th-slate">Petugas</th>
            <th class="th-slate">Jam Shift</th>
            <th class="th-slate text-right">Modal Awal</th>
            <th class="th-slate text-right">Kas Masuk</th>
            <th class="th-slate text-right">Target Laci</th>
            <th class="th-slate text-right">Uang Fisik (Status)</th>
        </tr>
        @foreach($shifts as $idx => $sh)
        <tr class="{{ $idx % 2 === 0 ? 'row-even' : 'row-odd' }}">
            <td style="font-weight:bold;">{{ $sh->shift_name }}</td>
            <td>{{ $sh->cashier?->name ?? '-' }}</td>
            <td class="mono">{{ $sh->started_at?->format('d/m H:i') ?? '-' }} - {{ $sh->ended_at?->format('H:i') ?? 'Aktif' }}</td>
            <td class="text-right num">{{ round((float) $sh->starting_cash) }}</td>
            <td class="text-right num" style="color:#047857;">{{ round((float) $sh->cash_in) }}</td>
            <td class="text-right num" style="font-weight:bold;">{{ round((float) $sh->expected_cash) }}</td>
            <td class="text-right">
                @if($sh->status === 'closed')
                    <span class="num" style="font-weight:bold;">{{ round((float) $sh->actual_cash) }}</span> (Tutup)
                @else
                    <span style="color:#059669; font-weight:bold;">Aktif</span>
                @endif
            </td>
        </tr>
        @endforeach
    </table>
    @endif

    <!-- Buku Kas Operasional -->
    <table>
        <tr>
            <td colspan="7" class="section-title">Buku Kas Operasional (KM = Kas Masuk &bull; KK = Kas Keluar)</td>
        </tr>
        <tr>
            <th class="th-dark" style="width:110px;">Tgl</th>
            <th class="th-dark text-center" style="width:95px;">Bukti</th>
            <th class="th-dark">Keterangan</th>
            <th class="th-dark" style="width:120px;">Petugas</th>
            <th class="th-dark text-right" style="width:110px;">Debet (Masuk)</th>
            <th class="th-dark text-right" style="width:110px;">Kredit (Keluar)</th>
            <th class="th-dark text-right" style="width:120px;">Saldo</th>
        </tr>
        <tr class="row-opening">
            <td class="mono">KET</td>
            <td class="text-center mono">-</td>
            <td colspan="2">SALDO PER {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}</td>
            <td class="text-right"></td>
            <td class="text-right"></td>
            <td class="text-right num">{{ round($openingBalance) }}</td>
        </tr>
        @forelse($cashEntries as $idx => $row)
            @php
                $badgeCls = $row['direction'] === 'in'
                    ? ($row['is_cash'] ? 'badge-km' : 'badge-nt')
                    : 'badge-kk';
            @endphp
            <tr class="{{ $idx % 2 === 0 ? 'row-even' : 'row-odd' }}">
                <td class="mono">{{ $row['time'] }}</td>
                <td class="text-center mono {{ $badgeCls }}">{{ $row['bukti'] }}</td>
                <td>{{ $row['description'] }}</td>
                <td>{{ $row['staff'] }}</td>
                <td class="text-right num" style="color:#047857; font-weight:bold;">{{ $row['debet'] > 0 ? round($row['debet']) : '' }}</td>
                <td class="text-right num" style="color:#be123c; font-weight:bold;">{{ $row['kredit'] > 0 ? round($row['kredit']) : '' }}</td>
                <td class="text-right num" style="font-weight:bold; color:#0f172a;">{{ round($row['saldo']) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center" style="padding:14px; color:#64748b;">Tidak ada transaksi kas pada periode ini.</td>
            </tr>
        @endforelse
        <tr class="row-total-in">
            <td colspan="4" class="text-right">Pendapatan (Total Masuk)</td>
            <td class="text-right num">{{ round($totalInflow) }}</td>
            <td></td>
            <td></td>
        </tr>
        <tr class="row-total-out">
            <td colspan="4" class="text-right">Pengeluaran (Total Keluar)</td>
            <td></td>
            <td class="text-right num">{{ round($totalOutflow) }}</td>
            <td></td>
        </tr>
        <tr class="row-total-nt">
            <td colspan="4" class="text-right">Rincian Non-Tunai (QRIS / Bank)</td>
            <td colspan="3" class="text-right num">{{ round($totalNonCashIn) }}</td>
        </tr>
        <tr class="row-grand">
            <td colspan="4" class="text-right">KAS ACTUAL (SALDO AKHIR PERIODE)</td>
            <td colspan="3" class="text-right num" style="color:#34d399;">{{ round($endingBalance) }}</td>
        </tr>
    </table>
</body>
</html>
