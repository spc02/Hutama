@extends('layouts.app')

@section('title', 'Tambah Catatan Obat Kosong')

@section('content')
<div class="max-w-2xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Catat Obat Kosong / Dicari Pasien</h1>
            <p class="text-xs text-slate-500">Input langsung kebutuhan obat yang tidak tersedia saat pasien bertanya di kasir.</p>
        </div>
        <a href="{{ route('sales.missed') }}" class="px-3 py-1.5 rounded border border-slate-300 bg-white text-xs font-semibold text-slate-700">
            &larr; Kembali
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 p-5">
        <form action="{{ route('sales.missed.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Cocokkan dengan Master Obat (Opsional jika obat baru)</label>
                <select name="product_id" id="missedProductSelect" onchange="syncProductMeta()" class="w-full px-3 py-2 rounded border border-slate-300 bg-white">
                    <option value="">-- Obat Belum Ada di Master / Tulis Manual --</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ $p->sell_price }}">{{ $p->code }} - {{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Nama Obat / Alkes yang Dicari <span class="text-rose-600">*</span></label>
                <input type="text" name="requested_name" id="missedRequestedName" value="{{ old('requested_name', $prefillName) }}" required
                    placeholder="Contoh: Neurobion Forte Tab / Insulin Novorapid..."
                    class="w-full px-3 py-2 rounded border border-slate-300">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Qty Permintaan <span class="text-rose-600">*</span></label>
                    <input type="number" name="qty_requested" value="{{ old('qty_requested', 1) }}" min="0.01" step="0.01" required
                        class="w-full px-3 py-2 rounded border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Satuan</label>
                    <input type="text" name="unit_name" value="{{ old('unit_name', 'Strip') }}" placeholder="Strip / Box / Botol"
                        class="w-full px-3 py-2 rounded border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Estimasi Nilai (Rp)</label>
                    <input type="number" name="estimated_lost_value" id="missedEstimatedValue" value="{{ old('estimated_lost_value', 0) }}" min="0"
                        class="w-full px-3 py-2 rounded border border-slate-300 font-mono">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">No HP / WA Pasien (untuk dikabari saat restok)</label>
                <input type="text" name="patient_contact" value="{{ old('patient_contact') }}" placeholder="08..."
                    class="w-full px-3 py-2 rounded border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Catatan Tambahan</label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 rounded border border-slate-300" placeholder="Contoh: Pasien minta merk paten...">{{ old('notes') }}</textarea>
            </div>
            <div class="pt-1">
                <label class="inline-flex items-center space-x-2 cursor-pointer">
                    <input type="checkbox" name="send_to_defecta" value="1" checked class="rounded border-slate-300 text-slate-900">
                    <span class="font-semibold text-slate-700">Langsung masukkan ke Daftar Defecta (jika cocok dengan Master Obat)</span>
                </label>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('sales.missed') }}" class="px-4 py-2 rounded border border-slate-300 text-slate-700 font-semibold">Batal</a>
                <button type="submit" class="px-5 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white font-bold">Simpan Catatan</button>
            </div>
        </form>
    </div>
</div>
<script>
    function syncProductMeta() {
        const sel = document.getElementById('missedProductSelect');
        const opt = sel.options[sel.selectedIndex];
        if (opt && opt.value) {
            const nameInput = document.getElementById('missedRequestedName');
            if (!nameInput.value.trim()) nameInput.value = opt.dataset.name;
            document.getElementById('missedEstimatedValue').value = Math.round(parseFloat(opt.dataset.price || 0));
        }
    }
</script>
@endsection
