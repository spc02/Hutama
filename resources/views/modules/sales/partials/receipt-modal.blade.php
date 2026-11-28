<!-- Modal Dialog Struk Berhasil -->
<div id="modalReceiptSuccess" class="pos-modal-backdrop fixed inset-0 z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">
        <div class="bg-emerald-600 text-white px-5 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold" style="background:rgba(255,255,255,0.2);">✓</div>
                <div>
                    <h3 class="font-bold text-sm leading-tight">Transaksi Sukses!</h3>
                    <p class="text-[11px] text-emerald-100 font-mono" id="receiptModalInvoice">INV-...</p>
                </div>
            </div>
            <button type="button" onclick="closeReceiptModal()" class="pos-close-white text-xl font-bold leading-none px-1 cursor-pointer">&times;</button>
        </div>

        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 grid grid-cols-3 gap-2 text-center text-xs">
            <div>
                <div class="text-[10px] text-slate-500 uppercase font-semibold">Total Tagihan</div>
                <div class="font-mono font-bold text-slate-800" id="receiptModalTotal">Rp 0</div>
            </div>
            <div>
                <div class="text-[10px] text-slate-500 uppercase font-semibold">Dibayar</div>
                <div class="font-mono font-bold text-slate-800" id="receiptModalPaid">Rp 0</div>
            </div>
            <div class="bg-emerald-50 rounded-lg py-0.5 px-1 border border-emerald-200">
                <div class="text-[10px] text-emerald-700 uppercase font-semibold">Kembalian</div>
                <div class="font-mono font-extrabold text-emerald-700" id="receiptModalChange">Rp 0</div>
            </div>
        </div>

        <div class="flex-1 bg-slate-100 p-3 overflow-y-auto flex justify-center" style="min-height:260px;">
            <iframe id="receiptPrintFrame" src="about:blank" class="w-full bg-white rounded-lg border border-slate-200 shadow-xs" style="max-width:360px;height:340px;"></iframe>
        </div>

        <div class="px-5 py-3 bg-white border-t border-slate-200 flex items-center justify-between gap-2">
            <div class="flex items-center space-x-2">
                <button type="button" onclick="printReceiptFrame()" id="btnPrintNow"
                    class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-xs cursor-pointer">
                    Cetak Struk (Enter)
                </button>
                <a id="btnPrintEtiket" href="#" target="_blank"
                    class="pos-pill-emerald px-3 py-2 rounded-xl font-semibold text-xs transition">
                    Etiket
                </a>
            </div>
            <button type="button" onclick="closeReceiptModal()"
                class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-xs">
                Transaksi Baru (Esc)
            </button>
        </div>
    </div>
</div>
