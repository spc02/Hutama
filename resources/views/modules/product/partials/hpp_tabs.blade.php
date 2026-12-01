<div class="flex flex-wrap gap-1.5 border-b border-slate-200 pb-2 text-xs">
    <a href="{{ route('products.hpp_correction') }}"
        class="px-3 py-1.5 rounded-lg font-semibold transition {{ request()->routeIs('products.hpp_correction*') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
        Input Koreksi HPP
    </a>
    <a href="{{ route('products.hpp_history') }}"
        class="px-3 py-1.5 rounded-lg font-semibold transition {{ request()->routeIs('products.hpp_history*') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
        Riwayat Koreksi HPP
    </a>
</div>
