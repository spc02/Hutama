    <!-- Antrian / Held Carts Drawer -->
    <div id="heldCartDrawer" class="hidden bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="font-bold text-slate-800 text-sm">Daftar Antrian & Keranjang Ditunda</div>
            <div class="flex items-center gap-2">
                <input type="text" id="heldCustomerLabel" placeholder="Nama Pasien / Keterangan..."
                    class="px-3 py-1 rounded-lg border border-slate-300 bg-white text-xs w-64">
                <button type="button" onclick="holdCurrentCart()"
                    class="pos-btn-emerald px-3 py-1 font-bold rounded-lg cursor-pointer">
                    Tunda Keranjang Ini (F6)
                </button>
                <button type="button" onclick="toggleHeldDrawer()"
                    class="px-2.5 py-1 border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 rounded-lg cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
        <div id="heldCartList" class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
            @forelse($heldCarts as $hc)
                @php $est = collect($hc->items ?? [])->sum(fn ($i) => ((float) ($i['quantity'] ?? 0)) * ((float) ($i['price'] ?? $i['unit_price'] ?? 0))); @endphp
                <div class="held-cart-card bg-white border border-slate-200 rounded-lg p-2.5 flex items-center justify-between gap-2 shadow-2xs" data-held-id="{{ $hc->id }}">
                    <div class="min-w-0">
                        <div class="font-bold text-slate-900 truncate">{{ $hc->label }}</div>
                        <div class="text-[11px] text-slate-500">
                            {{ count($hc->items ?? []) }} item • Est Rp {{ number_format($est, 0, ',', '.') }} • {{ $hc->created_at->format('H:i') }}
                        </div>
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" onclick='loadHeldCart({{ $hc->id }}, @json($hc->items))'
                            class="px-2.5 py-1 rounded bg-slate-900 text-white font-semibold text-xs hover:bg-slate-800 cursor-pointer">
                            Muat
                        </button>
                        <button type="button" onclick="deleteHeldCart({{ $hc->id }})"
                            class="px-2 py-1 rounded border border-slate-200 text-rose-600 hover:bg-rose-50 text-xs cursor-pointer">
                            Hapus
                        </button>
                    </div>
                </div>
            @empty
                <div class="text-slate-500 italic pos-grid-empty py-2" id="heldEmptyText">Tidak ada transaksi yang sedang ditunda.</div>
            @endforelse
        </div>
    </div>
