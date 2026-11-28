    <!-- Command Palette Dialog (Ctrl + K) -->
    <template x-if="commandPalette">
    <div class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-20 bg-slate-900/60 flex items-start justify-center">
        <div class="bg-white rounded-xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden transform transition-all"
            @click.away="commandPalette = false">
            <div class="relative border-b border-slate-200">
                <svg class="pointer-events-none absolute left-4 top-3.5 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="text" x-ref="searchInput" x-model="searchQuery"
                    placeholder="Ketik untuk mencari menu sistem (POS, Resep, Batch, dsb)..."
                    class="h-11 w-full pl-11 pr-4 bg-transparent text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none">
            </div>

            <ul class="max-h-80 overflow-y-auto p-2 text-xs divide-y divide-slate-100">
                <template x-for="item in filteredMenus" :key="item.url">
                    <li>
                        <a :href="item.url" class="flex items-center justify-between p-2.5 rounded-lg hover:bg-slate-100 group transition-colors">
                            <div>
                                <div class="font-semibold text-slate-800 group-hover:text-slate-900" x-text="item.title"></div>
                                <div class="text-[10px] text-slate-400" x-text="item.group"></div>
                            </div>
                            <div class="flex items-center space-x-1.5">
                                <span x-show="item.hotkey" class="font-mono text-[9px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-700" x-text="item.hotkey"></span>
                                <span class="text-slate-400 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                            </div>
                        </a>
                    </li>
                </template>
                <li x-show="filteredMenus.length === 0" class="p-4 text-center text-slate-400">
                    Tidak ada menu yang sesuai dengan pencarian Anda.
                </li>
            </ul>

            <div class="bg-slate-50 px-4 py-2 border-t border-slate-200 flex items-center justify-between text-[10px] text-slate-500">
                <span>Tekan <kbd class="font-mono font-bold">Esc</kbd> untuk menutup</span>
                <span>Pencarian Cepat Navigasi ERP</span>
            </div>
        </div>
    </div>
    </template>
