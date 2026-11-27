@extends('layouts.app')

@section('title', 'Scan Faktur PBF Otomatis')

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Scan / Import Faktur PBF Otomatis</h1>
            <p class="text-xs text-slate-500">Ekstrak item obat, batch, expired date, qty, dan harga beli dari file faktur PBF atau teks hasil scan OCR lalu langsung isi Form Penerimaan.</p>
        </div>
        <a href="{{ route('purchasing.invoices.create') }}" class="px-3 py-1.5 rounded border border-slate-300 bg-white text-slate-700 text-xs font-semibold">
            &larr; Input Manual Faktur
        </a>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 p-5">
        <form action="{{ route('purchasing.invoices.scan.process') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Supplier PBF (Opsional)</label>
                    <select name="supplier_id" class="w-full px-3 py-2 rounded border border-slate-300 bg-white">
                        <option value="">-- Pilih Supplier Nanti --</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">No Faktur Asli PBF</label>
                    <input type="text" name="supplier_invoice_number" value="{{ old('supplier_invoice_number') }}" placeholder="Contoh: PBF-2026-8891"
                        class="w-full px-3 py-2 rounded border border-slate-300 font-mono">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Opsi 1: Unggah File Faktur Elektronik PBF (CSV / TXT)</label>
                <input type="file" name="faktur_file" accept=".csv,.txt" class="w-full px-3 py-2 rounded border border-slate-300 bg-slate-50">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block font-semibold text-slate-700">Opsi 2: Tempel Teks Hasil Scan Foto/PDF Faktur PBF</label>
                    <button type="button" onclick="fillSampleFaktur()" class="text-[11px] text-blue-600 font-semibold hover:underline">
                        Isi Contoh Hasil Scan
                    </button>
                </div>
                <p class="text-[11px] text-slate-500 mb-1.5">Format per baris (pemisah <code>|</code>, <code>;</code>, atau <code>,</code>): <code>Nama atau Kode Obat | No Batch | Expired (YYYY-MM-DD) | Qty | Harga Beli</code></p>
                <textarea name="faktur_text" id="fakturTextInput" rows="7"
                    placeholder="Paracetamol 500mg | BTH-901 | 2028-05-20 | 50 | 4500&#10;Amoxicillin 500mg | AMX-221 | 2027-11-30 | 30 | 6200"
                    class="w-full px-3 py-2 rounded border border-slate-300 font-mono text-[11px]">{{ old('faktur_text') }}</textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('purchasing.invoices') }}" class="px-4 py-2 rounded border border-slate-300 text-slate-700 font-semibold">Batal</a>
                <button type="submit" class="px-5 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white font-bold">
                    Scan &amp; Isi Form Faktur Otomatis &rarr;
                </button>
            </div>
        </form>
    </div>
</div>
<script>
    function fillSampleFaktur() {
        @php $sampleProd = $products->first(); @endphp
        @if($sampleProd)
            document.getElementById('fakturTextInput').value = "{{ $sampleProd->code }} | SCAN-{{ date('ym') }} | {{ date('Y-m-d', strtotime('+18 months')) }} | 25 | {{ (int) $sampleProd->buy_price }}";
        @endif
    }
</script>
@endsection
