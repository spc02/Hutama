    <!-- Modal: Isi Otomatis dengan AI (Groq) / Tempelan Teks -->
    <div x-show="showPasteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.away="if (!isParsing) showPasteModal = false" class="bg-white rounded-xl border border-slate-200 shadow-2xl max-w-2xl w-full p-5 space-y-3.5 text-xs max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <h3 class="font-bold text-slate-900 text-sm">Isi Otomatis dengan Groq AI / Tempelan Teks</h3>
                <button type="button" @click="closePasteModal()" :disabled="isParsing" class="text-slate-400 hover:text-slate-700 font-bold text-base">&times;</button>
            </div>

            <div class="p-2.5 rounded-lg border text-[11px] flex flex-wrap items-center justify-between gap-2 {{ $aiStatus['configured'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-amber-50 border-amber-200 text-amber-800' }}">
                <div><strong>Status Multi-AI:</strong> {{ $aiStatus['message'] }}</div>
                <a href="{{ route('settings.customization') }}" class="font-bold underline hover:opacity-80 shrink-0">
                    Atur API Key AI &rarr;
                </a>
            </div>

            <div class="space-y-2">
                <label class="block font-semibold text-slate-700">
                    Opsi 1: Upload Foto Faktur PBF (Bisa Banyak Lembar / Foto Sekaligus — JPG / PNG / WEBP)
                </label>
                <input type="file" x-ref="fakturImageInput" multiple accept="image/jpeg,image/png,image/webp" @change="onImageSelected($event)" :disabled="isParsing"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-slate-50 text-xs disabled:opacity-50">
                <p class="text-[11px] text-slate-500">Bisa pilih 1 atau beberapa foto lembar faktur sekaligus (maks. 10 lembar, 5 MB/foto). Setiap lembar akan diproses berurutan dan digabung otomatis.</p>
                <template x-if="imagePreviews.length > 0">
                    <div class="mt-2 space-y-2">
                        <div class="flex flex-wrap gap-2.5">
                            <template x-for="(prev, pIdx) in imagePreviews" :key="pIdx">
                                <div class="relative border border-slate-200 rounded-lg p-1 bg-slate-50">
                                    <img :src="prev.url" :alt="'Lembar ' + (pIdx + 1)" class="h-28 rounded object-contain">
                                    <div class="text-[10px] font-bold text-slate-600 text-center mt-1" x-text="'Lembar ' + (pIdx + 1)"></div>
                                    <button type="button" @click="removeImageAt(pIdx)" :disabled="isParsing"
                                        title="Hapus lembar ini"
                                        class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-rose-600 text-white text-[11px] font-bold leading-none flex items-center justify-center shadow cursor-pointer disabled:opacity-50">&times;</button>
                                </div>
                            </template>
                        </div>
                        <button type="button" @click="clearImage()" :disabled="isParsing" class="text-[11px] text-rose-600 hover:underline font-semibold disabled:opacity-50 cursor-pointer">
                            Hapus semua foto (<span x-text="imagePreviews.length"></span>)
                        </button>
                    </div>
                </template>
            </div>

            <div class="space-y-1.5">
                <label class="block font-semibold text-slate-700">Opsi 2: Tempel Teks Faktur (Dibaca Groq AI atau Format Pemisah <code>|</code>)</label>
                <p class="text-[11px] text-slate-500">
                    Jika menggunakan teks bebas dari PDF/WA, aktifkan <strong>Gunakan Groq AI</strong>. Untuk format manual tanpa AI:
                    <code class="bg-slate-100 px-1 rounded">Nama/Kode | Batch | YYYY-MM-DD | Qty | Harga Beli | Diskon% | Pajak%</code>
                </p>
                <textarea x-model="pasteText" rows="4" :disabled="isParsing"
                    placeholder="Contoh teks bebas atau terstruktur:&#10;Paracetamol 500mg | BTH-901 | 2028-05-20 | 50 | 4500 | 5 | 11"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg font-mono text-[11px] disabled:opacity-50"></textarea>
            </div>

            <label class="inline-flex items-center gap-2 cursor-pointer">
                <input type="checkbox" x-model="useAi" :disabled="isParsing" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span class="font-semibold text-slate-700">Gunakan Groq AI untuk ekstraksi otomatis (Header + Tabel Produk)</span>
            </label>

            <!-- Loading Indicator -->
            <div x-show="isParsing" x-cloak class="p-3 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-800 flex items-center gap-2.5 text-xs font-semibold">
                <svg class="animate-spin h-4 w-4 text-indigo-600 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span x-text="parseProgressText || 'Sedang memproses & membaca faktur dengan AI, mohon tunggu...'"></span>
            </div>

            <!-- Feedback Berhasil / Gagal -->
            <div x-show="!isParsing && parseFeedback" x-cloak class="p-3 rounded-lg border text-xs font-medium"
                :class="parseError ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-emerald-50 border-emerald-200 text-emerald-800'">
                <div class="font-bold mb-0.5" x-text="parseError ? 'Gagal Memproses Faktur' : 'Berhasil Diekstrak!'"></div>
                <div x-text="parseFeedback"></div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="closePasteModal()" :disabled="isParsing"
                    class="px-3.5 py-1.5 rounded-lg border border-slate-300 text-slate-700 font-semibold disabled:opacity-50">
                    Tutup
                </button>
                <button type="button" x-show="!parseSuccess" @click="runTextParser()" :disabled="isParsing"
                    class="px-4 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold disabled:opacity-50 cursor-pointer">
                    <span x-show="!isParsing">Ekstrak &amp; Isi Form Faktur</span>
                    <span x-show="isParsing">Memproses...</span>
                </button>
                <button type="button" x-show="parseSuccess" x-cloak @click="closePasteModal()"
                    class="px-5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold cursor-pointer">
                    Oke
                </button>
            </div>
        </div>
    </div>
