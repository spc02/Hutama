@extends('layouts.app')

@section('title', 'Buku Besar (General Ledger)')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Buku Besar Akun (General Ledger)</h1>
            <p class="text-xs text-slate-500">Rincian mutasi debit dan kredit per akun rekening finansial.</p>
        </div>
    </div>

    <!-- Filter Account -->
    <div class="bg-white p-3 rounded-lg border border-slate-200 shadow-xs">
        <form method="GET" action="{{ route('accounting.ledger') }}" class="flex items-center space-x-3 text-xs">
            <label for="acc_id" class="font-semibold text-slate-700">Pilih Rekening Akun:</label>
            <select id="acc_id" name="account_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded border border-slate-300 text-xs font-medium">
                @foreach($accounts as $a)
                    <option value="{{ $a->id }}" {{ $selectedAccount?->id === $a->id ? 'selected' : '' }}>
                        {{ $a->code }} - {{ $a->name }} ({{ strtoupper($a->category) }})
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    <!-- Lines Table -->
    <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-100/75 border-b border-slate-200 text-slate-600 font-semibold">
                    <tr>
                        <th class="py-2.5 px-3">Tanggal</th>
                        <th class="py-2.5 px-3">No. Jurnal</th>
                        <th class="py-2.5 px-3">Uraian Transaksi</th>
                        <th class="py-2.5 px-3 text-right">Debit (Rp)</th>
                        <th class="py-2.5 px-3 text-right">Kredit (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($lines as $l)
                        <tr class="hover:bg-slate-50/75 transition-colors">
                            <td class="py-2.5 px-3 font-mono text-slate-500">{{ $l->entry->entry_date->format('d/m/Y') }}</td>
                            <td class="py-2.5 px-3 font-mono font-bold text-slate-900">{{ $l->entry->entry_number }}</td>
                            <td class="py-2.5 px-3 font-medium">{{ $l->memo ?? $l->entry->description }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold">{{ $l->debit > 0 ? 'Rp ' . number_format($l->debit, 0, ',', '.') : '-' }}</td>
                            <td class="py-2.5 px-3 text-right font-mono font-bold">{{ $l->credit > 0 ? 'Rp ' . number_format($l->credit, 0, ',', '.') : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400 text-xs">Belum ada mutasi untuk akun rekening ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
