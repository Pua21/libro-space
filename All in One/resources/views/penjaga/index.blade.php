@extends('layouts.app')

@section('title', 'Data Penjaga')

@section('content')
<!-- TOP HEADER BAR -->
<header class="bg-white rounded-3xl p-4 lg:px-6 flex items-center justify-between gap-4 glass-card mb-6">
    <div class="relative flex-1 max-w-lg">
        <i class="bi bi-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
        <input type="text" 
               id="globalPenjagaSearch"
               onkeyup="liveFilterPenjaga()"
               placeholder="Cari fitur, buku, staf..." 
               class="w-full bg-[#f8fafc] border border-gray-100 rounded-full pl-11 pr-4 py-2 text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20 focus:border-[#554fed] transition-all">
    </div>

    <div class="flex items-center gap-3">
        <button class="relative w-10 h-10 rounded-full bg-[#f8fafc] hover:bg-gray-100 flex items-center justify-center text-gray-600 transition-all border border-gray-100">
            <i class="bi bi-bell text-base"></i>
            <span class="absolute top-2 right-2 w-2 h-2 bg-[#f43f5e] rounded-full ring-2 ring-white"></span>
        </button>

        <div class="flex items-center gap-3 pl-2 pr-3 py-1.5 rounded-full bg-[#f8fafc] border border-gray-100 hover:bg-gray-50 transition-all cursor-pointer">
            <img src="{{ asset('images/avatar-admin.png') }}" 
                 alt="Admin" 
                 class="w-8 h-8 rounded-full object-cover ring-2 ring-indigo-100">
            <div class="text-left hidden sm:block">
                <p class="text-xs font-bold text-[#1e293b] leading-tight">Admin Perpustakaan</p>
                <p class="text-[10px] text-[#64748b] font-medium">Administrator Utama</p>
            </div>
            <i class="bi bi-chevron-down text-[10px] text-gray-400 ml-1"></i>
        </div>
    </div>
</header>

<!-- PAGE TITLE & ACTIONS -->
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-[#1e293b] tracking-tight">Data Penjaga</h2>
        <p class="text-xs text-[#64748b] font-medium mt-0.5">Manajemen akun staf, penjaga sirkulasi, dan hak akses sistem</p>
    </div>

    <button onclick="document.getElementById('addPenjagaModal').classList.remove('hidden')" class="bg-[#554fed] hover:bg-[#4338ca] text-white text-xs font-bold px-5 py-2.5 rounded-full flex items-center gap-1.5 shadow-md shadow-indigo-500/20 transition-all">
        <i class="bi bi-person-plus text-sm"></i>
        <span>+ Tambah Penjaga</span>
    </button>
</div>

<!-- 3 METRIC CARDS -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
    <!-- Total Penjaga -->
    <div class="bg-white rounded-3xl p-5 glass-card flex items-center justify-between">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-[#eff1fe] text-[#554fed] flex items-center justify-center text-xl">
                <i class="bi bi-person-badge"></i>
            </div>
            <div>
                <p class="text-xs text-[#64748b] font-medium">Total Penjaga</p>
                <h3 class="text-2xl font-extrabold text-[#1e293b] tracking-tight"><span id="metricTotalPenjaga">{{ $stats['total'] }}</span> <span class="text-xs font-normal text-gray-500">Penjaga</span></h3>
            </div>
        </div>
        <span class="text-[11px] font-semibold text-[#554fed] bg-[#eef2ff] px-3 py-1 rounded-full">Total Staf</span>
    </div>

    <!-- Penjaga Aktif -->
    <div class="bg-white rounded-3xl p-5 glass-card flex items-center justify-between">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-[#ecfdf5] text-[#10b981] flex items-center justify-center text-xl">
                <i class="bi bi-shield-check"></i>
            </div>
            <div>
                <p class="text-xs text-[#64748b] font-medium">Penjaga Aktif</p>
                <h3 class="text-2xl font-extrabold text-[#1e293b] tracking-tight"><span id="metricAktifPenjaga">{{ $stats['aktif'] }}</span> <span class="text-xs font-normal text-gray-500">Aktif</span></h3>
            </div>
        </div>
        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#10b981] bg-[#ecfdf5] px-3 py-1 rounded-full border border-[#d1fae5]">
            <span class="w-1.5 h-1.5 rounded-full bg-[#10b981]"></span> Terverifikasi
        </span>
    </div>

    <!-- Sedang Bertugas -->
    <div class="bg-white rounded-3xl p-5 glass-card flex items-center justify-between">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-[#fffbeb] text-[#f59e0b] flex items-center justify-center text-xl">
                <i class="bi bi-clock"></i>
            </div>
            <div>
                <p class="text-xs text-[#64748b] font-medium">Sedang Bertugas</p>
                <h3 class="text-2xl font-extrabold text-[#1e293b] tracking-tight"><span id="metricOnlinePenjaga">{{ $stats['online'] }}</span> <span class="text-xs font-normal text-gray-500">Online Saat Ini</span></h3>
            </div>
        </div>
        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#0d9488] bg-[#f0fdfa] px-3 py-1 rounded-full border border-[#ccfbf1]">
            <span class="w-1.5 h-1.5 rounded-full bg-[#0d9488]"></span> Shift Pagi
        </span>
    </div>
</div>

<!-- SEARCH & FILTER -->
<div class="bg-white rounded-3xl p-4 glass-card flex flex-wrap items-center gap-3 mb-6">
    <div class="relative flex-1 min-w-[240px]">
        <i class="bi bi-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
        <input type="text" 
               id="filterPenjagaInput"
               onkeyup="liveFilterPenjaga()"
               placeholder="Cari nama penjaga, username, atau email..." 
               class="w-full bg-[#f8fafc] border border-gray-100 rounded-full pl-10 pr-4 py-2 text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20">
    </div>

    <select id="filterPenjagaRole" onchange="liveFilterPenjaga()" class="bg-[#f8fafc] border border-gray-100 text-xs rounded-full px-4 py-2 text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20 cursor-pointer">
        <option value="">Peran / Role: Semua</option>
        <option value="Kepala Sirkulasi">Kepala Sirkulasi</option>
        <option value="Staf Inventaris & Katalog">Staf Inventaris & Katalog</option>
        <option value="Staf Peminjaman & Layanan">Staf Peminjaman & Layanan</option>
        <option value="Staf Pengembalian & Denda">Staf Pengembalian & Denda</option>
        <option value="Penjaga Arsip">Penjaga Arsip</option>
        <option value="Staf Layanan Referensi">Staf Layanan Referensi</option>
    </select>

    <select id="filterPenjagaStatus" onchange="liveFilterPenjaga()" class="bg-[#f8fafc] border border-gray-100 text-xs rounded-full px-4 py-2 text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20 cursor-pointer">
        <option value="">Status: Semua</option>
        <option value="Aktif">Aktif</option>
        <option value="Nonaktif">Nonaktif</option>
    </select>

    <button onclick="resetPenjagaFilters()" class="bg-[#f8fafc] hover:bg-gray-100 border border-gray-200 text-[#64748b] text-xs font-semibold px-4 py-2 rounded-full flex items-center gap-1.5 transition-all">
        <i class="bi bi-arrow-clockwise"></i>
        <span>Reset</span>
    </button>
</div>

<!-- MAIN GRID (Table & Quick Action) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start mb-6">
    
    <!-- LEFT: Table (12 cols) -->
    <div class="lg:col-span-12 bg-white rounded-3xl p-6 glass-card">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100">
            <div>
                <h3 class="text-sm font-bold text-[#1e293b]">Daftar Akun Penjaga</h3>
                <p class="text-[11px] text-[#64748b] mt-0.5">{{ count($penjagaList) }} akun staf terdaftar dalam sistem perpustakaan</p>
            </div>
            <select id="sortPenjagaSelect" onchange="sortPenjagaTable(this.value)" class="bg-[#f8fafc] border border-gray-100 text-xs rounded-full px-3 py-1.5 text-gray-700 focus:outline-none cursor-pointer">
                <option value="terbaru">Urutkan: Terbaru Aktif</option>
                <option value="nama">Nama A-Z</option>
                <option value="role">Role / Jabatan</option>
            </select>
        </div>

        <div class="overflow-x-auto">
            <table id="penjagaTable" class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[#64748b] font-semibold border-b border-gray-100">
                        <th class="pb-3.5 pl-2">Penjaga</th>
                        <th class="pb-3.5">Username</th>
                        <th class="pb-3.5">Email</th>
                        <th class="pb-3.5">Terakhir Login</th>
                        <th class="pb-3.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($penjagaList as $idx => $penjaga)
                    <tr class="penjaga-row hover:bg-slate-50/80 transition-colors"
                        data-nama="{{ $penjaga['nama'] }}"
                        data-username="{{ $penjaga['username'] }}"
                        data-email="{{ $penjaga['email'] }}"
                        data-role="{{ $penjaga['role'] }}"
                        data-status="{{ $penjaga['status'] }}"
                        data-avatar="{{ asset($penjaga['avatar']) }}">
                        <!-- Penjaga & Role -->
                        <td class="py-4 pl-2">
                            <div class="flex items-center gap-3">
                                @include('partials.avatar', [
                                    'name' => $penjaga['nama'],
                                    'avatar' => $penjaga['avatar'] ?? null,
                                    'size' => 'w-10 h-10',
                                    'textSize' => 'text-xs'
                                ])
                                <div>
                                    <p class="font-bold text-[#1e293b] text-xs leading-snug penjaga-nama-text">{{ $penjaga['nama'] }}</p>
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-semibold text-[#554fed] bg-[#eef2ff] penjaga-role-text">
                                        {{ $penjaga['role'] }}
                                    </span>
                                </div>
                            </div>
                        </td>

                        <!-- Username -->
                        <td class="py-4 text-[#475569] font-medium font-mono text-[11px] penjaga-user-text">
                            {{ $penjaga['username'] }}
                        </td>

                        <!-- Email -->
                        <td class="py-4 text-[#64748b] penjaga-email-text">
                            {{ $penjaga['email'] }}
                        </td>

                        <!-- Terakhir Login -->
                        <td class="py-4 text-[#64748b]">
                            {{ $penjaga['terakhir_login'] }}
                        </td>

                        <!-- Status -->
                        <td class="py-4 text-center">
                            @if($penjaga['status'] == 'Aktif')
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold text-[#10b981] bg-[#ecfdf5] border border-[#d1fae5]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#10b981]"></span>
                                Aktif
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold text-[#ef4444] bg-[#fef2f2] border border-[#fee2e2]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#ef4444]"></span>
                                Nonaktif
                            </span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="flex items-center justify-between pt-4 mt-4 border-t border-gray-100 text-xs text-[#64748b]">
            <p>Menampilkan <span class="font-semibold text-[#1e293b]" id="penjagaVisibleRange">0</span> dari <span class="font-semibold text-[#1e293b]" id="penjagaTotalCount">{{ count($penjagaList) }}</span> penjaga</p>
            <div id="penjagaPagination" class="flex items-center gap-1.5"></div>
        </div>
    </div>

</div>

<!-- BOTTOM INFO FOOTER -->
<div class="flex flex-wrap items-center justify-between gap-4 text-xs text-[#64748b] pt-2 border-t border-gray-200/60">
    <div class="flex items-center gap-2">
        <i class="bi bi-shield-check text-[#10b981]"></i>
        <span>Semua pergantian kata sandi dan hak akses dicatat dalam <a href="{{ route('log.index') }}" class="text-[#554fed] font-semibold hover:underline">Log Aktivitas Keamanan</a>.</span>
    </div>
    <div>
        <span>Perpustakaan SIM v3.4 • Desain Serene Codex</span>
    </div>
</div>

<!-- MODAL TAMBAH PETUGAS -->
<div id="addPenjagaModal" class="hidden fixed inset-0 z-50 bg-black/40 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg p-6 shadow-2xl animate-in fade-in zoom-in duration-200">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-[#554fed] flex items-center justify-center text-lg">
                    <i class="bi bi-person-plus"></i>
                </div>
                <div>
                    <h3 class="font-bold text-[#1e293b] text-base">Tambah Akun Penjaga Baru</h3>
                    <p class="text-xs text-[#64748b]">Daftarkan staf pengelola dan tetapkan hak akses sirkulasi</p>
                </div>
            </div>
            <button onclick="document.getElementById('addPenjagaModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-500 flex items-center justify-center">
                <i class="bi bi-x-lg text-xs"></i>
            </button>
        </div>
        <form onsubmit="handleAddNewPenjaga(event)" class="space-y-4 text-xs">
            <div>
                <label class="block font-semibold text-[#1e293b] mb-1.5">Nama Lengkap & Gelar</label>
                <input type="text" id="addPenjagaNama" placeholder="Contoh: Hendra Kusuma, S.I.Pust" required 
                       class="w-full bg-[#f8fafc] border border-gray-200 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-[#1e293b] mb-1.5">Username Akun</label>
                    <input type="text" id="addPenjagaUsername" placeholder="Contoh: hendra.k" required 
                           class="w-full bg-[#f8fafc] border border-gray-200 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20">
                </div>
                <div>
                    <label class="block font-semibold text-[#1e293b] mb-1.5">Peran / Role</label>
                    <select id="addPenjagaRole" class="w-full bg-[#f8fafc] border border-gray-200 rounded-xl px-3 py-2.5 focus:outline-none">
                        <option>Kepala Sirkulasi</option>
                        <option>Staf Inventaris & Katalog</option>
                        <option>Staf Peminjaman & Layanan</option>
                        <option>Staf Pengembalian & Denda</option>
                        <option>Penjaga Arsip</option>
                        <option>Staf Layanan Referensi</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-[#1e293b] mb-1.5">Email Kedinasan</label>
                <input type="email" id="addPenjagaEmail" placeholder="nama@perpustakaan.go.id" required 
                       class="w-full bg-[#f8fafc] border border-gray-200 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20">
            </div>
            <div>
                <label class="block font-semibold text-[#1e293b] mb-1.5">Password Akun</label>
                <div class="relative">
                    <input type="password" id="addPenjagaPassword" minlength="4" placeholder="Minimal 4 karakter..." required 
                           class="w-full bg-[#f8fafc] border border-gray-200 rounded-xl px-3.5 py-2.5 pr-10 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20">
                    <button type="button" onclick="const i = document.getElementById('addPenjagaPassword'); i.type = i.type === 'password' ? 'text' : 'password'; this.querySelector('i').classList.toggle('bi-eye'); this.querySelector('i').classList.toggle('bi-eye-slash');" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                        <i class="bi bi-eye text-sm"></i>
                    </button>
                </div>
            </div>
            <div class="pt-4 flex items-center justify-end gap-3 border-t border-gray-100 mt-6">
                <button type="button" onclick="document.getElementById('addPenjagaModal').classList.add('hidden')" class="px-5 py-2.5 rounded-full border border-gray-200 text-gray-600 font-semibold hover:bg-gray-50 transition-colors">
                    Batal
                </button>
                <button type="submit" class="bg-[#554fed] hover:bg-[#4338ca] text-white font-bold px-6 py-2.5 rounded-full shadow-md shadow-indigo-500/20 transition-all flex items-center gap-1.5">
                    <i class="bi bi-check-lg"></i>
                    <span>Buat Akun Penjaga</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let activePenjagaEmail = "budi.santoso@perpustakaan.go.id";

    let penjagaPaginator = null;

    document.addEventListener('DOMContentLoaded', function () {
        penjagaPaginator = window.createTablePaginator({
            rowSelector: '.penjaga-row',
            paginationId: 'penjagaPagination',
            visibleCountId: 'penjagaVisibleRange',
            totalCountId: 'penjagaTotalCount',
            perPage: 10,
            filterFn: function (row) {
                const query = (document.getElementById('filterPenjagaInput')?.value || document.getElementById('globalPenjagaSearch')?.value || '').toLowerCase();
                const role = (document.getElementById('filterPenjagaRole')?.value || '').toLowerCase();
                const status = (document.getElementById('filterPenjagaStatus')?.value || '').toLowerCase();

                const nama = (row.getAttribute('data-nama') || '').toLowerCase();
                const username = (row.getAttribute('data-username') || '').toLowerCase();
                const email = (row.getAttribute('data-email') || '').toLowerCase();
                const rRole = (row.getAttribute('data-role') || '').toLowerCase();
                const rStatus = (row.getAttribute('data-status') || '').toLowerCase();

                const matchQuery = nama.includes(query) || username.includes(query) || email.includes(query);
                const matchRole = !role || rRole.includes(role);
                const matchStatus = !status || rStatus.includes(status);
                return matchQuery && matchRole && matchStatus;
            }
        });
    });

    function liveFilterPenjaga() {
        if (penjagaPaginator) {
            penjagaPaginator.refresh(true);
        }
    }

    function resetPenjagaFilters() {
        document.getElementById('filterPenjagaInput').value = '';
        document.getElementById('filterPenjagaRole').value = '';
        document.getElementById('filterPenjagaStatus').value = '';
        liveFilterPenjaga();
        showToast('Filter pencarian direset.');
    }

    function selectPenjagaForReset(row) {
        document.querySelectorAll('.penjaga-row').forEach(r => r.classList.remove('bg-[#fcfaff]'));
        row.classList.add('bg-[#fcfaff]');

        const nama = row.getAttribute('data-nama');
        const username = row.getAttribute('data-username');
        const email = row.getAttribute('data-email');
        const avatar = row.getAttribute('data-avatar');
        activePenjagaEmail = email;

        const words = (nama || '').trim().split(/\s+/).slice(0, 2);
        const inisial = words.map(w => w[0] || '').join('').toUpperCase() || 'P';
        const photoEl = document.getElementById('resetAvatar');
        const initialEl = document.getElementById('resetAvatarInitial');

        if (initialEl) initialEl.textContent = inisial;

        const isRealPhoto = avatar && !avatar.includes('avatar-') && (avatar.startsWith('data:') || avatar.includes('storage') || avatar.includes('upload'));
        if (isRealPhoto && photoEl) {
            photoEl.src = avatar;
            photoEl.classList.remove('hidden');
            if (initialEl) initialEl.classList.add('hidden');
        } else if (photoEl) {
            photoEl.classList.add('hidden');
            if (initialEl) initialEl.classList.remove('hidden');
        }

        document.getElementById('resetNama').textContent = nama;
        document.getElementById('resetUsername').textContent = username;
        document.getElementById('resetEmailNotifyDesc').textContent = `Kredensial baru akan otomatis dikirimkan ke ${email}`;

        regenerateRandomPassword();
        showToast(`Memilih ${nama} untuk aksi reset kata sandi.`, 'info');
    }

    function regenerateRandomPassword() {
        const chars = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789!@#$%&*";
        let newPass = "Perpus#" + Math.floor(1000 + Math.random() * 9000) + "!" + chars.charAt(Math.floor(Math.random() * chars.length)) + chars.charAt(Math.floor(Math.random() * chars.length));
        document.getElementById('tempPasswordInput').value = newPass;
    }

    function copyTempPassword() {
        const pass = document.getElementById('tempPasswordInput').value;
        navigator.clipboard?.writeText(pass);
        showToast('Kata sandi acak berhasil disalin ke clipboard!');
    }

    async function handleExecuteResetPassword() {
        const btn = document.getElementById('btnResetPassword');
        const nama = document.getElementById('resetNama').textContent;
        const username = document.getElementById('resetUsername').textContent;
        const pass = document.getElementById('tempPasswordInput').value;

        btn.disabled = true;
        btn.innerHTML = `<span class="inline-block animate-spin mr-1"><i class="bi bi-arrow-repeat"></i></span> Memproses...`;

        try {
            const res = await window.apiRequest('/data-penjaga/reset-password', 'POST', {
                username,
                new_password: pass
            });
            showToast(res.message || `Kata sandi untuk ${nama} berhasil direset!`);
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = `<i class="bi bi-arrow-repeat"></i> <span>Reset Password</span>`;
        }
    }

    function sortPenjagaTable(criterion) {
        const tbody = document.querySelector('#penjagaTable tbody');
        const rows = Array.from(tbody.querySelectorAll('.penjaga-row'));

        if (criterion === 'nama') {
            rows.sort((a, b) => a.getAttribute('data-nama').localeCompare(b.getAttribute('data-nama')));
        } else if (criterion === 'role') {
            rows.sort((a, b) => a.getAttribute('data-role').localeCompare(b.getAttribute('data-role')));
        } else {
            // Default reverse
            rows.reverse();
        }

        rows.forEach(r => tbody.appendChild(r));
        showToast(`Daftar penjaga diurutkan berdasarkan ${criterion}.`, 'info');
    }

    async function handleAddNewPenjaga(e) {
        e.preventDefault();
        const nama = document.getElementById('addPenjagaNama').value;
        const username = document.getElementById('addPenjagaUsername').value;
        const role = document.getElementById('addPenjagaRole').value;
        const email = document.getElementById('addPenjagaEmail').value;
        const password = document.getElementById('addPenjagaPassword').value;

        try {
            const res = await window.apiRequest('/data-penjaga', 'POST', {
                nama, username, role, email, password
            });
            document.getElementById('addPenjagaModal').classList.add('hidden');
            showToast(res.message || `Akun penjaga baru "${nama}" berhasil dibuat!`);
            window.location.reload();
        } catch (err) {
            showToast(err.message, 'error');
        }
    }
</script>
@endpush

