@extends('layouts.app')

@section('title', 'Pembayaran Hutang Supplier')

@section('content')
<div class="max-w-xl space-y-4">
    <div class="space-y-1">
        <a href="{{ route('purchasing.payables') }}" class="inline-block text-xs font-medium text-slate-500 hover:text-slate-900 transition">
            &larr; Kembali ke Buku Hutang Dagang
        </a>
        <h1 class="text-lg font-bold text-slate-900">Pembayaran Hutang Supplier (Disbursement)</h1>
        <p class="text-xs text-slate-500">Faktur <span class="font-mono font-bold text-slate-800">{{ $invoice->invoice_number }}</span> &bull; {{ $invoice->supplier?->name ?? '-' }}</p>
    </div>

    <form action="{{ route('purchasing.payables.pay', $invoice) }}" method="POST" class="bg-white rounded-lg border border-slate-200 p-5 space-y-4 text-xs shadow-xs">
        @csrf
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Nominal Yang Dibayarkan (Rp) <span class="text-rose-500">*</span></label>
            <input type="number" step="1" min="1" max="{{ (float) $invoice->balance_due }}" name="amount" value="{{ (float) $invoice->balance_due }}" required class="w-full px-3 py-2 border border-slate-300 rounded-md font-mono font-bold text-slate-900 focus:ring-1 focus:ring-slate-900 focus:outline-none">
            <div class="text-[11px] text-slate-500 mt-1">Sisa saldo hutang: <span class="font-mono font-bold text-rose-700">Rp {{ number_format($invoice->balance_due, 0, ',', '.') }}</span></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Tanggal Bayar <span class="text-rose-500">*</span></label>
                <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 border border-slate-300 rounded-md font-mono focus:ring-1 focus:ring-slate-900 focus:outline-none">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Sumber Dana Kas/Bank <span class="text-rose-500">*</span></label>
                <select name="payment_method" required class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none bg-white">
                    <option value="bank">Transfer Bank (BCA)</option>
                    <option value="cash">Kas Tunai Toko</option>
                </select>
            </div>
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Catatan / No. Referensi Transfer</label>
            <input type="text" name="notes" placeholder="Ref transfer m-Banking / bukti potong..." class="w-full px-3 py-2 border border-slate-300 rounded-md focus:ring-1 focus:ring-slate-900 focus:outline-none">
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
            <a href="{{ route('purchasing.payables') }}" class="px-4 py-2 border border-slate-300 text-slate-700 rounded-md hover:bg-slate-50 font-medium">Batal</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800">Posting Pembayaran</button>
        </div>
    </form>
</div>
@endsection
