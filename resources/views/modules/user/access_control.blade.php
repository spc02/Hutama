@extends('layouts.app')

@section('title', 'Pusat Hak Akses & Kunci Modal')

@section('content')
<div class="space-y-4">
    <!-- Header Banner -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-wrap items-start justify-between gap-4">
        <div class="space-y-1 max-w-2xl">
            <h1 class="text-lg font-bold text-slate-900">Pusat Hak Akses &amp; Kunci Angka Modal</h1>
            <p class="text-xs text-slate-600">
                Atur menu, tindakan, kolom sensitif (HPP/Margin/Laba), dan blok dashboard untuk tiap peran. Semua perubahan langsung tersimpan otomatis &amp; dicatat di Audit Trail.
            </p>
            <div class="inline-block mt-1 px-2.5 py-1 rounded bg-blue-50 border border-blue-200 text-[11px] text-blue-900">
                Mode <strong>1 Orang/Shift (Tanpa Gudang)</strong>: Kunci Angka Modal default <strong>MATI</strong> agar petugas shift dapat cek modal &amp; terima faktur PBF. Aktifkan kapan saja bila ada karyawan baru/magang.
            </div>
        </div>
        @if($canCreateSupervisor && !$hasSupervisorRole)
            <form action="{{ route('settings.access_control.supervisor') }}" method="POST">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-xs">
                    + Buat Peran Supervisor
                </button>
            </form>
        @endif
    </div>

    @if($selectedRole && $profile)
        <!-- 1. Pilih Peran -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-3">
            <div class="text-xs font-bold text-slate-700 uppercase tracking-wider">1 · Pilih Peran Staf</div>
            <div class="flex flex-wrap items-center gap-2">
                @foreach($roles as $r)
                    @php
                        $rp = \App\Modules\User\Services\AccessControlService::getProfileForRole($r);
                        $onCount = collect($rp->permissions ?? [])->filter()->count();
                    @endphp
                    <a href="{{ route('settings.access_control', ['role' => $r->id, 'tab' => $activeTab]) }}"
                        class="px-3.5 py-2 rounded-lg border text-xs font-semibold transition flex items-center gap-2 {{ $selectedRole->id === $r->id ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                        <span>{{ $r->name }}</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono {{ $selectedRole->id === $r->id ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700' }}">
                            {{ $onCount }} izin
                        </span>
                        @if($rp->lock_cost_margin)
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-500 text-white">Modal Terkunci</span>
                        @endif
                    </a>
                @endforeach
            </div>

            <!-- Kunci Angka Modal & Mode Menu -->
            <div class="pt-3 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-3">
                    <div>
                        <span class="font-bold text-slate-800">Kunci Angka Modal &amp; Keuntungan ({{ $selectedRole->name }}):</span>
                        <span id="costLockStatusBadge" class="ml-1 px-2 py-0.5 rounded font-bold {{ $profile->lock_cost_margin ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $profile->lock_cost_margin ? 'AKTIF (HPP/Margin/Laba Disembunyikan)' : 'MATI (Harga Beli Terbuka)' }}
                        </span>
                    </div>
                    <button type="button" id="btnToggleCostLock"
                        onclick="toggleCostLock({{ $selectedRole->id }}, {{ $profile->lock_cost_margin ? 'false' : 'true' }})"
                        class="px-3 py-1.5 rounded-lg font-bold transition {{ $profile->lock_cost_margin ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-amber-600 hover:bg-amber-700 text-white' }}">
                        {{ $profile->lock_cost_margin ? 'Buka Kunci Modal' : 'Kunci Angka Modal' }}
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <span class="font-semibold text-slate-600">Tampilan Menu Bawaan:</span>
                    <button type="button" onclick="toggleMenuMode({{ $selectedRole->id }}, 'simple')"
                        class="px-2.5 py-1 rounded border text-xs font-semibold {{ $profile->menu_mode === 'simple' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300' }}">
                        Sederhana
                    </button>
                    <button type="button" onclick="toggleMenuMode({{ $selectedRole->id }}, 'full')"
                        class="px-2.5 py-1 rounded border text-xs font-semibold {{ $profile->menu_mode === 'full' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300' }}">
                        Lengkap
                    </button>
                </div>
            </div>
        </div>

        <!-- Status Save Toast -->
        <div id="aclSaveToast" class="hidden px-4 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold"></div>

        <!-- 2. Tabs Jenis Hak Akses -->
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="px-4 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 bg-slate-50">
                <div class="flex items-center gap-1 text-xs">
                    <a href="{{ route('settings.access_control', ['role' => $selectedRole->id, 'tab' => 'menu']) }}"
                        class="px-4 py-2.5 rounded-t-lg font-bold border-b-2 {{ $activeTab === 'menu' ? 'border-slate-900 text-slate-900 bg-white' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                        Menu &amp; Tindakan
                    </a>
                    <a href="{{ route('settings.access_control', ['role' => $selectedRole->id, 'tab' => 'kolom']) }}"
                        class="px-4 py-2.5 rounded-t-lg font-bold border-b-2 {{ $activeTab === 'kolom' ? 'border-slate-900 text-slate-900 bg-white' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                        Kolom Tabel
                    </a>
                    <a href="{{ route('settings.access_control', ['role' => $selectedRole->id, 'tab' => 'blok']) }}"
                        class="px-4 py-2.5 rounded-t-lg font-bold border-b-2 {{ $activeTab === 'blok' ? 'border-slate-900 text-slate-900 bg-white' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                        Blok Dashboard
                    </a>
                </div>
                <div class="pb-2 text-[11px] text-slate-500">Auto-save aktif pada setiap saklar</div>
            </div>

            <div class="p-4">
                @if($activeTab === 'menu')
                    <div class="mb-3">
                        <input type="text" id="permSearch" oninput="filterPerms(this.value)" placeholder="Cari menu atau tindakan..."
                            class="w-full max-w-md px-3 py-2 rounded border border-slate-300 text-xs">
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($permissionCatalog as $groupName => $perms)
                            @php
                                $groupOn = collect(array_keys($perms))->filter(fn ($k) => !empty($profile->permissions[$k]))->count();
                            @endphp
                            <div class="perm-group border border-slate-200 rounded-lg overflow-hidden">
                                <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between text-xs">
                                    <span class="font-bold text-slate-900">{{ $groupName }}</span>
                                    <span class="text-[11px] font-mono text-slate-500">{{ $groupOn }} / {{ count($perms) }} menyala</span>
                                </div>
                                <div class="divide-y divide-slate-100">
                                    @foreach($perms as $permKey => $permLabel)
                                        @php $isOn = !empty($profile->permissions[$permKey]); @endphp
                                        <label class="perm-item px-3.5 py-2 flex items-center justify-between gap-2 text-xs hover:bg-slate-50 cursor-pointer">
                                            <div>
                                                <div class="font-medium text-slate-800">{{ $permLabel }}</div>
                                                <div class="text-[10px] font-mono text-slate-400">{{ $permKey }}</div>
                                            </div>
                                            <input type="checkbox" {{ $isOn ? 'checked' : '' }}
                                                onchange="confirmAclToggle(this, { role_id: {{ $selectedRole->id }}, action: 'permission', key: '{{ $permKey }}', value: this.checked }, @js($permLabel), @js($selectedRole->name))"
                                                class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                @elseif($activeTab === 'kolom')
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 text-xs">
                        <div class="md:col-span-4 border border-slate-200 rounded-lg overflow-hidden">
                            <div class="px-3 py-2.5 bg-slate-50 border-b border-slate-200 font-bold text-slate-800">Pilih Halaman / Tabel</div>
                            <div class="divide-y divide-slate-100">
                                @foreach($columnCatalog as $tKey => $tMeta)
                                    @php $hiddenCount = count($profile->hidden_columns[$tKey] ?? []); @endphp
                                    <a href="{{ route('settings.access_control', ['role' => $selectedRole->id, 'tab' => 'kolom', 'table' => $tKey]) }}"
                                        class="px-3 py-2.5 flex items-center justify-between hover:bg-slate-50 {{ $selectedTable === $tKey ? 'bg-slate-900 text-white font-bold' : 'text-slate-700' }}">
                                        <div>
                                            <div>{{ $tMeta['label'] }}</div>
                                            <div class="text-[10px] {{ $selectedTable === $tKey ? 'text-slate-300' : 'text-slate-400' }}">{{ $tMeta['group'] }}</div>
                                        </div>
                                        @if($hiddenCount > 0)
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-amber-500 text-white">{{ $hiddenCount }} tutup</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                            <div class="p-3 bg-slate-50 border-t border-slate-200">
                                <form action="{{ route('settings.access_control.toggle') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="role_id" value="{{ $selectedRole->id }}">
                                    <input type="hidden" name="action" value="reset_all_columns">
                                    <button type="submit" class="w-full py-1.5 rounded border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-[11px]">
                                        Kembalikan Semua Kolom ke Bawaan
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="md:col-span-8 border border-slate-200 rounded-lg overflow-hidden">
                            @php $tableInfo = $columnCatalog[$selectedTable]; @endphp
                            <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                                <span class="font-bold text-slate-900">Kolom di "{{ $tableInfo['label'] }}" untuk {{ $selectedRole->name }}</span>
                                <form action="{{ route('settings.access_control.toggle') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="role_id" value="{{ $selectedRole->id }}">
                                    <input type="hidden" name="action" value="reset_table_columns">
                                    <input type="hidden" name="table" value="{{ $selectedTable }}">
                                    <button type="submit" class="text-[11px] text-blue-600 font-semibold hover:underline">Tampilkan semua kolom halaman ini</button>
                                </form>
                            </div>
                            <div class="divide-y divide-slate-100">
                                @foreach($tableInfo['columns'] as $cKey => $cMeta)
                                    @php
                                        $isHidden = in_array($cKey, $profile->hidden_columns[$selectedTable] ?? [], true);
                                        $lockedByCost = !empty($cMeta['sensitive']) && $profile->lock_cost_margin;
                                    @endphp
                                    <div class="px-4 py-2.5 flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <span class="font-medium text-slate-800">{{ $cMeta['label'] }}</span>
                                            @if(!empty($cMeta['locked']))
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px]">selalu tampil</span>
                                            @endif
                                            @if(!empty($cMeta['sensitive']))
                                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">sensitif</span>
                                            @endif
                                            @if($lockedByCost)
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">dikunci oleh Kunci Modal</span>
                                            @endif
                                        </div>
                                        <input type="checkbox"
                                            {{ (!$isHidden && !$lockedByCost) ? 'checked' : '' }}
                                            {{ (!empty($cMeta['locked']) || $lockedByCost) ? 'disabled' : '' }}
                                            onchange="saveAclToggle({ role_id: {{ $selectedRole->id }}, action: 'column', table: '{{ $selectedTable }}', key: '{{ $cKey }}', value: this.checked })"
                                            class="w-4 h-4 rounded border-slate-300 text-emerald-600">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                @elseif($activeTab === 'blok')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                        @foreach($dashboardBlocks as $bKey => $bLabel)
                            @php $bOn = !array_key_exists($bKey, $profile->dashboard_blocks ?? []) || !empty($profile->dashboard_blocks[$bKey]); @endphp
                            <label class="p-3 border border-slate-200 rounded-lg flex items-center justify-between hover:bg-slate-50 cursor-pointer">
                                <div>
                                    <div class="font-bold text-slate-800">{{ $bLabel }}</div>
                                    <div class="text-[10px] font-mono text-slate-400">Blok: {{ $bKey }}</div>
                                </div>
                                <input type="checkbox" {{ $bOn ? 'checked' : '' }}
                                    onchange="saveAclToggle({ role_id: {{ $selectedRole->id }}, action: 'block', key: '{{ $bKey }}', value: this.checked })"
                                    class="w-4 h-4 rounded border-slate-300 text-emerald-600">
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 p-6 text-center text-xs text-slate-500">
            Belum ada peran staf (Apoteker / Kasir) yang terdaftar untuk diatur.
        </div>
    @endif
</div>

<!-- Modal Konfirmasi Perubahan Hak Akses -->
<div id="aclConfirmModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
    <div class="bg-white rounded-xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden text-xs">
        <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Konfirmasi Hak Akses</h3>
            <button type="button" onclick="cancelAclConfirm()" class="text-slate-400 hover:text-slate-700 text-lg font-bold cursor-pointer">&times;</button>
        </div>
        <div class="p-5 space-y-2">
            <p id="aclConfirmText" class="text-slate-700 leading-relaxed"></p>
            <p class="text-[11px] text-slate-500">Perubahan akan langsung berlaku untuk seluruh pengguna dengan peran tersebut.</p>
        </div>
        <div class="px-5 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2">
            <button type="button" onclick="cancelAclConfirm()" class="px-3.5 py-1.5 border border-slate-300 bg-white text-slate-700 rounded-md font-semibold hover:bg-slate-100 cursor-pointer">
                Tidak (Batal)
            </button>
            <button type="button" onclick="acceptAclConfirm()" class="px-4 py-1.5 bg-slate-900 text-white rounded-md font-semibold hover:bg-slate-800 cursor-pointer">
                Setuju &amp; Simpan
            </button>
        </div>
    </div>
</div>

<script>
    const ACL_TOGGLE_URL = '{{ route('settings.access_control.toggle') }}';
    const CSRF_TOKEN = '{{ csrf_token() }}';
    let pendingAclEl = null;
    let pendingAclPayload = null;

    function confirmAclToggle(el, payload, label, roleName) {
        pendingAclEl = el;
        pendingAclPayload = payload;
        const verb = payload.value ? 'mengaktifkan' : 'menonaktifkan';
        document.getElementById('aclConfirmText').innerHTML =
            `Apakah Anda setuju untuk <strong>${verb}</strong> akses menu <strong>${label}</strong> pada peran <strong>${roleName}</strong>?`;
        document.getElementById('aclConfirmModal').classList.remove('hidden');
    }

    function cancelAclConfirm() {
        if (pendingAclEl && pendingAclPayload) {
            pendingAclEl.checked = !pendingAclPayload.value;
        }
        pendingAclEl = null;
        pendingAclPayload = null;
        document.getElementById('aclConfirmModal').classList.add('hidden');
    }

    async function acceptAclConfirm() {
        const payload = pendingAclPayload;
        pendingAclEl = null;
        pendingAclPayload = null;
        document.getElementById('aclConfirmModal').classList.add('hidden');
        if (payload) {
            await saveAclToggle(payload);
        }
    }

    async function saveAclToggle(payload) {
        try {
            const res = await fetch(ACL_TOGGLE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                alert(data.message || 'Gagal menyimpan hak akses.');
                return;
            }
            const toast = document.getElementById('aclSaveToast');
            toast.innerText = 'Tersimpan: ' + data.message;
            toast.classList.remove('hidden');
        } catch (err) {
            alert('Terjadi kesalahan jaringan saat menyimpan hak akses.');
        }
    }

    async function toggleCostLock(roleId, lockValue) {
        await saveAclToggle({ role_id: roleId, action: 'lock_cost', value: lockValue });
        window.location.reload();
    }

    async function toggleMenuMode(roleId, mode) {
        await saveAclToggle({ role_id: roleId, action: 'menu_mode', value: mode });
        window.location.reload();
    }

    function filterPerms(q) {
        const query = q.toLowerCase().trim();
        document.querySelectorAll('.perm-group').forEach(grp => {
            let anyVisible = false;
            grp.querySelectorAll('.perm-item').forEach(item => {
                const match = query === '' || item.innerText.toLowerCase().includes(query);
                item.style.display = match ? 'flex' : 'none';
                if (match) anyVisible = true;
            });
            grp.style.display = anyVisible ? 'block' : 'none';
        });
    }
</script>
@endsection
