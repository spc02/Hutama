@extends('layouts.app')

@section('title', 'Pengaturan Kustomisasi Lanjutan')

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <div>
        <h1 class="text-lg font-bold text-slate-900">Kustomisasi Lanjutan Apotek Hutama</h1>
        <p class="text-xs text-slate-500">Atur header &amp; footer struk kasir, payload QRIS Statis untuk QRIS Dinamis 0% MDR, serta template pesan WhatsApp.</p>
    </div>

    <div class="bg-white rounded-lg border border-slate-200 p-5">
        <form action="{{ route('settings.customization.save') }}" method="POST" class="space-y-4 text-xs">
            @csrf

            <div id="struk" class="border-b border-slate-200 pb-4 space-y-3 scroll-mt-6">
                <h2 class="text-sm font-bold text-slate-800">1. Desain Struk Kasir Thermal</h2>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Sub-Header Struk (tampil di bawah nama cabang)</label>
                    <input type="text" name="receipt_header" value="{{ old('receipt_header', $settings['receipt_header']) }}"
                        class="w-full px-3 py-2 rounded border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Footer / Pesan Bawah Struk</label>
                    <textarea name="receipt_footer" rows="2" class="w-full px-3 py-2 rounded border border-slate-300">{{ old('receipt_footer', $settings['receipt_footer']) }}</textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tarif PPN Penjualan POS (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="sales_ppn_rate" value="{{ old('sales_ppn_rate', $settings['sales_ppn_rate'] ?? 0) }}"
                            class="w-full px-3 py-2 rounded border border-slate-300 font-mono">
                        <p class="text-[10px] text-slate-400 mt-0.5">Default 0%. Dihitung otomatis oleh server saat checkout POS.</p>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Potongan Keterlambatan / Hari (Rp)</label>
                        <input type="number" step="100" min="0" name="hr_late_deduction_per_day" value="{{ old('hr_late_deduction_per_day', $settings['hr_late_deduction_per_day'] ?? 0) }}"
                            class="w-full px-3 py-2 rounded border border-slate-300 font-mono">
                        <p class="text-[10px] text-slate-400 mt-0.5">Default Rp 0. Dikalikan jumlah hari terlambat saat hitung gaji.</p>
                    </div>
                </div>
            </div>

            @if($canPayment)
            <div class="border-b border-slate-200 pb-4 space-y-2">
                <h2 class="text-sm font-bold text-slate-800">2. QRIS Dinamis Otomatis (0% MDR Injector)</h2>
                <p class="text-[11px] text-slate-500">Tempelkan string teks dari QRIS statis toko Anda (diawali <code>000201...</code>). POS akan otomatis menyisipkan nominal transaksi (Tag 54) &amp; menghitung ulang CRC16 setiap checkout QRIS.</p>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Payload QRIS Statis Apotek</label>
                    <textarea name="qris_static_payload" rows="3" placeholder="00020101021126...5802ID...6304XXXX"
                        class="w-full px-3 py-2 rounded border border-slate-300 font-mono text-[11px]">{{ old('qris_static_payload', $settings['qris_static_payload'] ?? '') }}</textarea>
                </div>
            </div>
            @endif

            <div class="border-b border-slate-200 pb-4 space-y-3 scroll-mt-6">
                <h2 class="text-sm font-bold text-slate-800">{{ $canPayment ? '3.' : '2.' }} Template Pesan WhatsApp Otomatis</h2>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Template WA Blast Promo Pelanggan</label>
                    <textarea name="wa_promo_template" rows="2" class="w-full px-3 py-2 rounded border border-slate-300">{{ old('wa_promo_template', $settings['wa_promo_template']) }}</textarea>
                    <p class="text-[10px] text-slate-400 mt-0.5">Variabel: {nama_pelanggan}, {kode_voucher}, {nama_promo}, {diskon}, {berlaku_sampai}</p>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Template WA Laporan Owner</label>
                    <textarea name="wa_report_template" rows="2" class="w-full px-3 py-2 rounded border border-slate-300">{{ old('wa_report_template', $settings['wa_report_template']) }}</textarea>
                </div>
            </div>

            @if($canIntegrations)
            <div id="ai-pool" class="space-y-4 scroll-mt-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">{{ $canPayment ? '4.' : '3.' }} Multi-AI Pool (Tumpuk API Key Groq, Gemini, &amp; OpenAI)</h2>
                        <p class="text-[11px] text-slate-500">
                            Anda bisa menumpuk banyak API Key sekaligus (<strong>1 key per baris</strong>) di setiap provider. Key tersimpan terenkripsi; <strong>kosongkan input jika ingin mempertahankan key lama</strong>.
                        </p>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Urutan Prioritas Provider AI</label>
                    <select name="ai_provider_order" class="w-full px-3 py-2 rounded border border-slate-300 bg-white text-xs font-semibold">
                        <option value="groq,gemini,openai" {{ ($settings['ai_provider_order'] ?? 'groq,gemini,openai') === 'groq,gemini,openai' ? 'selected' : '' }}>Groq &rarr; Gemini &rarr; OpenAI (Rekomendasi Cepat)</option>
                        <option value="gemini,groq,openai" {{ ($settings['ai_provider_order'] ?? '') === 'gemini,groq,openai' ? 'selected' : '' }}>Gemini &rarr; Groq &rarr; OpenAI (Rekomendasi Akurasi Foto OCR)</option>
                        <option value="openai,gemini,groq" {{ ($settings['ai_provider_order'] ?? '') === 'openai,gemini,groq' ? 'selected' : '' }}>OpenAI &rarr; Gemini &rarr; Groq</option>
                    </select>
                </div>

                <!-- Groq -->
                <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-800">A. Groq API Keys (Bisa Banyak Baris)</span>
                        <a href="https://console.groq.com/keys" target="_blank" class="text-[11px] text-indigo-600 font-semibold hover:underline">Ambil Key Groq &rarr;</a>
                    </div>
                    @if(!empty($settings['groq_api_key_masked']))
                        <div class="text-[11px] font-mono text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-2.5 py-1.5">
                            Key aktif tersimpan: <span class="whitespace-pre-line">{{ $settings['groq_api_key_masked'] }}</span>
                        </div>
                    @endif
                    <textarea name="groq_api_key" rows="2" placeholder="Masukkan key baru untuk mengganti (kosongkan jika tidak diubah)"
                        class="w-full px-3 py-2 rounded border border-slate-300 font-mono text-[11px] bg-white"></textarea>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Model Teks Groq</label>
                            <input type="text" name="groq_text_model" value="{{ old('groq_text_model', $settings['groq_text_model'] ?? '') }}"
                                class="w-full px-3 py-1.5 rounded border border-slate-300 font-mono text-xs bg-white">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Model Vision Groq</label>
                            <input type="text" name="groq_vision_model" value="{{ old('groq_vision_model', $settings['groq_vision_model'] ?? '') }}"
                                class="w-full px-3 py-1.5 rounded border border-slate-300 font-mono text-xs bg-white">
                        </div>
                    </div>
                </div>

                <!-- Google Gemini -->
                <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-800">B. Google Gemini API Keys (Bisa Banyak Baris)</span>
                        <a href="https://aistudio.google.com/apikey" target="_blank" class="text-[11px] text-indigo-600 font-semibold hover:underline">Ambil Key Gemini &rarr;</a>
                    </div>
                    @if(!empty($settings['gemini_api_key_masked']))
                        <div class="text-[11px] font-mono text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-2.5 py-1.5">
                            Key aktif tersimpan: <span class="whitespace-pre-line">{{ $settings['gemini_api_key_masked'] }}</span>
                        </div>
                    @endif
                    <textarea name="gemini_api_key" rows="2" placeholder="Masukkan key baru untuk mengganti (kosongkan jika tidak diubah)"
                        class="w-full px-3 py-2 rounded border border-slate-300 font-mono text-[11px] bg-white"></textarea>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Model Gemini (Teks &amp; Vision)</label>
                        <input type="text" name="gemini_model" value="{{ old('gemini_model', $settings['gemini_model'] ?? '') }}"
                            class="w-full px-3 py-1.5 rounded border border-slate-300 font-mono text-xs bg-white">
                    </div>
                </div>

                <!-- OpenAI -->
                <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-slate-800">C. OpenAI API Keys (Bisa Banyak Baris)</span>
                        <a href="https://platform.openai.com/api-keys" target="_blank" class="text-[11px] text-indigo-600 font-semibold hover:underline">Ambil Key OpenAI &rarr;</a>
                    </div>
                    @if(!empty($settings['openai_api_key_masked']))
                        <div class="text-[11px] font-mono text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-2.5 py-1.5">
                            Key aktif tersimpan: <span class="whitespace-pre-line">{{ $settings['openai_api_key_masked'] }}</span>
                        </div>
                    @endif
                    <textarea name="openai_api_key" rows="2" placeholder="Masukkan key baru untuk mengganti (kosongkan jika tidak diubah)"
                        class="w-full px-3 py-2 rounded border border-slate-300 font-mono text-[11px] bg-white"></textarea>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Model OpenAI (Teks &amp; Vision)</label>
                        <input type="text" name="openai_model" value="{{ old('openai_model', $settings['openai_model'] ?? '') }}"
                            class="w-full px-3 py-1.5 rounded border border-slate-300 font-mono text-xs bg-white">
                    </div>
                </div>
            </div>
            @endif

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-5 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white font-bold">
                    Simpan Semua Kustomisasi
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
