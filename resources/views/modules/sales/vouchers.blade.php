@extends('layouts.app')

@php
    $pageHeading = match ($section ?? 'voucher') {
        'promo-ed' => 'Promo Otomatis (Rekomendasi Expired)',
        'broadcast-wa' => 'Broadcast Promo WhatsApp',
        default => 'Daftar Voucher Promo',
    };
    $pageSubtitle = match ($section ?? 'voucher') {
        'promo-ed' => 'Rekomendasi diskon otomatis untuk obat yang mendekati tanggal kadaluarsa agar cepat terjual.',
        'broadcast-wa' => 'Kirim informasi kode voucher promo aktif langsung ke WhatsApp pelanggan member.',
        default => 'Kelola kode voucher potongan harga yang dapat diklaim di Kasir POS.',
    };
@endphp

@section('title', $pageHeading)

@section('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">{{ $pageHeading }}</h1>
            <p class="text-xs text-slate-500">{{ $pageSubtitle }}</p>
        </div>
        <a href="{{ route('marketing.vouchers.create') }}" class="px-4 py-2 rounded bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
            + Buat Voucher Promo
        </a>
    </div>

    @if(($section ?? 'voucher') === 'promo-ed')
    <!-- Rekomendasi Promo Berdasarkan Tanggal Expired -->
    <div id="promo-ed" class="bg-white rounded-lg border border-slate-200 overflow-hidden scroll-mt-4">
        <div class="px-4 py-3 border-b border-slate-200 bg-amber-50/70 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-xs text-slate-900">Rekomendasi Promo Barang Mendekati Expired (&le; 6 Bulan)</h2>
                <p class="text-[11px] text-slate-500">Prioritas cuci gudang otomatis berdasarkan sisa hari kadaluarsa agar barang cepat terjual sebelum expired.</p>
            </div>
            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">
                {{ $expiryPromoRecommendations->count() }} batch terdeteksi
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5">Produk &amp; Batch</th>
                        <th class="px-4 py-2.5">Expired Date</th>
                        <th class="px-4 py-2.5 text-center">Sisa Stok</th>
                        <th class="px-4 py-2.5 text-right">Harga Normal</th>
                        <th class="px-4 py-2.5 text-center">Saran Diskon</th>
                        <th class="px-4 py-2.5 text-right">Harga Promo</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($expiryPromoRecommendations as $rec)
                        @php
                            $badgeClass = match ($rec['urgency']) {
                                'critical' => 'bg-rose-100 text-rose-800',
                                'warning' => 'bg-amber-100 text-amber-800',
                                default => 'bg-sky-100 text-sky-800',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-slate-900">{{ $rec['product_name'] }}</div>
                                <div class="text-[11px] text-slate-500 font-mono">Batch: {{ $rec['batch_number'] }}</div>
                            </td>
                            <td class="px-4 py-2.5 font-mono">
                                <div class="font-semibold text-slate-800">{{ $rec['expired_date']->format('d/m/Y') }}</div>
                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded text-[10px] font-bold {{ $badgeClass }}">
                                    {{ $rec['days_left'] }} hari lagi
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-center font-mono font-semibold text-slate-800">
                                {{ number_format($rec['stock'], 0, ',', '.') }} {{ $rec['unit_code'] }}
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono text-slate-600">
                                Rp {{ number_format($rec['sell_price'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono font-bold text-[11px]">
                                    -{{ $rec['suggested_discount'] }}%
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-emerald-700">
                                Rp {{ number_format($rec['promo_price'], 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <a href="{{ route('marketing.vouchers.create', [
                                        'code' => $rec['suggested_code'],
                                        'name' => $rec['suggested_name'],
                                        'discount_type' => 'percent',
                                        'discount_value' => $rec['suggested_discount'],
                                        'valid_until' => $rec['valid_until'],
                                    ]) }}"
                                    class="inline-block px-3 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px]">
                                    Buat Promo
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-slate-400">
                                Tidak ada batch aktif yang mendekati expired dalam 6 bulan ke depan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @if(($section ?? 'voucher') === 'voucher')
    <!-- Daftar Voucher -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 font-bold text-xs text-slate-800">
            Daftar Kode Voucher Promo
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <tr>
                        <th class="px-4 py-2.5">Kode</th>
                        <th class="px-4 py-2.5">Nama Promo</th>
                        <th class="px-4 py-2.5">Diskon</th>
                        <th class="px-4 py-2.5 text-right">Min Belanja</th>
                        <th class="px-4 py-2.5">Masa Berlaku</th>
                        <th class="px-4 py-2.5 text-center">Dipakai</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($vouchers as $v)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono font-bold text-slate-900">{{ $v->code }}</td>
                            <td class="px-4 py-2.5">{{ $v->name }}</td>
                            <td class="px-4 py-2.5 font-mono font-bold text-emerald-700">
                                @if($v->discount_type === 'percent')
                                    {{ number_format($v->discount_value, 0) }}%
                                @else
                                    Rp {{ number_format($v->discount_value, 0, ',', '.') }}
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono">Rp {{ number_format($v->min_purchase, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 font-mono text-[11px]">
                                {{ $v->valid_until ? 's/d ' . $v->valid_until->format('d/m/Y') : 'Selamanya' }}
                            </td>
                            <td class="px-4 py-2.5 text-center font-mono">{{ $v->usage_count }}x</td>
                            <td class="px-4 py-2.5">
                                @if($v->is_active)
                                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold text-[10px]">AKTIF</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-600 font-bold text-[10px]">NONAKTIF</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <form action="{{ route('marketing.vouchers.toggle', $v->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold text-[11px]">
                                        {{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">Belum ada voucher promo dibuat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @if(($section ?? 'voucher') === 'broadcast-wa')
    @php
        $latestBroadcast = session('latest_broadcast_id')
            ? $broadcastHistory->firstWhere('id', session('latest_broadcast_id'))
            : null;
    @endphp
    <!-- Kirim Broadcast -->
    <div id="broadcast-wa" class="bg-white rounded-xl border border-slate-200 p-5 space-y-4 shadow-xs scroll-mt-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Kirim Broadcast</h2>
            <a href="{{ route('settings.customization') }}" class="text-xs text-blue-600 hover:underline">Ubah Template Default</a>
        </div>

        <form method="POST" action="{{ route('marketing.broadcast_wa.store') }}" class="space-y-4 text-xs"
            x-data="{ target: '{{ $waMemberCount > 0 ? 'members' : 'all' }}', memberCount: {{ $waMemberCount }}, allCount: {{ $waAllCount }}, msg: '' }">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                <div class="md:col-span-4 space-y-1.5">
                    <label for="broadcastTargetGroup" class="flex items-center gap-1 font-semibold text-slate-700">
                        <span>Kirim ke</span>
                        <span class="inline-flex items-center justify-center w-4 h-4 rounded-full border border-slate-300 text-[10px] text-slate-400" title="Pilih target pelanggan yang memiliki nomor WhatsApp aktif">i</span>
                    </label>
                    <select id="broadcastTargetGroup" name="target_group" x-model="target"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:ring-1 focus:ring-emerald-600 focus:outline-none">
                        <option value="members">Member saja ({{ $waMemberCount }} pelanggan ber-WA)</option>
                        <option value="all">Semua pelanggan ber-WA ({{ $waAllCount }})</option>
                    </select>
                </div>

                <div class="md:col-span-8 space-y-1.5">
                    <label for="broadcastMessage" class="flex items-center gap-1 font-semibold text-slate-700">
                        <span>Pesan</span>
                        <span class="inline-flex items-center justify-center w-4 h-4 rounded-full border border-slate-300 text-[10px] text-slate-400" title="Gunakan {nama} untuk menyisipkan nama pelanggan otomatis">i</span>
                    </label>
                    <textarea id="broadcastMessage" name="message" rows="4" required x-model="msg"
                        placeholder="Halo {nama}! Weekend Sale di toko kami — diskon 20% semua item Sabtu-Minggu ini. Ditunggu ya!"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:ring-1 focus:ring-emerald-600 focus:outline-none">{{ old('message') }}</textarea>
                </div>
            </div>

            <div>
                <button type="submit"
                    :disabled="(target === 'members' ? memberCount : allCount) === 0 || msg.trim() === ''"
                    :class="((target === 'members' ? memberCount : allCount) === 0 || msg.trim() === '') ? 'bg-emerald-600/50 cursor-not-allowed' : 'bg-emerald-600 hover:bg-emerald-700 cursor-pointer'"
                    class="px-4 py-2 rounded-lg text-white font-semibold text-xs transition">
                    Kirim Broadcast
                </button>
            </div>
        </form>

        @if($latestBroadcast && !empty($latestBroadcast->recipients))
            <div class="border-t border-slate-200 pt-3 space-y-2">
                <div class="text-xs font-semibold text-emerald-700">Tautan WhatsApp Siap Kirim ({{ count($latestBroadcast->recipients) }} penerima):</div>
                <div class="flex flex-wrap gap-2">
                    @foreach($latestBroadcast->recipients as $rec)
                        <a href="{{ $rec['wa_url'] }}" target="_blank"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 hover:bg-emerald-100 text-xs font-semibold">
                            <span>WA: {{ $rec['name'] }}</span>
                            <span class="font-mono text-[10px] text-emerald-600">({{ $rec['phone'] }})</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <!-- Riwayat Broadcast -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900">Riwayat Broadcast</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold text-[11px] uppercase">
                    <tr>
                        <th class="py-2.5 px-4">Waktu</th>
                        <th class="py-2.5 px-4">Target</th>
                        <th class="py-2.5 px-4">Pesan</th>
                        <th class="py-2.5 px-4 text-center">Terkirim</th>
                        <th class="py-2.5 px-4 text-center">Gagal</th>
                        <th class="py-2.5 px-4">Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($broadcastHistory as $bh)
                        <tr class="hover:bg-slate-50/75">
                            <td class="py-2.5 px-4 font-mono text-slate-500 whitespace-nowrap">{{ $bh->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="py-2.5 px-4 font-medium">{{ $bh->target_label }}</td>
                            <td class="py-2.5 px-4 max-w-md truncate" title="{{ $bh->message }}">{{ $bh->message }}</td>
                            <td class="py-2.5 px-4 text-center font-mono font-bold text-emerald-700">{{ $bh->sent_count }}</td>
                            <td class="py-2.5 px-4 text-center font-mono font-bold {{ $bh->failed_count > 0 ? 'text-rose-600' : 'text-slate-400' }}">{{ $bh->failed_count }}</td>
                            <td class="py-2.5 px-4 text-slate-600">{{ $bh->user?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">Belum ada broadcast.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
