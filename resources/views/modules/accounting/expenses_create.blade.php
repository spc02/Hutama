@extends('layouts.app')

@section('title', 'Catat Biaya Operasional Baru')

@section('content')
<div class="max-w-xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Catat Biaya Operasional Baru</h1>
            <p class="text-xs text-slate-500">Otomatis memposting jurnal Debit Beban &amp; Kredit Kas/Bank.</p>
        </div>
        <a href="{{ route('accounting.expenses') }}" class="px-3 py-1.5 rounded border border-slate-300 bg-white text-xs font-semibold text-slate-700">&larr; Kembali</a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 p-5">
        <form action="{{ route('accounting.expenses.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tanggal Pengeluaran *</label>
                    <input type="date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}" required class="w-full px-3 py-2 rounded border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Sumber Dana *</label>
                    <select name="payment_source" class="w-full px-3 py-2 rounded border border-slate-300 bg-white">
                        <option value="1-1001">Kas di Kasir (1-1001)</option>
                        <option value="1-1002">Kas di Bank (1-1002)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Akun Biaya / Beban *</label>
                <select name="expense_account_code" required class="w-full px-3 py-2 rounded border border-slate-300 bg-white">
                    @foreach($expenseAccounts as $acc)
                        <option value="{{ $acc->code }}">{{ $acc->code }} - {{ $acc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Sumber / Channel Pembelian (Opsional)</label>
                <select name="channel" class="w-full px-3 py-2 rounded border border-slate-300 bg-white">
                    <option value="">Operasional Apotek (Umum)</option>
                    <option value="Shopee" {{ old('channel') === 'Shopee' ? 'selected' : '' }}>Shopee (Belanja Online)</option>
                    <option value="Tokopedia" {{ old('channel') === 'Tokopedia' ? 'selected' : '' }}>Tokopedia (Belanja Online)</option>
                    <option value="Online Shop" {{ old('channel') === 'Online Shop' ? 'selected' : '' }}>Online Shop Lainnya</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nominal Biaya (Rp) *</label>
                <input type="number" name="amount" value="{{ old('amount') }}" min="1" required class="w-full px-3 py-2 rounded border border-slate-300 font-mono font-bold">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Keterangan Pengeluaran *</label>
                <input type="text" name="description" value="{{ old('description') }}" required placeholder="Contoh: Tagihan listrik PLN & internet bulan ini..."
                    class="w-full px-3 py-2 rounded border border-slate-300">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('accounting.expenses') }}" class="px-4 py-2 rounded border border-slate-300 text-slate-700 font-semibold">Batal</a>
                <button type="submit" class="px-5 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white font-bold">Simpan &amp; Posting Jurnal</button>
            </div>
        </form>
    </div>
</div>
@endsection
