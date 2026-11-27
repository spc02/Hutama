    <!-- Modal: Riwayat Beli Produk -->
    <div x-show="showHistoryModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.away="showHistoryModal = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-2xl w-full p-5 space-y-3 text-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h3 class="font-bold text-slate-900 text-sm">
                    Riwayat Beli: <span x-text="historyProductName"></span>
                </h3>
                <button type="button" @click="showHistoryModal = false" class="text-slate-400 hover:text-slate-700 font-bold text-base">&times;</button>
            </div>

            <div x-show="historyLoading" class="py-6 text-center text-slate-500">Memuat riwayat pembelian...</div>

            <div x-show="!historyLoading" class="overflow-x-auto max-h-80">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] text-slate-600">
                        <tr>
                            <th class="py-2 px-2">Tanggal</th>
                            <th class="py-2 px-2">No. Faktur</th>
                            <th class="py-2 px-2">Supplier</th>
                            <th class="py-2 px-2">Qty &amp; Satuan</th>
                            <th class="py-2 px-2 text-right">Harga Beli</th>
                            <th class="py-2 px-2 text-right">Diskon</th>
                            <th class="py-2 px-2 text-right">HPP Perolehan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="(row, idx) in historyRows" :key="idx">
                            <tr>
                                <td class="py-2 px-2 font-mono" x-text="row.invoice_date"></td>
                                <td class="py-2 px-2 font-mono" x-text="row.invoice_number"></td>
                                <td class="py-2 px-2" x-text="row.supplier_name"></td>
                                <td class="py-2 px-2" x-text="row.quantity + ' ' + row.unit_name"></td>
                                <td class="py-2 px-2 text-right font-mono">Rp <span x-text="formatRupiah(row.buy_price)"></span></td>
                                <td class="py-2 px-2 text-right font-mono" x-text="row.discount_percentage + '%'"></td>
                                <td class="py-2 px-2 text-right font-mono font-semibold text-emerald-700">Rp <span x-text="formatRupiah(row.hpp_acquisition)"></span></td>
                            </tr>
                        </template>
                        <tr x-show="historyRows.length === 0">
                            <td colspan="7" class="py-6 text-center text-slate-400 italic">Belum ada riwayat pembelian untuk produk ini.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
