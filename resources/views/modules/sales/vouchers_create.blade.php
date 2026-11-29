@extends('layouts.app')

@section('title', 'Buat Voucher Promo Baru')

@section('content')
<div class="max-w-xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Buat Voucher Promo Baru</h1>
            <p class="text-xs text-slate-500">Voucher otomatis aktif dan bisa langsung diklaim di Kasir POS.</p>
        </div>
        <a href="{{ route('marketing.vouchers') }}" class="px-3 py-1.5 rounded border border-slate-300 bg-white text-xs font-semibold text-slate-700">&larr; Kembali</a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 p-5">
        <form action="{{ route('marketing.vouchers.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kode Voucher <span class="text-rose-600">*</span></label>
                    <input type="text" name="code" value="{{ old('code', $prefill['code'] ?? '') }}" required placeholder="HUTAMA10" class="w-full px-3 py-2 rounded border border-slate-300 uppercase font-mono font-bold">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Promo <span class="text-rose-600">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $prefill['name'] ?? '') }}" required placeholder="Diskon Akhir Bulan 10%" class="w-full px-3 py-2 rounded border border-slate-300">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Tipe Diskon</label>
                    @php $selDiscType = old('discount_type', $prefill['discount_type'] ?? 'percent'); @endphp
                    <select name="discount_type" class="w-full px-3 py-2 rounded border border-slate-300 bg-white">
                        <option value="percent" @selected($selDiscType === 'percent')>Persentase (%)</option>
                        <option value="fixed" @selected($selDiscType === 'fixed')>Nominal Tetap (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nilai Diskon <span class="text-rose-600">*</span></label>
                    <input type="number" name="discount_value" value="{{ old('discount_value', $prefill['discount_value'] ?? 10) }}" min="0.01" step="0.01" required class="w-full px-3 py-2 rounded border border-slate-300 font-mono">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Min Belanja (Rp)</label>
                    <input type="number" name="min_purchase" value="{{ old('min_purchase', 0) }}" min="0" class="w-full px-3 py-2 rounded border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kuota Pakai (Kosong = Tak Terbatas)</label>
                    <input type="number" name="max_usage" value="{{ old('max_usage') }}" min="1" placeholder="Tak terbatas" class="w-full px-3 py-2 rounded border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Berlaku Sampai</label>
                    <input type="date" name="valid_until" value="{{ old('valid_until', $prefill['valid_until'] ?? '') }}" class="w-full px-3 py-2 rounded border border-slate-300">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('marketing.vouchers') }}" class="px-4 py-2 rounded border border-slate-300 text-slate-700 font-semibold">Batal</a>
                <button type="submit" class="px-5 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white font-bold">Simpan Voucher</button>
            </div>
        </form>
    </div>
</div>
@endsection
