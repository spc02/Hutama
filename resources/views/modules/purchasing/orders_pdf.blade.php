<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Pesanan {{ $order->po_number }}</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.45;
            padding: 24px;
            max-width: 820px;
            margin: 0 auto;
            background: #f8fafc;
        }
        .page {
            background: #ffffff;
            padding: 28px 32px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
        }
        .no-print {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            gap: 8px;
        }
        .btn {
            padding: 8px 14px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-primary {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }
        .btn-excel {
            background: #047857;
            color: #ffffff;
            border-color: #047857;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .apotek-name {
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
        }
        .doc-title {
            text-align: right;
        }
        .doc-title h1 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.5px;
        }
        .doc-title .po-no {
            font-family: ui-monospace, Menlo, Consolas, monospace;
            font-size: 12px;
            font-weight: 700;
            color: #0369a1;
            margin-top: 2px;
        }
        .meta-grid {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 16px;
        }
        .meta-box {
            flex: 1;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 10px 12px;
            background: #f8fafc;
        }
        .meta-box h3 {
            margin: 0 0 6px 0;
            font-size: 10px;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.4px;
        }
        .meta-row {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 3px;
        }
        .meta-row span:first-child {
            color: #64748b;
        }
        .meta-row span:last-child {
            font-weight: 600;
            text-align: right;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 7px 9px;
        }
        th {
            background: #f1f5f9;
            font-size: 10px;
            text-transform: uppercase;
            color: #475569;
            text-align: left;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: ui-monospace, Menlo, Consolas, monospace; }
        .bold { font-weight: 700; }
        .notes-box {
            border: 1px dashed #cbd5e1;
            background: #f8fafc;
            padding: 8px 12px;
            border-radius: 4px;
            margin-bottom: 24px;
        }
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 28px;
            gap: 24px;
        }
        .sig-col {
            width: 220px;
            text-align: center;
        }
        .sig-space {
            height: 64px;
        }
        .sig-line {
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-weight: 700;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .page {
                border: none;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="{{ route('purchasing.orders') }}" class="btn">&larr; Kembali ke Daftar PO</a>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('purchasing.orders.excel', $order) }}" class="btn btn-excel">Download Excel (.xls)</a>
            <button type="button" onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="page">
        <div class="header">
            <div>
                <div class="apotek-name">{{ $branch?->name ?? 'Apotek Hutama' }}</div>
                <div>{{ $branch?->address ?? '-' }}</div>
                <div>Telp: {{ $branch?->phone ?? '-' }} &bull; SIA: {{ $branch?->sia_number ?? '-' }}</div>
            </div>
            <div class="doc-title">
                <h1>SURAT PESANAN (PO)</h1>
                <div class="po-no">{{ $order->po_number }}</div>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-box">
                <h3>Kepada Yth. Supplier / PBF</h3>
                <div class="bold" style="font-size: 12px; margin-bottom: 4px;">{{ $order->supplier?->name ?? '-' }}</div>
                @if($order->supplier?->address)
                    <div>{{ $order->supplier->address }}</div>
                @endif
                @if($order->supplier?->phone)
                    <div>Telp: {{ $order->supplier->phone }}</div>
                @endif
                @if($order->supplier?->contact_person)
                    <div>UP / Sales: {{ $order->supplier->contact_person }}</div>
                @endif
            </div>
            <div class="meta-box">
                <h3>Informasi Pesanan</h3>
                <div class="meta-row">
                    <span>No. Surat Pesanan</span>
                    <span class="mono">{{ $order->po_number }}</span>
                </div>
                <div class="meta-row">
                    <span>Tanggal Pesan</span>
                    <span class="mono">{{ $order->order_date?->format('d/m/Y') }}</span>
                </div>
                <div class="meta-row">
                    <span>Target Kirim</span>
                    <span class="mono">{{ $order->expected_delivery_date?->format('d/m/Y') ?? '-' }}</span>
                </div>
                <div class="meta-row">
                    <span>Dibuat Oleh</span>
                    <span>{{ $order->user?->name ?? '-' }}</span>
                </div>
            </div>
        </div>

        <p style="margin: 0 0 10px 0;">Dengan hormat, mohon dikirimkan produk farmasi / perbekalan kesehatan sesuai rincian berikut:</p>

        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 32px;">No</th>
                    <th style="width: 90px;">Kode / SKU</th>
                    <th>Nama Produk / Obat</th>
                    <th class="text-center" style="width: 75px;">Satuan</th>
                    <th class="text-right" style="width: 65px;">Qty</th>
                    <th class="text-right" style="width: 110px;">Estimasi Harga</th>
                    <th class="text-right" style="width: 120px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $idx => $item)
                    <tr>
                        <td class="text-center mono">{{ $idx + 1 }}</td>
                        <td class="mono">{{ $item->product?->code ?? '-' }}</td>
                        <td class="bold">{{ $item->product?->name ?? '-' }}</td>
                        <td class="text-center">{{ $item->unit?->name ?? $item->product?->baseUnit?->name ?? 'Pcs' }}</td>
                        <td class="text-right mono">{{ number_format((float) $item->quantity_ordered, 0, ',', '.') }}</td>
                        <td class="text-right mono">Rp {{ number_format((float) $item->buy_price, 0, ',', '.') }}</td>
                        <td class="text-right mono bold">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-right" style="font-size: 11px;">TOTAL ESTIMASI PESANAN</th>
                    <th class="text-right mono" style="font-size: 12px; color: #0f172a;">Rp {{ number_format((float) $order->grand_total, 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        </table>

        @if($order->notes)
            <div class="notes-box">
                <strong>Catatan Pesanan:</strong> {{ $order->notes }}
            </div>
        @endif

        <div class="signatures">
            <div class="sig-col">
                <div>Menyetujui / PBF,</div>
                <div class="sig-space"></div>
                <div class="sig-line">( ............................................ )</div>
            </div>
            <div class="sig-col">
                <div>Pemesan / Apoteker Penanggung Jawab,</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $order->user?->name ?? 'Apoteker Penanggung Jawab' }}</div>
            </div>
        </div>
    </div>
</body>
</html>
