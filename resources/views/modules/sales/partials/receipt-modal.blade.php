<!-- Modal Dialog Struk Berhasil -->
<div id="modalReceiptSuccess" class="fixed inset-0 bg-slate-900/70 backdrop-blur-xs z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">
        <div class="bg-emerald-600 text-white px-5 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-bold">✓</div>
                <div>
                    <h3 class="font-bold text-sm leading-tight">Transaksi Sukses!</h3>
                    <p class="text-[11px] text-emerald-100 font-mono" id="receiptModalInvoice">INV-...</p>
                </div>
            </div>
            <button type="button" onclick="closeReceiptModal()" class="text-white/80 hover:text-white text-xl font-bold leading-none px-1">&times;</button>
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
                <div class="font-mono font-black text-emerald-700" id="receiptModalChange">Rp 0</div>
            </div>
        </div>

        <div class="flex-1 bg-slate-100 p-3 overflow-y-auto flex justify-center min-h-[260px]">
            <iframe id="receiptPrintFrame" src="about:blank" class="w-full max-w-[360px] h-[340px] bg-white rounded-lg border border-slate-200 shadow-xs"></iframe>
        </div>

        <div class="px-5 py-3.5 bg-white border-t border-slate-200 flex items-center justify-between gap-2">
            <div class="flex items-center space-x-2">
                <button type="button" onclick="printReceiptFrame()" id="btnPrintNow"
                    class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-xs">
                    Cetak Struk (Enter)
                </button>
                <a id="btnPrintEtiket" href="#" target="_blank"
                    class="px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs">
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
