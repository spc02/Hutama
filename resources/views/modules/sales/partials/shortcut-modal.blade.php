<!-- Modal Panduan Pintasan (F1) -->
<div id="modalShortcutGuide" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl border border-slate-200 space-y-4 text-xs">
        <div class="flex items-center justify-between border-b pb-2">
            <h4 class="font-extrabold text-sm text-slate-900">Daftar Pintasan Keyboard POS</h4>
            <button type="button" onclick="closeShortcutGuide()" class="text-slate-400 hover:text-slate-600 text-lg font-bold">&times;</button>
        </div>
        <div class="space-y-2">
            <div class="flex justify-between items-center py-1 border-b border-slate-100">
                <span class="text-slate-600">Pencarian Obat / Barcode</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">F2</kbd>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-100">
                <span class="text-slate-600">Pilih Pelanggan</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">F4</kbd>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-100">
                <span class="text-slate-600">Tunda Transaksi (Hold)</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">F6</kbd>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-100">
                <span class="text-slate-600">Daftar Antrian Tertunda</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">F8</kbd>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-slate-100">
                <span class="text-slate-600">Buka Menu Bayar</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">F9</kbd>
            </div>
            <div class="flex justify-between items-center py-1">
                <span class="text-slate-600">Batal / Reset / Tutup Modal</span>
                <kbd class="px-2 py-0.5 rounded bg-slate-100 border font-mono font-bold">Esc</kbd>
            </div>
        </div>
        <button type="button" onclick="closeShortcutGuide()" class="w-full py-2 bg-slate-900 text-white font-bold rounded-xl text-xs">
            Tutup
        </button>
    </div>
</div>
