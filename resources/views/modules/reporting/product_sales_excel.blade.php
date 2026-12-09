@php
    $hideCost = (bool) ($isCostLocked ?? false);
@endphp
<table border="1">
    <thead>
        <tr>
            <th colspan="{{ $hideCost ? 11 : 13 }}">Laporan Penjualan per Produk - {{ $branch?->name ?? 'Apotek Hutama' }} ({{ $startDate }} s/d {{ $endDate }})</th>
        </tr>
        <tr>
            <th>NO.</th>
            <th>PRODUK</th>
            <th>SKU</th>
            <th>SALES / KARYAWAN</th>
            <th>FREK. PENJUALAN</th>
            <th>QTY TERJUAL</th>
            <th>TOTAL PENJUALAN</th>
            <th>QTY RETUR</th>
            <th>NILAI RETUR</th>
            <th>PENJUALAN BERSIH</th>
            @if(! $hideCost)
                <th>HARGA POKOK</th>
                <th>KEUNTUNGAN</th>
            @endif
            <th>SISA STOK</th>
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $idx => $row)
            <tr>
                <td>{{ $idx + 1 }}</td>
                <td>{{ $row->name }}</td>
                <td>{{ $row->code }}</td>
                <td>{{ $row->staff_names ?? '-' }}</td>
                <td>{{ $row->freq_sales }}x</td>
                <td>{{ $row->qty_sold }} {{ $row->unit_name }}</td>
                <td>{{ $row->gross_sales }}</td>
                <td>{{ $row->qty_return > 0 ? $row->qty_return . ' ' . $row->unit_name : '-' }}</td>
                <td>{{ $row->return_amount > 0 ? -$row->return_amount : 0 }}</td>
                <td>{{ $row->net_sales }}</td>
                @if(! $hideCost)
                    <td>{{ $row->net_cost }}</td>
                    <td>{{ $row->profit }}</td>
                @endif
                <td>{{ $row->remaining_stock }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
