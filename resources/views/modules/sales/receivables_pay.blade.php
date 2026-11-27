@extends('layouts.app')

@section('title', 'Pembayaran Piutang - ' . $sale->invoice_number)

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Pelunasan Piutang: {{ $sale->invoice_number }}</h1>
            <p class="text-xs text-slate-500">Pelanggan: <strong>{{ $sale->customer?->name ?? 'Umum' }}</strong> • Jatuh Tempo: {{ $sale->due_date?->format('d M Y') ?? '-' }}</p>
        </div>
        <a href="{{ route('sales.receivables') }}" class="px-3 py-1.5 rounded border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
            &larr; Kembali ke Piutang
        </a>
    </div>

    <div class="grid grid-cols-3 gap-3 text-xs">
        <div class="bg-white p-3.5 rounded-lg border border-slate-200">
            <div class="text-slate-500">Total Tagihan</div>
            <div class="font-mono font-bold text-base text-slate-900">Rp {{ number_format($sale->grand_total, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-3.5 rounded-lg border border-slate-200">
            <div class="text-slate-500">Sudah Dibayar</div>
            <div class="font-mono font-bold text-base text-emerald-700">Rp {{ number_format($sale->amount_paid, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-3.5 rounded-lg border border-slate-200">
            <div class="text-slate-500">Sisa Piutang</div>
            <div class="font-mono font-bold text-base text-rose-700">Rp {{ number_format($sale->balance_due, 0, ',', '.') }}</div>
        </div>
    </div>

    @if($sale->balance_due > 0)
        <div class="bg-white rounded-lg border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Form Catat Pembayaran / Cicilan</h2>
            <form action="{{ route('sales.receivables.pay', $sale->id) }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Bayar <span class="text-rose-600">*</span></label>
                        <input type="date" name="payment_date" value="{{ old('payment_date', now()->toDateString()) }}" required
                            class="w-full px-3 py-2 rounded border border-slate-300">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Metode Pembayaran <span class="text-rose-600">*</span></label>
                        <select name="payment_method" required class="w-full px-3 py-2 rounded border border-slate-300 bg-white">
                            <option value="cash">Tunai (Kas Kasir)</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                            <option value="debit">Kartu Debit</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nominal Bayar (Rp) <span class="text-rose-600">*</span></label>
                        <input type="number" name="amount" value="{{ old('amount', (int) $sale->balance_due) }}" min="1" max="{{ (int) $sale->balance_due }}" step="1" required
                            class="w-full px-3 py-2 rounded border border-slate-300 font-mono font-bold">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Catatan</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Pelunasan transfer BCA..."
                        class="w-full px-3 py-2 rounded border border-slate-300">
                </div>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="px-5 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white font-bold">
                        Simpan Pelunasan & Posting Jurnal
                    </button>
                </div>
            </form>
        </div>
    @else
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg p-3 text-xs font-semibold">
            Faktur ini sudah LUNAS sepenuhnya.
        </div>
    @endif

    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 font-bold text-xs text-slate-800">
            Riwayat Pembayaran Piutang
        </div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-[11px] uppercase">
                <tr>
                    <th class="px-4 py-2">No Pembayaran</th>
                    <th class="px-4 py-2">Tanggal</th>
                    <th class="px-4 py-2">Metode</th>
                    <th class="px-4 py-2">Petugas</th>
                    <th class="px-4 py-2">Catatan</th>
                    <th class="px-4 py-2 text-right">Nominal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($sale->receivablePayments as $pay)
                    <tr>
                        <td class="px-4 py-2 font-mono font-semibold">#PYR-{{ $pay->id }}</td>
                        <td class="px-4 py-2 font-mono">{{ $pay->payment_date?->format('d/m/Y') }}</td>
                        <td class="px-4 py-2 uppercase">{{ $pay->payment_method }}</td>
                        <td class="px-4 py-2">{{ $pay->user?->name ?? '-' }}</td>
                        <td class="px-4 py-2 text-slate-500">{{ $pay->notes ?? '-' }}</td>
                        <td class="px-4 py-2 text-right font-mono font-bold text-emerald-700">Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-slate-400">Belum ada pembayaran tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
