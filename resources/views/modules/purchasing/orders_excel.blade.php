<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 11pt; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #334155; padding: 6px 8px; }
        th { background-color: #e2e8f0; font-weight: bold; text-align: left; }
        .num { text-align: right; }
        .center { text-align: center; }
        .title { font-size: 14pt; font-weight: bold; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td colspan="5" class="title">{{ $branch?->name ?? 'Apotek Hutama' }} — SURAT PESANAN (PO)</td>
        </tr>
        <tr>
            <td colspan="5">{{ $branch?->address ?? '-' }} | Telp: {{ $branch?->phone ?? '-' }} | SIA: {{ $branch?->sia_number ?? '-' }}</td>
        </tr>
        <tr><td colspan="5"></td></tr>
        <tr>
            <td><strong>No. Surat Pesanan</strong></td>
            <td>{{ $order->po_number }}</td>
            <td><strong>Supplier / PBF</strong></td>
            <td colspan="2">{{ $order->supplier?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Tanggal Pesan</strong></td>
            <td>{{ $order->order_date?->format('d/m/Y') }}</td>
            <td><strong>Alamat Supplier</strong></td>
            <td colspan="2">{{ $order->supplier?->address ?? '-' }}</td>
        </tr>
        <tr>
            <td><strong>Target Kirim</strong></td>
            <td>{{ $order->expected_delivery_date?->format('d/m/Y') ?? '-' }}</td>
            <td><strong>Telepon / Sales</strong></td>
            <td colspan="2">{{ $order->supplier?->phone ?? '-' }} {{ $order->supplier?->contact_person ? ' / ' . $order->supplier->contact_person : '' }}</td>
        </tr>
        <tr><td colspan="5"></td></tr>
        <thead>
            <tr>
                <th class="center">No</th>
                <th>Kode / SKU</th>
                <th>Nama Produk / Obat</th>
                <th class="center">Satuan</th>
                <th class="num">Qty Pesan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $idx => $item)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td>{{ $item->product?->code ?? '-' }}</td>
                    <td>{{ $item->product?->name ?? '-' }}</td>
                    <td class="center">{{ $item->unit?->name ?? $item->product?->baseUnit?->name ?? 'Pcs' }}</td>
                    <td class="num">{{ (float) $item->quantity_ordered }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4" class="num">TOTAL KUANTITAS PESANAN</th>
                <th class="num">{{ (float) $order->items->sum('quantity_ordered') }}</th>
            </tr>
            @if($order->notes)
                <tr>
                    <td><strong>Catatan</strong></td>
                    <td colspan="4">{{ $order->notes }}</td>
                </tr>
            @endif
        </tfoot>
    </table>
</body>
</html>
