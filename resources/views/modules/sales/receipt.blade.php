<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran - {{ $sale->invoice_number }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; padding: 0; background: #fff; }
            .receipt-box { border: none !important; box-shadow: none !important; width: 100% !important; max-width: 100% !important; }
        }
        @page {
            margin: 0;
            size: auto;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 font-mono text-[12px] p-4 flex flex-col items-center">

    <!-- Action Bar -->
    @if(!request()->boolean('embed'))
    <div class="no-print w-full max-w-[340px] mb-3 flex items-center justify-between">
        <a href="{{ route('sales.pos') }}" class="text-xs text-slate-600 hover:text-slate-900">&larr; Kembali ke POS</a>
        <div class="flex gap-2">
            <a href="{{ route('sales.etiket', $sale->id) }}" target="_blank" class="px-2.5 py-1.5 bg-blue-700 text-white rounded text-xs font-bold hover:bg-blue-800 shadow-sm flex items-center">
                Cetak Etiket
            </a>
            <button onclick="window.print()" class="px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-bold hover:bg-slate-800 shadow-sm">
                Cetak Struk
            </button>
        </div>
    </div>
    @endif

    <!-- 58mm / 80mm Thermal Receipt Canvas -->
    <div class="receipt-box w-full max-w-[340px] bg-white border border-slate-300 p-4 shadow-sm space-y-3">
        
        <!-- Header Apotek -->
        <div class="text-center space-y-0.5 border-b border-dashed border-slate-300 pb-2">
            <h1 class="text-sm font-bold tracking-tight text-slate-900 uppercase">{{ $tenant->name ?? 'APOTEK HUTAMA' }}</h1>
            <div class="text-[11px] text-slate-600 font-sans">{{ $sale->branch?->name ?? 'Cabang Utama' }}</div>
            <div class="text-[10px] text-slate-500 font-sans leading-tight">{{ $sale->branch?->address ?? 'Jl. Raya No. 123' }}</div>
            <div class="text-[10px] text-slate-500 font-sans">Telp: {{ $sale->branch?->phone ?? '-' }}</div>
            @if($sale->branch?->sia_number)
                <div class="text-[9px] text-slate-400">SIA: {{ $sale->branch->sia_number }}</div>
            @endif
            @if($pharmacist)
                <div class="text-[9px] text-slate-500 font-sans">APJ: {{ $pharmacist->name }} (SIPA: {{ $pharmacist->sipa_number }})</div>
            @endif
            @if(!empty($receiptHeader))
                <div class="text-[10px] text-slate-700 font-sans font-semibold pt-0.5">{{ $receiptHeader }}</div>
            @endif
        </div>

        <!-- Meta Transaksi -->
        <div class="text-[10px] space-y-0.5 text-slate-600 border-b border-dashed border-slate-300 pb-2">
            <div class="flex justify-between">
                <span>No. Faktur:</span>
                <span class="font-bold text-slate-900">{{ $sale->invoice_number }}</span>
            </div>
            <div class="flex justify-between">
                <span>Waktu:</span>
                <span>{{ $sale->sale_date->format('d/m/Y H:i') }}</span>
            </div>
            <div class="flex justify-between">
                <span>Kasir:</span>
                <span>{{ $sale->cashier?->name ?? 'Kasir' }}</span>
            </div>
            <div class="flex justify-between">
                <span>Pelanggan:</span>
                <span>{{ $sale->customer?->name ?? 'Umum (Non-Member)' }}</span>
            </div>
            @if($sale->prescription)
                <div class="flex justify-between border-t border-dotted border-slate-200 pt-1 mt-1 font-semibold text-slate-800">
                    <span>Resep Dokter:</span>
                    <span>{{ $sale->prescription->doctor?->name ?? 'dr. Spesialis' }}</span>
                </div>
            @endif
        </div>

        <!-- Rincian Item Obat -->
        <div class="space-y-1.5 border-b border-dashed border-slate-300 pb-2">
            @foreach($sale->items as $item)
                <div>
                    <div class="font-semibold text-slate-800 leading-tight">{{ $item->product->name }}</div>
                    <div class="flex justify-between text-[11px] text-slate-600">
                        <span>{{ number_format($item->quantity, 0) }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                        <span class="font-bold text-slate-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Total & Pembayaran -->
        @php
            $itemsSum = (float) $sale->items->sum('subtotal');
            $extraFeeOnReceipt = max(0.0, round((float) $sale->subtotal - $itemsSum, 2));
        @endphp
        <div class="text-xs space-y-1">
            <div class="flex justify-between text-slate-600">
                <span>Subtotal Obat:</span>
                <span>Rp {{ number_format($itemsSum, 0, ',', '.') }}</span>
            </div>
            @if($extraFeeOnReceipt > 0)
                <div class="flex justify-between text-slate-600">
                    <span>Jasa Farmasi / Tambahan:</span>
                    <span>Rp {{ number_format($extraFeeOnReceipt, 0, ',', '.') }}</span>
                </div>
            @endif
            @if($sale->discount_amount > 0)
                <div class="flex justify-between text-slate-600">
                    <span>Diskon:</span>
                    <span>-Rp {{ number_format($sale->discount_amount, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="flex justify-between font-bold text-slate-900 text-[13px] border-t border-slate-300 pt-1">
                <span>TOTAL:</span>
                <span>Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between text-slate-700 pt-0.5">
                <span>Bayar ({{ strtoupper($sale->payment_method) }}):</span>
                <span>Rp {{ number_format($sale->amount_paid, 0, ',', '.') }}</span>
            </div>
            @if($sale->payment_method === 'split' && !empty($sale->payment_details))
                @foreach($sale->payment_details as $pd)
                    <div class="flex justify-between text-[10px] text-slate-500 pl-2">
                        <span>- {{ strtoupper($pd['method'] ?? '-') }}</span>
                        <span>Rp {{ number_format($pd['amount'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            @endif
            @if(($sale->balance_due ?? 0) > 0)
                <div class="flex justify-between font-bold text-rose-700">
                    <span>Sisa Piutang (Tempo {{ $sale->due_date?->format('d/m/Y') }}):</span>
                    <span>Rp {{ number_format($sale->balance_due, 0, ',', '.') }}</span>
                </div>
            @else
                <div class="flex justify-between font-bold text-slate-900">
                    <span>Kembalian:</span>
                    <span>Rp {{ number_format($sale->change_due ?? 0, 0, ',', '.') }}</span>
                </div>
            @endif
        </div>

        <!-- Footer Kefarmasian -->
        <div class="text-center border-t border-dashed border-slate-300 pt-3 space-y-1 text-[10px] text-slate-500 font-sans">
            <div class="font-semibold text-slate-700">{{ $receiptFooter ?: 'Terima kasih atas kepercayaan Anda' }}</div>
            <div>Simpan obat di tempat sejuk, kering, &amp; terhindar dari sinar matahari langsung.</div>
        </div>
    </div>

</body>
</html>
