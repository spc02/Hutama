<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan Mutasi Stok - {{ $transfer->transfer_number }}</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; font-size: 12px; color: #1e293b; padding: 24px; max-width: 800px; margin: 0 auto; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
        .title { font-size: 16px; font-weight: bold; text-transform: uppercase; margin-bottom: 4px; }
        .meta-grid { display: flex; justify-content: space-between; margin-bottom: 16px; }
        .meta-col { width: 48%; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 10px; text-align: left; }
        th { background-color: #f8fafc; font-weight: 600; text-transform: uppercase; font-size: 11px; }
        .signatures { display: flex; justify-content: space-between; margin-top: 40px; text-align: center; }
        .sig-box { width: 28%; }
        .sig-space { height: 60px; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 16px; text-align: right;">
        <button onclick="window.print()" style="padding: 6px 16px; background-color: #0f172a; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
            Cetak Surat Jalan
        </button>
    </div>

    <div class="header">
        <div class="title">{{ $tenant?->name ?? 'ERP Apotek' }}</div>
        <div>Sistem Manajemen Operasional & Distribusi Farmasi Multi-Cabang</div>
    </div>

    <div style="text-align: center; margin-bottom: 16px;">
        <h2 style="margin: 0; font-size: 15px; text-transform: uppercase; letter-spacing: 1px;">SURAT JALAN TRANSFER OBAT ANTAR-CABANG</h2>
        <div style="font-family: monospace; font-weight: bold;">No: {{ $transfer->transfer_number }}</div>
    </div>

    <div class="meta-grid">
        <div class="meta-col">
            <strong>Cabang Asal (Pengirim):</strong><br>
            {{ $transfer->fromBranch->name }}<br>
            {{ $transfer->fromBranch->address }}<br>
            Telp: {{ $transfer->fromBranch->phone ?? '-' }}
        </div>
        <div class="meta-col">
            <strong>Cabang Tujuan (Penerima):</strong><br>
            {{ $transfer->toBranch->name }}<br>
            {{ $transfer->toBranch->address }}<br>
            Tanggal Kirim: {{ $transfer->transfer_date->format('d F Y') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th>Nama Obat / Sediaan</th>
                <th>No. Batch</th>
                <th>Tgl Expired</th>
                <th style="text-align: right;">Jumlah Kirim</th>
                <th>Satuan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transfer->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td><strong>{{ $item->product->name }}</strong> ({{ $item->product->code }})</td>
                    <td style="font-family: monospace;">{{ $item->batch->batch_number }}</td>
                    <td style="font-family: monospace;">{{ \Carbon\Carbon::parse($item->batch->expired_date)->format('d/m/Y') }}</td>
                    <td style="text-align: right; font-weight: bold; font-family: monospace;">{{ $item->quantity }}</td>
                    <td>{{ $item->product->baseUnit->code }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($transfer->notes)
        <div style="margin-bottom: 24px; font-size: 11px; background-color: #f8fafc; padding: 8px; border: 1px solid #e2e8f0; border-radius: 4px;">
            <strong>Catatan Pengiriman:</strong> {{ $transfer->notes }}
        </div>
    @endif

    <div class="signatures">
        <div class="sig-box">
            <div>Pengirim (Gudang/Kasir)</div>
            <div class="sig-space"></div>
            <div>( {{ $transfer->sender?->name ?? 'Petugas Pengirim' }} )</div>
        </div>
        <div class="sig-box">
            <div>Petugas Pengantar / Kurir</div>
            <div class="sig-space"></div>
            <div>( ..................................... )</div>
        </div>
        <div class="sig-box">
            <div>Penerima Cabang Tujuan</div>
            <div class="sig-space"></div>
            <div>( {{ $transfer->receiver?->name ?? '.....................................' }} )</div>
        </div>
    </div>
</body>
</html>
