    <!-- Keyboard Shortcuts Modal (F1) -->
    <template x-if="shortcutModal">
    <div class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-20 bg-slate-900/60 flex items-center justify-center">
        <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden transform transition-all"
            @click.away="shortcutModal = false">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Daftar Shortcut Keyboard</h3>
                    <p class="text-[11px] text-slate-500">Operasional kasir & apotek cepat tanpa mouse</p>
                </div>
                <button type="button" @click="shortcutModal = false" class="text-slate-400 hover:text-slate-700 text-lg font-bold">&times;</button>
            </div>

            <div class="p-5 space-y-3 text-xs">
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Buka Kasir Point of Sale (POS)</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">F2</kbd>
                </div> 
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Cari Cepat Semua Menu (Command Palette)</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">Ctrl + K</kbd>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Sembunyikan / Buka Sidebar Menu</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">Ctrl + B</kbd>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Fokus Input Jumlah Bayar (Di POS)</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">F4</kbd>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Selesaikan Transaksi & Cetak Struk (Di POS)</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">F9</kbd>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Tutup Modal / Reset Form</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">Esc</kbd>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-slate-50 border border-slate-200/80">
                    <span class="text-slate-700 font-medium">Bantuan Shortcut Ini</span>
                    <kbd class="font-mono text-[10px] px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-slate-800">F1</kbd>
                </div>
            </div>

            <div class="bg-slate-50 px-5 py-3 border-t border-slate-200 text-right">
                <button type="button" @click="shortcutModal = false" class="px-3.5 py-1.5 rounded bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 transition-colors">
                    Mengerti
                </button>
            </div>
        </div>
    </div>
    </template>
