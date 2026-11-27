@extends('layouts.app')

@section('title', 'Upload Ribuan Obat Sekaligus (Import CSV/Excel)')

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Upload Ribuan Obat Sekaligus (Bulk Import)</h1>
            <p class="text-xs text-slate-500">Impor master data obat beserta harga beli, harga jual, golongan BPOM, dan stok awal batch dalam 1 klik.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('products.import.template') }}" class="px-3 py-1.5 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">
                Download Template CSV
            </a>
            <a href="{{ route('products.index') }}" class="px-3 py-1.5 rounded border border-slate-300 bg-white text-slate-700 text-xs font-semibold">
                &larr; Kembali ke Katalog
            </a>
        </div>
    </div>

    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-xs text-blue-900 space-y-1">
        <div class="font-bold">Petunjuk Format Kolom CSV (Pemisah koma <code>,</code> atau titik koma <code>;</code> dari Excel):</div>
        <div class="font-mono text-[11px] bg-white px-2.5 py-1.5 rounded border border-blue-200 overflow-x-auto">
            code,barcode,name,generic_name,category_name,unit_code,drug_class,buy_price,sell_price,min_stock,rack_location,initial_batch,expired_date,initial_stock
        </div>
        <div class="text-[11px]">
            Jika kode obat (<code>code</code>) sudah ada, data master otomatis diperbarui. Jika <code>initial_stock &gt; 0</code>, stok langsung masuk ke cabang aktif saat ini.
        </div>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 p-5">
        <form action="{{ route('products.import.process') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Opsi 1: Unggah File CSV / TXT (Save As CSV dari Excel)</label>
                <input type="file" name="file" accept=".csv,.txt"
                    class="w-full px-3 py-2 rounded border border-slate-300 bg-slate-50">
            </div>

            <div class="border-t border-slate-200 pt-3">
                <label class="block font-semibold text-slate-700 mb-1">Opsi 2: Atau Tempel (Paste) Isi CSV Langsung di Sini</label>
                <textarea name="csv_text" rows="8" placeholder="code,barcode,name,generic_name,category_name,unit_code,drug_class,buy_price,sell_price,min_stock,rack_location,initial_batch,expired_date,initial_stock&#10;OBT-101,899111222333,Amoxicillin 500mg,Amoxicillin,Antibiotik,TAB,keras,600,1000,20,Rak B-1,AMX-01,2028-10-10,100"
                    class="w-full px-3 py-2 rounded border border-slate-300 font-mono text-[11px]">{{ old('csv_text') }}</textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('products.index') }}" class="px-4 py-2 rounded border border-slate-300 text-slate-700 font-semibold">Batal</a>
                <button type="submit" class="px-5 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white font-bold">
                    Proses Import Massal Sekarang
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
