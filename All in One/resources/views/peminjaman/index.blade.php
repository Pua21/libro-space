@extends('layouts.app')

@section('title', 'Data Peminjaman')

@section('content')
<!-- TOP HEADER BAR -->
<header class="bg-white rounded-3xl p-4 lg:px-6 flex items-center justify-between gap-4 glass-card mb-6">
    <div class="relative flex-1 max-w-lg">
        <i class="bi bi-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
        <input type="text" 
               id="globalPeminjamanSearch"
               onkeyup="liveFilterPeminjaman()"
               placeholder="Pencarian umum sistem..." 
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
                <p class="text-[10px] text-[#64748b] font-medium">Super Administrator</p>
            </div>
            <i class="bi bi-chevron-down text-[10px] text-gray-400 ml-1"></i>
        </div>
    </div>
</header>

<!-- PAGE TITLE & ACTIONS -->
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-[#1e293b] tracking-tight">Data Peminjaman</h2>
        <p class="text-xs text-[#64748b] font-medium mt-0.5">Semua transaksi peminjaman buku perpustakaan aktif dan riwayat sirkulasi</p>
    </div>

    <div class="flex items-center gap-3">
        <button onclick="exportPeminjamanData()" class="bg-white hover:bg-gray-50 border border-gray-200 text-xs font-semibold text-[#1e293b] px-4 py-2.5 rounded-full flex items-center gap-2 shadow-sm transition-all">
            <i class="bi bi-download text-gray-600"></i>
            <span>Ekspor Data</span>
        </button>

        <button onclick="document.getElementById('addPeminjamanModal').classList.remove('hidden')" class="bg-[#554fed] hover:bg-[#4338ca] text-white text-xs font-bold px-5 py-2.5 rounded-full flex items-center gap-1.5 shadow-md shadow-indigo-500/20 transition-all">
            <i class="bi bi-plus-lg"></i>
            <span>Tambah Transaksi</span>
        </button>
    </div>
</div>

<!-- FILTERS & TABS -->
<div class="bg-white rounded-3xl p-4 glass-card flex flex-wrap items-center justify-between gap-4 mb-6">
    <!-- Tabs: Semua, Dipinjam, Kembali -->
    <div class="flex items-center gap-2" id="loanFilterTabs">
        <button onclick="setLoanStatusFilter('', this)" class="loan-tab-btn bg-[#554fed] text-white text-xs font-semibold px-4 py-2 rounded-full shadow-sm transition-all">
            Semua <span class="ml-1 opacity-90">{{ $counts['semua'] }}</span>
        </button>
        <button onclick="setLoanStatusFilter('Dipinjam', this)" class="loan-tab-btn bg-[#fef9c3] hover:bg-amber-100 text-[#ca8a04] text-xs font-semibold px-4 py-2 rounded-full transition-colors flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-[#ca8a04]"></span>
            Dipinjam <span class="opacity-90">{{ $counts['dipinjam'] }}</span>
        </button>
        <button onclick="setLoanStatusFilter('Kembali', this)" class="loan-tab-btn bg-[#ecfdf5] hover:bg-emerald-100 text-[#10b981] text-xs font-semibold px-4 py-2 rounded-full transition-colors flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-[#10b981]"></span>
            Kembali <span class="opacity-90">{{ $counts['kembali'] }}</span>
        </button>
    </div>

    <!-- Date Range & Search -->
    <div class="flex flex-wrap items-center gap-3">
        <div class="relative">
            <select id="peminjamanMonthFilter" onchange="liveFilterPeminjaman()" class="appearance-none bg-[#f8fafc] border border-gray-100 rounded-full pl-9 pr-8 py-2 text-xs text-gray-700 cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#554fed]/20">
                <option value="">Bulan: Semua</option>
                <option value="01">Januari</option>
                <option value="02">Februari</option>
                <option value="03">Maret</option>
                <option value="04">April</option>
                <option value="05">Mei</option>
                <option value="06">Juni</option>
                <option value="07">Juli</option>
                <option value="08">Agustus</option>
                <option value="09">September</option>
                <option value="10">Oktober</option>
                <option value="11">November</option>
                <option value="12">Desember</option>
            </select>
            <i class="bi bi-calendar-month absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
            <i class="bi bi-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-gray-400 pointer-events-none"></i>
        </div>

        <div class="relative">
            <select id="peminjamanYearFilter" onchange="liveFilterPeminjaman()" class="appearance-none bg-[#f8fafc] border border-gray-100 rounded-full pl-9 pr-8 py-2 text-xs text-gray-700 cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#554fed]/20">
                <option value="">Tahun: Semua</option>
                <option value="2026">2026</option>
                <option value="2025">2025</option>
            </select>
            <i class="bi bi-calendar absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
            <i class="bi bi-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-gray-400 pointer-events-none"></i>
        </div>

        <div class="relative">
            <select id="peminjamanCatFilter" onchange="liveFilterPeminjaman()" class="appearance-none bg-[#f8fafc] border border-gray-100 rounded-full pl-9 pr-8 py-2 text-xs text-gray-700 cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#554fed]/20">
                <option value="">Kategori Buku: Semua</option>
                <option value="Novel">Novel</option>
                <option value="Sastra">Sastra</option>
                <option value="Pengembangan Diri">Pengembangan Diri</option>
                <option value="Fiksi Sejarah">Fiksi Sejarah</option>
                <option value="Sejarah & Sains">Sejarah & Sains</option>
            </select>
            <i class="bi bi-filter absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
            <i class="bi bi-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-gray-400 pointer-events-none"></i>
        </div>

        <div class="relative min-w-[200px]">
            <i class="bi bi-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
            <input type="text" 
                   id="peminjamanSearchInput"
                   onkeyup="liveFilterPeminjaman()"
                   placeholder="Cari anggota, buku..." 
                   class="w-full bg-[#f8fafc] border border-gray-100 rounded-full pl-10 pr-4 py-2 text-xs text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20">
        </div>
    </div>
</div>

<!-- MAIN GRID (Table & Editor Panel) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    
    <!-- LEFT: Table (12 cols) -->
    <div class="lg:col-span-12 bg-white rounded-3xl p-6 glass-card">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <i class="bi bi-journal-text text-[#554fed] text-lg"></i>
                <h3 class="text-sm font-bold text-[#1e293b]">Daftar Sirkulasi Aktif</h3>
            </div>
            <span class="text-[11px] text-[#64748b]">Diperbarui 3 menit yang lalu</span>
        </div>

        <div class="overflow-x-auto">
            <table id="peminjamanTable" class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[#64748b] font-semibold border-b border-gray-100">
                        <th class="pb-3.5 pl-2">Kode</th>
                        <th class="pb-3.5">Anggota</th>
                        <th class="pb-3.5">Buku Dipinjam</th>
                        <th class="pb-3.5">Tgl Pinjam</th>
                        <th class="pb-3.5">Jatuh Tempo</th>
                        <th class="pb-3.5 text-center">Status</th>
                        <th class="pb-3.5">Penjaga</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @foreach($sirkulasiList as $idx => $item)
                    <tr class="sirkulasi-row hover:bg-slate-50/80 transition-colors"
                        data-bulan="{{ substr($item['tgl_pinjam_raw'] ?? '', 5, 2) }}"
                        data-tahun="{{ substr($item['tgl_pinjam_raw'] ?? '', 0, 4) }}"
                        data-kode="{{ $item['kode'] }}"
                        data-anggota="{{ $item['anggota'] }}"
                        data-no-anggota="{{ $item['no_anggota'] }}"
                        data-judul="{{ $item['judul'] }}"
                        data-kode-buku="{{ $item['kode_buku'] }}"
                        data-cover="{{ asset($item['cover']) }}"
                        data-pinjam="{{ $item['tgl_pinjam'] }}"
                        data-tempo="{{ $item['jatuh_tempo'] }}"
                        data-status="{{ $item['status'] }}"
                        data-petugas="{{ $item['petugas'] }}">
                        <!-- Kode -->
                        <td class="py-4 pl-2 font-bold text-[#554fed] row-kode-text">
                            {{ $item['kode'] }}
                        </td>

                        <!-- Anggota -->
                        <td class="py-4">
                            <div class="flex items-center gap-2.5">
                                @include('partials.avatar', [
                                    'name' => $item['anggota'],
                                    'avatar' => $item['avatar'] ?? null,
                                    'size' => 'w-8 h-8',
                                    'textSize' => 'text-[11px]'
                                ])
                                <div>
                                    <p class="font-bold text-[#1e293b] leading-tight row-anggota-text">{{ $item['anggota'] }}</p>
                                    <p class="text-[10px] text-[#64748b] font-mono">{{ $item['no_anggota'] }}</p>
                                </div>
                            </div>
                        </td>

                        <!-- Buku Dipinjam -->
                        <td class="py-4">
                            <div class="flex items-center gap-2.5">
                                <img src="{{ asset($item['cover']) }}" 
                                     alt="{{ $item['judul'] }}" 
                                     class="w-7 h-10 object-cover rounded shadow-sm border border-gray-100 row-cover-img">
                                <div>
                                    <p class="font-bold text-[#1e293b] leading-tight row-judul-text">{{ $item['judul'] }}</p>
                                    <p class="text-[10px] text-[#64748b] font-mono">{{ $item['kode_buku'] }}</p>
                                </div>
                            </div>
                        </td>

                        <!-- Tgl Pinjam -->
                        <td class="py-4 text-[#64748b] row-pinjam-text">
                            {{ $item['tgl_pinjam'] }}
                        </td>

                        <!-- Jatuh Tempo -->
                        <td class="py-4 row-tempo-cell">
                            @if($item['status'] == 'Terlambat')
                            <p class="font-bold text-[#ef4444] leading-tight row-tempo-text">{{ $item['jatuh_tempo'] }}</p>
                            <p class="text-[10px] text-[#ef4444] font-medium">{{ $item['keterangan'] }}</p>
                            @else
                            <p class="text-[#1e293b] font-medium row-tempo-text">{{ $item['jatuh_tempo'] }}</p>
                            @endif
                        </td>

                        <!-- Status -->
                        <td class="py-4 text-center row-status-cell">
                            @if($item['status'] == 'Dipinjam')
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold text-[#f59e0b] bg-[#fffbeb] border border-[#fef3c7]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#f59e0b]"></span>
                                Dipinjam
                            </span>
                            @elseif($item['status'] == 'Kembali')
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold text-[#10b981] bg-[#ecfdf5] border border-[#d1fae5]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#10b981]"></span>
                                Kembali
                            </span>
                            @elseif($item['status'] == 'Terlambat')
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold text-[#ef4444] bg-[#fef2f2] border border-[#fee2e2]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#ef4444]"></span>
                                Terlambat
                            </span>
                            @endif
                        </td>

                        <!-- Petugas -->
                        <td class="py-4 text-[#64748b] font-medium">
                            {{ $item['petugas'] }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="flex items-center justify-between pt-4 mt-4 border-t border-gray-100 text-xs text-[#64748b]">
            <p>Menampilkan <span class="font-semibold text-[#1e293b]" id="peminjamanVisibleCount">0</span> dari <span class="font-semibold text-[#1e293b]" id="peminjamanTotalCount">{{ count($sirkulasiList) }}</span> transaksi</p>
            <div id="peminjamanPagination" class="flex items-center gap-1.5"></div>
        </div>
    </div>

</div>

<!-- MODAL TAMBAH TRANSAKSI -->
<div id="addPeminjamanModal" class="hidden fixed inset-0 z-50 bg-black/40 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl w-full max-w-lg p-6 shadow-2xl animate-in fade-in zoom-in duration-200">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-[#554fed] flex items-center justify-center text-lg">
                    <i class="bi bi-journal-plus"></i>
                </div>
                <div>
                    <h3 class="font-bold text-[#1e293b] text-base">Buat Transaksi Peminjaman Baru</h3>
                    <p class="text-xs text-[#64748b]">Catat data peminjaman buku ke anggota perpustakaan</p>
                </div>
            </div>
            <button onclick="document.getElementById('addPeminjamanModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-500 flex items-center justify-center">
                <i class="bi bi-x-lg text-xs"></i>
            </button>
        </div>
        <form onsubmit="handleAddNewPeminjaman(event)" class="space-y-4 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-[#1e293b] mb-1.5">Anggota Peminjam</label>
                    <select id="newLoanAnggotaId" required class="w-full bg-[#f8fafc] border border-gray-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20">
                        @foreach($anggotaOptions as $agt)
                            <option value="{{ $agt['id'] }}">{{ $agt['nama'] }} ({{ $agt['no_anggota'] }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-[#1e293b] mb-1.5">Buku Dipinjam</label>
                    <select id="newLoanBukuId" required class="w-full bg-[#f8fafc] border border-gray-200 rounded-xl px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20">
                        @foreach($bukuOptions as $bk)
                            <option value="{{ $bk->id }}">{{ $bk->judul }} ({{ $bk->kode_buku }} - Stok: {{ $bk->stok_tersedia }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-[#1e293b] mb-1.5">Tanggal Pinjam</label>
                    <input type="date" id="newLoanTglPinjam" value="{{ date('Y-m-d') }}" required class="w-full bg-[#f8fafc] border border-gray-200 rounded-xl px-3.5 py-2.5 focus:outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-[#1e293b] mb-1.5">Jatuh Tempo</label>
                    <input type="date" id="newLoanTglTempo" value="{{ date('Y-m-d', strtotime('+7 days')) }}" required class="w-full bg-[#f8fafc] border border-gray-200 rounded-xl px-3.5 py-2.5 focus:outline-none">
                </div>
            </div>
            <div class="pt-4 flex items-center justify-end gap-3 border-t border-gray-100 mt-6">
                <button type="button" onclick="document.getElementById('addPeminjamanModal').classList.add('hidden')" class="px-5 py-2.5 rounded-full border border-gray-200 text-gray-600 font-semibold hover:bg-gray-50 transition-colors">
                    Batal
                </button>
                <button type="submit" class="bg-[#554fed] hover:bg-[#4338ca] text-white font-bold px-6 py-2.5 rounded-full shadow-md shadow-indigo-500/20 transition-all flex items-center gap-1.5">
                    <i class="bi bi-check-lg"></i>
                    <span>Simpan Transaksi</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let activeEditorRow = document.querySelector('.sirkulasi-row[data-kode="PJ-002"]') || document.querySelector('.sirkulasi-row');
    let activeLoanStatusFilter = '';

    function setLoanStatusFilter(status, btn) {
        activeLoanStatusFilter = status.toLowerCase();
        document.querySelectorAll('#loanFilterTabs button').forEach(b => {
            b.classList.remove('bg-[#554fed]', 'text-white');
            b.classList.add('bg-[#f8fafc]', 'text-[#64748b]');
        });
        btn.classList.remove('bg-[#f8fafc]', 'text-[#64748b]');
        btn.classList.add('bg-[#554fed]', 'text-white');

        liveFilterPeminjaman();
        showToast(status ? `Menampilkan status: ${status}` : 'Menampilkan semua transaksi peminjaman.', 'info');
    }

    let peminjamanPaginator = null;

    document.addEventListener('DOMContentLoaded', function () {
        peminjamanPaginator = window.createTablePaginator({
            rowSelector: '.sirkulasi-row',
            paginationId: 'peminjamanPagination',
            visibleCountId: 'peminjamanVisibleCount',
            totalCountId: 'peminjamanTotalCount',
            perPage: 10,
            filterFn: function (row) {
                const query = (document.getElementById('peminjamanSearchInput')?.value || document.getElementById('globalPeminjamanSearch')?.value || '').toLowerCase();
                const cat = (document.getElementById('peminjamanCatFilter')?.value || '').toLowerCase();
                const bulan = document.getElementById('peminjamanMonthFilter')?.value || '';
                const tahun = document.getElementById('peminjamanYearFilter')?.value || '';

                const kode = (row.getAttribute('data-kode') || '').toLowerCase();
                const anggota = (row.getAttribute('data-anggota') || '').toLowerCase();
                const judul = (row.getAttribute('data-judul') || '').toLowerCase();
                const status = (row.getAttribute('data-status') || '').toLowerCase();
                const rBulan = row.getAttribute('data-bulan') || '';
                const rTahun = row.getAttribute('data-tahun') || '';

                const matchQuery = kode.includes(query) || anggota.includes(query) || judul.includes(query);
                const matchStatus = !activeLoanStatusFilter || status === activeLoanStatusFilter;
                const matchCat = !cat || judul.includes(cat);
                const matchBulan = !bulan || rBulan === bulan;
                const matchTahun = !tahun || rTahun === tahun;
                return matchQuery && matchStatus && matchCat && matchBulan && matchTahun;
            }
        });
    });

    function liveFilterPeminjaman() {
        if (peminjamanPaginator) {
            peminjamanPaginator.refresh(true);
        }
    }

    function selectTransactionForEditor(row) {
        document.querySelectorAll('.sirkulasi-row').forEach(r => r.classList.remove('bg-[#fcfaff]'));
        row.classList.add('bg-[#fcfaff]');
        activeEditorRow = row;

        const kode = row.getAttribute('data-kode');
        const anggota = row.getAttribute('data-anggota');
        const noAnggota = row.getAttribute('data-no-anggota');
        const judul = row.getAttribute('data-judul');
        const kodeBuku = row.getAttribute('data-kode-buku');
        const cover = row.getAttribute('data-cover');
        const pinjam = row.getAttribute('data-pinjam');
        const tempo = row.getAttribute('data-tempo');
        const status = row.getAttribute('data-status');
        const petugas = row.getAttribute('data-petugas');

        document.getElementById('editorTargetKode').textContent = kode;
        document.getElementById('editorKodeLabel').textContent = kode;
        document.getElementById('editorCover').src = cover;
        document.getElementById('editorJudul').textContent = judul;
        document.getElementById('editorAnggota').textContent = `${anggota} (${noAnggota})`;
        document.getElementById('editorPetugas').textContent = `Penjaga: ${petugas}`;

        document.getElementById('editorInputAnggota').value = `${anggota} (${noAnggota})`;
        document.getElementById('editorInputBuku').value = `${judul} (${kodeBuku})`;
        document.getElementById('editorInputPinjam').value = pinjam;
        document.getElementById('editorInputTempoBaru').value = tempo;
        document.getElementById('editorSelectStatus').value = status;

        const badge = document.getElementById('editorStatusBadge');
        badge.textContent = status;
        if (status === 'Terlambat') {
            badge.className = 'text-[11px] font-semibold text-[#ef4444] bg-[#fef2f2] px-2.5 py-0.5 rounded-full border border-[#fee2e2]';
        } else if (status === 'Kembali') {
            badge.className = 'text-[11px] font-semibold text-[#10b981] bg-[#ecfdf5] px-2.5 py-0.5 rounded-full border border-[#d1fae5]';
        } else {
            badge.className = 'text-[11px] font-semibold text-[#f59e0b] bg-[#fffbeb] px-2.5 py-0.5 rounded-full border border-[#fef3c7]';
        }

        showToast(`Memuat data ${kode} ke Panel Editor.`, 'info');
    }

    function handleSaveCorrection(e) {
        e.preventDefault();
        if (!activeEditorRow) return;

        const kode = activeEditorRow.getAttribute('data-kode');
        const newTempoRaw = document.getElementById('editorInputTempoBaru').value;
        const newStatus = document.getElementById('editorSelectStatus').value;
        const alasan = document.getElementById('editorInputAlasan').value;
        const kode = document.getElementById('editorKodeTitle').textContent.trim();

        window.apiRequest(`/data-peminjaman/${encodeURIComponent(kode)}`, 'PUT', {
            jatuh_tempo: newTempoRaw,
            status: newStatus.toLowerCase(),
            catatan: alasan
        }).then((res) => {
            showToast(res.message || `Koreksi data ${kode} berhasil disimpan!`);
            window.location.reload();
        }).catch((err) => {
            showToast(err.message, 'error');
        });
    }

    function resetEditorForm() {
        if (activeEditorRow) {
            selectTransactionForEditor(activeEditorRow);
            document.getElementById('editorInputAlasan').value = '';
            showToast('Form koreksi dikembalikan ke nilai semula.');
        }
    }

    function exportPeminjamanData() {
        const rows = document.querySelectorAll('.sirkulasi-row');
        let csv = "Kode,Anggota,No Anggota,Buku,Tgl Pinjam,Jatuh Tempo,Status,Penjaga\n";
        rows.forEach(r => {
            csv += `"${r.getAttribute('data-kode')}","${r.getAttribute('data-anggota')}","${r.getAttribute('data-no-anggota')}","${r.getAttribute('data-judul')}","${r.getAttribute('data-pinjam')}","${r.getAttribute('data-tempo')}","${r.getAttribute('data-status')}","${r.getAttribute('data-petugas')}"\n`;
        });
        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = "data_peminjaman_sirkulasi.csv";
        a.click();
        window.URL.revokeObjectURL(url);
        showToast('Data peminjaman berhasil diekspor ke CSV!');
    }

    async function handleAddNewPeminjaman(e) {
        e.preventDefault();
        const anggota_id = document.getElementById('newLoanAnggotaId').value;
        const buku_id = document.getElementById('newLoanBukuId').value;
        const tgl_pinjam = document.getElementById('newLoanTglPinjam').value;
        const jatuh_tempo = document.getElementById('newLoanTglTempo').value;

        try {
            const res = await window.apiRequest('/data-peminjaman', 'POST', {
                anggota_id, buku_id, tgl_pinjam, jatuh_tempo
            });
            document.getElementById('addPeminjamanModal').classList.add('hidden');
            showToast(res.message || 'Transaksi peminjaman berhasil disimpan!');
            window.location.reload();
        } catch (err) {
            showToast(err.message, 'error');
        }
    }
</script>
@endpush
