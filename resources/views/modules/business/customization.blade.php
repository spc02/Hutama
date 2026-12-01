@extends('layouts.app')

@section('title', 'Pengaturan Apotek')

@section('content')
@php
    $initialTab = $tab ?? 'struk';
    $selectedBranch = $branches->firstWhere('id', $selectedBranchId);
@endphp
<div class="max-w-3xl mx-auto space-y-4" x-data="{ activeTab: @js($initialTab) }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Pengaturan Sistem Apotek Hutama</h1>
            <p class="text-xs text-slate-500">Pengaturan Struk &amp; WA, Pajak &amp; Payroll, serta QRIS berlaku terpisah per masing-masing cabang.</p>
        </div>

        @if($branches->count() > 0)
        <div x-show="activeTab !== 'ai'" class="flex items-center gap-2 text-xs bg-white px-3 py-2 rounded-xl border border-slate-200 shadow-2xs">
            <span class="font-semibold text-slate-600 whitespace-nowrap">Cabang:</span>
            <select @change="window.location.href = '{{ route('settings.customization') }}?tab=' + encodeURIComponent(activeTab) + '&branch_id=' + $event.target.value"
                class="font-bold text-slate-900 bg-transparent focus:outline-none cursor-pointer">
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ (int) $selectedBranchId === (int) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
    </div>

    <div x-show="activeTab !== 'ai'" class="px-3.5 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between">
        <span>Sedang mengatur cabang: <strong>{{ $selectedBranch?->name ?? 'Cabang Aktif' }}</strong></span>
        <span class="text-[11px] text-emerald-700">Perubahan hanya berlaku untuk cabang ini</span>
    </div>
    <div x-show="activeTab === 'ai'" x-cloak class="px-3.5 py-2 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-900 text-xs">
        Pengaturan API AI berlaku untuk seluruh cabang perusahaan agar scan foto faktur PBF berjalan seragam.
    </div>

    <!-- Tab Bar -->
    <div class="flex flex-wrap gap-1.5 border-b border-slate-200 pb-2 text-xs">
        <a href="{{ route('settings.customization', ['tab' => 'struk', 'branch_id' => $selectedBranchId]) }}"
            @click.prevent="activeTab = 'struk'"
            :class="activeTab === 'struk' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"
            class="px-3.5 py-1.5 rounded-lg font-semibold transition cursor-pointer">
            1. Struk &amp; WA
        </a>
        <a href="{{ route('settings.customization', ['tab' => 'pajak', 'branch_id' => $selectedBranchId]) }}"
            @click.prevent="activeTab = 'pajak'"
            :class="activeTab === 'pajak' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"
            class="px-3.5 py-1.5 rounded-lg font-semibold transition cursor-pointer">
            2. Pajak &amp; Payroll
        </a>
        @if($canPayment)
        <a href="{{ route('settings.customization', ['tab' => 'qris', 'branch_id' => $selectedBranchId]) }}"
            @click.prevent="activeTab = 'qris'"
            :class="activeTab === 'qris' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"
            class="px-3.5 py-1.5 rounded-lg font-semibold transition cursor-pointer">
            3. Pengaturan QRIS
        </a>
        @endif
        @if($canIntegrations)
        <a href="{{ route('settings.customization', ['tab' => 'ai', 'branch_id' => $selectedBranchId]) }}"
            @click.prevent="activeTab = 'ai'"
            :class="activeTab === 'ai' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"
            class="px-3.5 py-1.5 rounded-lg font-semibold transition cursor-pointer">
            {{ $canPayment ? '4.' : '3.' }} Pengaturan AI
        </a>
        @endif
    </div>

    <!-- TAB 1: STRUK & WHATSAPP -->
    <div x-show="activeTab === 'struk'" x-cloak class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
        <form action="{{ route('settings.customization.save') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <input type="hidden" name="active_tab" value="struk">
            <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">

            <div class="border-b border-slate-200 pb-4 space-y-3">
                <h2 class="text-sm font-bold text-slate-800">Desain Struk Kasir Thermal</h2>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Sub-Header Struk (tampil di bawah nama cabang)</label>
                    <input type="text" name="receipt_header" value="{{ old('receipt_header', $settings['receipt_header']) }}"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Footer / Pesan Bawah Struk</label>
                    <textarea name="receipt_footer" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300">{{ old('receipt_footer', $settings['receipt_footer']) }}</textarea>
                </div>
            </div>

            <div class="space-y-3">
                <h2 class="text-sm font-bold text-slate-800">Template Pesan WhatsApp Otomatis</h2>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Template WA Blast Promo Pelanggan</label>
                    <textarea name="wa_promo_template" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300">{{ old('wa_promo_template', $settings['wa_promo_template']) }}</textarea>
                    <p class="text-[10px] text-slate-400 mt-0.5">Variabel: {nama_pelanggan}, {kode_voucher}, {nama_promo}, {diskon}, {berlaku_sampai}</p>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Template WA Laporan Owner</label>
                    <textarea name="wa_report_template" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300">{{ old('wa_report_template', $settings['wa_report_template']) }}</textarea>
                </div>
            </div>

            <div class="flex justify-end pt-2 border-t border-slate-100">
                <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">
                    Simpan Pengaturan Struk &amp; WA
                </button>
            </div>
        </form>
    </div>

    <!-- TAB 2: PAJAK & PAYROLL -->
    <div x-show="activeTab === 'pajak'" x-cloak class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
        <form action="{{ route('settings.customization.save') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <input type="hidden" name="active_tab" value="pajak">
            <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">

            <div>
                <h2 class="text-sm font-bold text-slate-800">Pengaturan Pajak POS &amp; Potongan Payroll</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Nilai PPN dihitung langsung di server saat checkout POS, sedangkan potongan keterlambatan dipakai saat menyiapkan gaji bulanan.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50 space-y-1.5">
                    <label class="block font-semibold text-slate-700">Tarif PPN Penjualan POS (%)</label>
                    <input type="number" step="0.01" min="0" max="100" name="sales_ppn_rate" value="{{ old('sales_ppn_rate', $settings['sales_ppn_rate'] ?? 0) }}"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-mono">
                    <p class="text-[11px] text-slate-500">Default 0%. Berlaku per cabang aktif &amp; dihitung otomatis oleh server.</p>
                </div>
                <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50 space-y-1.5">
                    <label class="block font-semibold text-slate-700">Potongan Keterlambatan / Hari (Rp)</label>
                    <input type="number" step="100" min="0" name="hr_late_deduction_per_day" value="{{ old('hr_late_deduction_per_day', $settings['hr_late_deduction_per_day'] ?? 0) }}"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-mono">
                    <p class="text-[11px] text-slate-500">Default Rp 0. Dikalikan jumlah hari terlambat saat hitung gaji HR.</p>
                </div>
                <div class="sm:col-span-2 p-3.5 rounded-lg border border-slate-200 bg-slate-50 space-y-1.5">
                    <label class="block font-semibold text-slate-700">Aturan Buka Shift Kasir di POS</label>
                    <select name="pos_require_open_shift" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-semibold">
                        <option value="0" {{ ($settings['pos_require_open_shift'] ?? '0') === '0' ? 'selected' : '' }}>Tidak Wajib (Kasir langsung jualan POS, shift terdeteksi otomatis dari Absensi HR)</option>
                        <option value="1" {{ ($settings['pos_require_open_shift'] ?? '0') === '1' ? 'selected' : '' }}>Wajib Buka Shift Kasir (Kasir harus isi modal laci sebelum transaksi POS)</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end pt-2 border-t border-slate-100">
                <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">
                    Simpan Pengaturan Pajak &amp; Payroll
                </button>
            </div>
        </form>
    </div>

    <!-- TAB 3: QRIS DINAMIS -->
    @if($canPayment)
    <div x-show="activeTab === 'qris'" x-cloak class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
        <form action="{{ route('settings.customization.save') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <input type="hidden" name="active_tab" value="qris">
            <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">

            <div>
                <h2 class="text-sm font-bold text-slate-800">QRIS Dinamis Otomatis (0% MDR Injector)</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Tempelkan string teks dari QRIS statis toko Anda (diawali <code>000201...</code>). POS akan otomatis menyisipkan nominal transaksi (Tag 54) &amp; menghitung ulang CRC16 setiap checkout QRIS.</p>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Payload QRIS Statis Apotek</label>
                <textarea name="qris_static_payload" rows="4" placeholder="00020101021126...5802ID...6304XXXX"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono text-[11px]">{{ old('qris_static_payload', $settings['qris_static_payload'] ?? '') }}</textarea>
            </div>

            <div class="flex justify-end pt-2 border-t border-slate-100">
                <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">
                    Simpan Pengaturan QRIS
                </button>
            </div>
        </form>
    </div>
    @endif

    <!-- TAB 4: PENGATURAN AI -->
    @if($canIntegrations)
    <div id="ai-pool" x-show="activeTab === 'ai'" x-cloak class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
        <form action="{{ route('settings.customization.save') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <input type="hidden" name="active_tab" value="ai">

            <div>
                <h2 class="text-sm font-bold text-slate-800">Multi-AI Pool (Scan Foto Faktur PBF)</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    Anda bisa menumpuk banyak API Key sekaligus (<strong>1 key per baris</strong>) di setiap provider. Key tersimpan terenkripsi; <strong>kosongkan input jika ingin mempertahankan key lama</strong>.
                </p>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Urutan Prioritas Provider AI</label>
                <select name="ai_provider_order" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-xs font-semibold">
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

            <div class="flex justify-end pt-2 border-t border-slate-100">
                <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">
                    Simpan Pengaturan AI
                </button>
            </div>
        </form>
    </div>
    @endif
</div>
@endsection
