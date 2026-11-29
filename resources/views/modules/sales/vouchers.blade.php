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
    <!-- Kirim Promo ke Pelanggan via WhatsApp -->
    <div id="broadcast-wa" class="bg-white rounded-lg border border-slate-200 p-5 space-y-3 scroll-mt-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Kirim Promo Voucher ke Pelanggan via WhatsApp</h2>
            <a href="{{ route('settings.customization') }}" class="text-xs text-blue-600 hover:underline">Ubah Template Default</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Pilih Voucher yang Dipromosikan</label>
                <select id="waPromoVoucher" onchange="buildWaPromoLinks()" class="w-full px-3 py-2 rounded border border-slate-300 bg-white">
                    @foreach($vouchers->where('is_active', true) as $av)
                        <option value="{{ $av->code }}"
                            data-name="{{ $av->name }}"
                            data-disc="{{ $av->discount_type === 'percent' ? number_format($av->discount_value, 0) . '%' : 'Rp ' . number_format($av->discount_value, 0, ',', '.') }}"
                            data-until="{{ $av->valid_until ? $av->valid_until->format('d/m/Y') : 'Akhir Bulan' }}">
                            {{ $av->code }} - {{ $av->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Template Pesan WA</label>
                <input type="text" id="waPromoTemplateInput" value="{{ $waTemplate }}" oninput="buildWaPromoLinks()"
                    class="w-full px-3 py-2 rounded border border-slate-300">
            </div>
        </div>

        <div class="border border-slate-200 rounded overflow-hidden">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-[11px] uppercase">
                    <tr>
                        <th class="px-4 py-2">Nama Pelanggan</th>
                        <th class="px-4 py-2">Level</th>
                        <th class="px-4 py-2">No WhatsApp</th>
                        <th class="px-4 py-2 text-right">Kirim WA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $c)
                        <tr>
                            <td class="px-4 py-2 font-semibold">{{ $c->name }}</td>
                            <td class="px-4 py-2 uppercase text-[11px]">{{ $c->member_level }}</td>
                            <td class="px-4 py-2 font-mono">{{ $c->phone ?? '-' }}</td>
                            <td class="px-4 py-2 text-right">
                                @if($c->phone)
                                    <a href="#" target="_blank"
                                        class="wa-blast-link inline-block px-3 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px]"
                                        data-name="{{ $c->name }}"
                                        data-phone="{{ preg_replace('/[^0-9]/', '', $c->phone) }}">
                                        Kirim Promo WA
                                    </a>
                                @else
                                    <span class="text-slate-400">No HP kosong</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-4 text-center text-slate-400">Belum ada data pelanggan member.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
    function formatWaPhone(raw) {
        if (!raw) return '';
        return raw.startsWith('0') ? '62' + raw.slice(1) : raw;
    }
    function buildWaPromoLinks() {
        const sel = document.getElementById('waPromoVoucher');
        const opt = sel?.options[sel.selectedIndex];
        const tmpl = document.getElementById('waPromoTemplateInput').value;
        const code = opt ? opt.value : 'PROMO';
        const name = opt ? opt.dataset.name : 'Promo Apotek';
        const disc = opt ? opt.dataset.disc : 'Spesial';
        const until = opt ? opt.dataset.until : '-';

        document.querySelectorAll('.wa-blast-link').forEach(link => {
            const phone = formatWaPhone(link.dataset.phone);
            const msg = tmpl
                .replaceAll('{nama_pelanggan}', link.dataset.name)
                .replaceAll('{kode_voucher}', code)
                .replaceAll('{nama_promo}', name)
                .replaceAll('{diskon}', disc)
                .replaceAll('{berlaku_sampai}', until);
            link.href = `https://wa.me/${phone}?text=${encodeURIComponent(msg)}`;
        });
    }
    document.addEventListener('DOMContentLoaded', buildWaPromoLinks);
</script>
    @endif
@endsection
