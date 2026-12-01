<div class="flex flex-wrap gap-1.5 border-b border-slate-200 pb-2 text-xs">
    <a href="{{ route('products.units') }}"
        class="px-3 py-1.5 rounded-lg font-semibold transition {{ request()->routeIs('products.units*') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
        Satuan
    </a>
    <a href="{{ route('products.categories') }}"
        class="px-3 py-1.5 rounded-lg font-semibold transition {{ request()->routeIs('products.categories*') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
        Kategori Produk
    </a>
    <a href="{{ route('products.margin_categories') }}"
        class="px-3 py-1.5 rounded-lg font-semibold transition {{ request()->routeIs('products.margin_categories*') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
        Kategori Margin
    </a>
    <a href="{{ route('products.classes') }}"
        class="px-3 py-1.5 rounded-lg font-semibold transition {{ request()->routeIs('products.classes*') ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
        Kelas Produk
    </a>
</div>
