@extends('layouts.app')
@section('title', 'Master Bisnis - Poin Pelanggan')
@section('content')
<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Poin Pelanggan &amp; Member</h1>
            <p class="text-xs text-slate-500">Pantau saldo poin loyalitas member, tambah poin bonus, atau tukar poin pelanggan.</p>
        </div>
        <form method="GET" action="{{ route('customers.points') }}" class="flex items-center gap-2 text-xs">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama / HP member..." class="px-3 py-1.5 rounded-lg border border-slate-300">
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-semibold">Cari</button>
        </form>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Nama Pelanggan</th>
                        <th class="py-2.5 px-3">Level Member</th>
                        <th class="py-2.5 px-3 text-center">Saldo Poin</th>
                        <th class="py-2.5 px-3">Kelola Poin (Tambah / Tukar)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($customers as $c)
                        <tr class="hover:bg-slate-50/75">
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-900">{{ $c->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $c->code }} @if($c->phone) &bull; {{ $c->phone }} @endif</div>
                            </td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">{{ $c->member_level ?? 'reguler' }}</span>
                            </td>
                            <td class="py-2.5 px-3 text-center font-mono font-extrabold text-amber-600 text-sm">{{ number_format($c->loyalty_points, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3">
                                <form method="POST" action="{{ route('customers.points.adjust', $c) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="action_type" class="px-2 py-1 rounded border border-slate-300 bg-white">
                                        <option value="add">+ Tambah Poin</option>
                                        <option value="redeem">- Tukar Poin</option>
                                    </select>
                                    <input type="number" name="points" value="10" min="1" required class="w-20 px-2 py-1 rounded border border-slate-300 font-mono text-center">
                                    <select name="member_level" class="px-2 py-1 rounded border border-slate-300 bg-white">
                                        <option value="reguler" {{ $c->member_level === 'reguler' ? 'selected' : '' }}>Reguler</option>
                                        <option value="silver" {{ $c->member_level === 'silver' ? 'selected' : '' }}>Silver</option>
                                        <option value="gold" {{ $c->member_level === 'gold' ? 'selected' : '' }}>Gold</option>
                                    </select>
                                    <button type="submit" class="px-3 py-1 rounded bg-slate-900 text-white text-[11px] font-semibold hover:bg-slate-800">Proses</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-8 text-center text-slate-400">Belum ada data pelanggan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3 border-t border-slate-100">{{ $customers->links() }}</div>
    </div>
</div>
@endsection
