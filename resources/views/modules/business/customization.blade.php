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

    <div x-show="activeTab !== 'ai' && activeTab !== 'backup'" class="px-3.5 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between">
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
        @if($canBackup)
        @php $backupTabNum = 3 + ($canPayment ? 1 : 0) + ($canIntegrations ? 1 : 0); @endphp
        <a href="{{ route('settings.customization', ['tab' => 'backup']) }}"
            @click.prevent="activeTab = 'backup'"
            :class="activeTab === 'backup' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'"
            class="px-3.5 py-1.5 rounded-lg font-semibold transition cursor-pointer">
            {{ $backupTabNum }}. Backup Otomatis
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

    @if($canBackup)
    @php
        $backupDest = old('backup_destinations', $backupConfig['backup_destinations'] ?? ['local']);
        if (! is_array($backupDest)) {
            $backupDest = ['local'];
        }
        $backupFreq = old('backup_frequency', $backupConfig['backup_frequency'] ?? 'daily');
        $gdriveMode = old('backup_gdrive_mode', $backupConfig['backup_gdrive_mode'] ?? 'webhook');
    @endphp
    <div x-show="activeTab === 'backup'" x-cloak class="space-y-4"
         x-data="{
            freq: @js($backupFreq),
            gdriveMode: @js($gdriveMode),
            destLocal: @js(in_array('local', $backupDest, true)),
            destEmail: @js(in_array('email', $backupDest, true)),
            destGdrive: @js(in_array('google_drive', $backupDest, true)),
            destCustom: @js(in_array('custom_path', $backupDest, true)),
         }">

        <!-- Status & Manual Backup -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1 text-xs">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-bold text-slate-800">Status Backup Database</h2>
                    @php $lastStatus = $backupConfig['backup_last_status'] ?? ''; @endphp
                    @if($lastStatus === 'success')
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-semibold text-[11px]">Berhasil</span>
                    @elseif($lastStatus === 'partial')
                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 font-semibold text-[11px]">Sebagian Berhasil</span>
                    @elseif($lastStatus === 'failed')
                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-semibold text-[11px]">Gagal</span>
                    @else
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold text-[11px]">Belum Pernah Dijalankan</span>
                    @endif
                </div>
                <p class="text-slate-600">
                    Terakhir dijalankan:
                    <span class="font-semibold text-slate-800">{{ !empty($backupConfig['backup_last_run_at']) ? $backupConfig['backup_last_run_at'] : '-' }}</span>
                </p>
                @if(!empty($backupConfig['backup_last_message']))
                    <p class="text-[11px] text-slate-500 font-mono">{{ $backupConfig['backup_last_message'] }}</p>
                @endif
            </div>
            <form action="{{ route('settings.backup.run') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm cursor-pointer">
                    Backup Sekarang
                </button>
            </form>
        </div>

        <!-- Pengaturan Jadwal & Tujuan Penyimpanan -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <form action="{{ route('settings.customization.save') }}" method="POST" class="space-y-5 text-xs">
                @csrf
                <input type="hidden" name="active_tab" value="backup">

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Jadwal &amp; Lokasi Penyimpanan Backup</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Pilih ke mana hasil backup database disimpan dan atur jadwal backup otomatis.</p>
                    </div>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 cursor-pointer">
                        <input type="checkbox" name="backup_enabled" value="1"
                               @checked(old('backup_enabled', $backupConfig['backup_enabled'] ?? false))
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span class="font-semibold text-slate-800">Aktifkan Backup Otomatis</span>
                    </label>
                </div>

                <!-- Jadwal -->
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Frekuensi</label>
                        <select name="backup_frequency" x-model="freq" class="w-full px-3 py-1.5 rounded border border-slate-300 bg-white">
                            <option value="hourly">Setiap Jam</option>
                            <option value="daily">Harian</option>
                            <option value="weekly">Mingguan</option>
                        </select>
                    </div>
                    <div x-show="freq === 'weekly'" x-cloak>
                        <label class="block font-semibold text-slate-700 mb-1">Hari Eksekusi</label>
                        <select name="backup_day_of_week" class="w-full px-3 py-1.5 rounded border border-slate-300 bg-white">
                            @foreach(['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $idx => $dayName)
                                <option value="{{ $idx }}" @selected((int) old('backup_day_of_week', $backupConfig['backup_day_of_week'] ?? 0) === $idx)>{{ $dayName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="freq !== 'hourly'" x-cloak>
                        <label class="block font-semibold text-slate-700 mb-1">Jam Backup</label>
                        <input type="time" name="backup_time" value="{{ old('backup_time', $backupConfig['backup_time'] ?? '02:00') }}"
                               class="w-full px-3 py-1.5 rounded border border-slate-300 bg-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Simpan Maksimal (Lokal)</label>
                        <input type="number" min="1" max="365" name="backup_retention" value="{{ old('backup_retention', $backupConfig['backup_retention'] ?? 7) }}"
                               class="w-full px-3 py-1.5 rounded border border-slate-300 bg-white">
                    </div>
                </div>

                <!-- Pilihan Lokasi Penyimpanan -->
                <div class="space-y-3">
                    <label class="block font-bold text-slate-800">Mau Disimpan Ke Mana? (Bisa pilih lebih dari satu)</label>

                    <!-- 1. Lokal Server -->
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50 space-y-1.5">
                        <label class="flex items-center gap-2 font-bold text-slate-800 cursor-pointer">
                            <input type="checkbox" name="backup_destinations[]" value="local" x-model="destLocal"
                                   class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>1. Server Lokal (<code class="font-mono text-[11px] bg-white px-1.5 py-0.5 rounded border border-slate-200">storage/app/backups</code>)</span>
                        </label>
                        <p class="text-[11px] text-slate-500 pl-6">File backup terkompresi (.sql.gz) disimpan di server dan dapat diunduh langsung dari tabel di bawah.</p>
                    </div>

                    <!-- 2. Email -->
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50 space-y-2">
                        <label class="flex items-center gap-2 font-bold text-slate-800 cursor-pointer">
                            <input type="checkbox" name="backup_destinations[]" value="email" x-model="destEmail"
                                   class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>2. Kirim ke Email (Luar Server)</span>
                        </label>
                        <div x-show="destEmail" x-cloak class="pl-6 space-y-1.5">
                            <label class="block font-semibold text-slate-700">Alamat Email Tujuan</label>
                            <input type="text" name="backup_email" value="{{ old('backup_email', $backupConfig['backup_email'] ?? '') }}"
                                   placeholder="owner@apotekhutama.test, backup@gmail.com"
                                   class="w-full px-3 py-1.5 rounded border border-slate-300 bg-white">
                            <p class="text-[11px] text-slate-500">Bisa lebih dari satu email, pisahkan dengan tanda koma. Pastikan konfigurasi SMTP/MAIL di <code class="font-mono">.env</code> sudah aktif.</p>
                        </div>
                    </div>

                    <!-- 3. Google Drive -->
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50 space-y-2.5">
                        <label class="flex items-center gap-2 font-bold text-slate-800 cursor-pointer">
                            <input type="checkbox" name="backup_destinations[]" value="google_drive" x-model="destGdrive"
                                   class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>3. Google Drive (Luar Server)</span>
                        </label>
                        <div x-show="destGdrive" x-cloak class="pl-6 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Metode Integrasi</label>
                                    <select name="backup_gdrive_mode" x-model="gdriveMode" class="w-full px-3 py-1.5 rounded border border-slate-300 bg-white">
                                        <option value="webhook">Google Apps Script / Webhook URL (Paling Mudah)</option>
                                        <option value="service_account">Google Service Account JSON (Direct API v3)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Google Drive Folder ID (Opsional)</label>
                                    <input type="text" name="backup_gdrive_folder_id" value="{{ old('backup_gdrive_folder_id', $backupConfig['backup_gdrive_folder_id'] ?? '') }}"
                                           placeholder="Contoh: 1AbCdEfGhIjKlMnOpQrStUvWxYz"
                                           class="w-full px-3 py-1.5 rounded border border-slate-300 font-mono text-[11px] bg-white">
                                </div>
                            </div>

                            <div x-show="gdriveMode === 'webhook'" x-cloak>
                                <label class="block font-semibold text-slate-700 mb-1">URL Webhook / Google Apps Script Web App</label>
                                <input type="url" name="backup_gdrive_webhook_url" value="{{ old('backup_gdrive_webhook_url', $backupConfig['backup_gdrive_webhook_url'] ?? '') }}"
                                       placeholder="https://script.google.com/macros/s/.../exec"
                                       class="w-full px-3 py-1.5 rounded border border-slate-300 font-mono text-[11px] bg-white">
                                <p class="text-[11px] text-slate-500 mt-1">Aplikasi akan mengirim JSON POST berisi <code class="font-mono">filename</code>, <code class="font-mono">mime_type</code>, <code class="font-mono">folder_id</code>, dan <code class="font-mono">content_base64</code>.</p>
                            </div>

                            <div x-show="gdriveMode === 'service_account'" x-cloak class="space-y-1.5">
                                <label class="block font-semibold text-slate-700">Service Account JSON (Terenkripsi)</label>
                                @if(!empty($backupConfig['backup_gdrive_service_account_configured']))
                                    <div class="text-[11px] text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-2.5 py-1">
                                        Service Account JSON sudah tersimpan &amp; terenkripsi. Kosongkan jika tidak ingin mengganti.
                                    </div>
                                @endif
                                <textarea name="backup_gdrive_service_account_json" rows="3"
                                          placeholder='{"type":"service_account","client_email":"...","private_key":"-----BEGIN PRIVATE KEY-----..."}'
                                          class="w-full px-3 py-2 rounded border border-slate-300 font-mono text-[11px] bg-white"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Folder Custom -->
                    <div class="p-3.5 rounded-lg border border-slate-200 bg-slate-50 space-y-2">
                        <label class="flex items-center gap-2 font-bold text-slate-800 cursor-pointer">
                            <input type="checkbox" name="backup_destinations[]" value="custom_path" x-model="destCustom"
                                   class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>4. Folder / Mount Path Custom di Server</span>
                        </label>
                        <div x-show="destCustom" x-cloak class="pl-6 space-y-1">
                            <label class="block font-semibold text-slate-700">Path Direktori Tujuan</label>
                            <input type="text" name="backup_custom_path" value="{{ old('backup_custom_path', $backupConfig['backup_custom_path'] ?? '') }}"
                                   placeholder="/home/trisnait/backups-apotek"
                                   class="w-full px-3 py-1.5 rounded border border-slate-300 font-mono text-[11px] bg-white">
                            <p class="text-[11px] text-slate-500">Cocok untuk menyimpan di luar direktori <code class="font-mono">public_html</code> atau folder sinkronisasi cloud/NAS.</p>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-2 border-t border-slate-100">
                    <button type="submit" class="px-5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold cursor-pointer">
                        Simpan Pengaturan Backup
                    </button>
                </div>
            </form>
        </div>

        <!-- Daftar File Backup Lokal -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-800">Daftar File Backup Lokal ({{ count($localBackups) }})</h3>
                <span class="text-[11px] text-slate-500">Maksimal {{ $backupConfig['backup_retention'] ?? 7 }} file terbaru disimpan otomatis</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-2.5">Nama File</th>
                            <th class="px-4 py-2.5">Ukuran</th>
                            <th class="px-4 py-2.5">Waktu Dibuat</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($localBackups as $file)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-mono text-[11px] text-slate-800">{{ $file['name'] }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $file['size_human'] }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $file['modified_at'] }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="{{ route('settings.backup.download', $file['name']) }}"
                                           class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">
                                            Unduh
                                        </a>
                                        <form action="{{ route('settings.backup.delete', $file['name']) }}" method="POST"
                                              data-confirm="Hapus file backup {{ $file['name'] }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-400">
                                    Belum ada file backup lokal. Klik <strong>Backup Sekarang</strong> untuk membuat backup pertama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Panduan Cron Job cPanel -->
        <div class="p-4 rounded-xl bg-slate-900 text-slate-200 text-xs space-y-1.5">
            <div class="font-bold text-white">Aktivasi Jadwal Otomatis di cPanel (Cron Job)</div>
            <p class="text-slate-300 text-[11px]">Agar backup berjalan otomatis sesuai jam yang diatur, tambahkan Cron Job per menit (<code class="font-mono text-emerald-300">* * * * *</code>) di cPanel:</p>
            <pre class="p-2.5 rounded bg-slate-950 text-emerald-300 font-mono text-[11px] overflow-x-auto">* * * * * cd {{ base_path() }} && php artisan schedule:run >> /dev/null 2>&1</pre>
        </div>
    </div>
    @endif
</div>
@endsection
