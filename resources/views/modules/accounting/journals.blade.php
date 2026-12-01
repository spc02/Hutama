@extends('layouts.app')

@section('title', 'Jurnal Umum Double-Entry')

@section('content')
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900">Jurnal Umum &amp; Integritas Finansial</h1>
            <p class="text-xs text-slate-500">Pencatatan double-entry otomatis (Total Debit = Total Kredit) untuk setiap transaksi apotek.</p>
        </div>
        <a href="{{ route('accounting.journals.create') }}" class="px-3 py-1.5 bg-slate-900 text-white rounded text-xs font-semibold hover:bg-slate-800 transition">
            + Buat Jurnal Manual (Voucher)
        </a>
    </div>

    <div class="space-y-3">
        @forelse($journals as $j)
            <div class="bg-white rounded-lg border border-slate-200 shadow-xs overflow-hidden text-xs">
                <!-- Journal Header -->
                <div class="bg-slate-50/90 px-4 py-2 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center space-x-3">
                        <span class="font-mono font-bold text-slate-900">{{ $j->entry_number }}</span>
                        <span class="text-slate-400 font-mono">{{ $j->entry_date->format('d/m/Y') }}</span>
                        <span class="font-medium text-slate-800">{{ $j->description }}</span>
                    </div>
                    <div class="flex items-center space-x-3">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase">Balance &amp; Posted</span>
                        <span class="font-mono font-bold text-slate-900">Rp {{ number_format($j->total_debit, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Journal Lines -->
                <div class="p-3">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="text-slate-400 font-semibold border-b border-slate-100 text-[11px]">
                            <tr>
                                <th class="py-1 px-2">Akun Rekening</th>
                                <th class="py-1 px-2">Keterangan Memo</th>
                                <th class="py-1 px-2 text-right">Debit (Rp)</th>
                                <th class="py-1 px-2 text-right">Kredit (Rp)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($j->lines as $line)
                                <tr>
                                    <td class="py-1.5 px-2">
                                        <span class="font-mono text-slate-500 font-bold mr-1.5">{{ $line->account->code }}</span>
                                        <span class="font-medium text-slate-800 {{ $line->credit > 0 ? 'pl-4' : '' }}">{{ $line->account->name }}</span>
                                    </td>
                                    <td class="py-1.5 px-2 text-slate-500">{{ $line->memo ?? '-' }}</td>
                                    <td class="py-1.5 px-2 text-right font-mono font-medium {{ $line->debit > 0 ? 'text-slate-900' : 'text-slate-300' }}">
                                        {{ $line->debit > 0 ? 'Rp ' . number_format($line->debit, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="py-1.5 px-2 text-right font-mono font-medium {{ $line->credit > 0 ? 'text-slate-900' : 'text-slate-300' }}">
                                        {{ $line->credit > 0 ? 'Rp ' . number_format($line->credit, 0, ',', '.') : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-lg border border-slate-200 p-8 text-center text-slate-400 text-xs">
                Belum ada transaksi jurnal akuntansi tercatat.
            </div>
        @endforelse

        @if($journals->hasPages())
            <div class="pt-2">
                {{ $journals->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
