@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
<!-- TOP HEADER BAR -->
<header class="bg-white rounded-3xl p-4 lg:px-6 flex items-center justify-between gap-4 glass-card mb-6">
    <div class="relative flex-1 max-w-lg">
        <i class="bi bi-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
        <input type="text" 
               id="topSearchInput"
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

<!-- PAGE TITLE & DESCRIPTION -->
<div class="mb-6">
    <h2 class="text-2xl font-bold text-[#1e293b] tracking-tight">Laporan</h2>
    <p class="text-xs text-[#64748b] font-medium mt-0.5">Buat, tinjau, dan ekspor laporan rekapitulasi data perpustakaan</p>
</div>

<!-- 5 REPORT TYPE CARDS -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-6" id="reportTabsContainer">
    <!-- 1. Laporan Buku (Default Active) -->
    <div onclick="switchReportTab('buku')" 
         data-tab="buku"
         class="report-tab-card bg-white rounded-3xl p-5 glass-card transition-all flex flex-col justify-between relative cursor-pointer border-2 border-[#554fed] shadow-md shadow-indigo-500/10">
        <div class="flex items-center justify-between mb-3">
            <div class="card-icon w-10 h-10 rounded-2xl bg-[#554fed] text-white flex items-center justify-center text-lg">
                <i class="bi bi-book"></i>
            </div>
            <span class="active-badge text-[10px] font-bold text-[#554fed] bg-[#eef2ff] px-2 py-0.5 rounded-full">Aktif</span>
        </div>
        <div>
            <h4 class="text-xs font-bold text-[#1e293b]">Laporan Buku</h4>
            <p class="text-[11px] text-[#64748b] mt-0.5">Koleksi & Eksemplar</p>
        </div>
    </div>

    <!-- 2. Laporan Anggota -->
    <div onclick="switchReportTab('anggota')" 
         data-tab="anggota"
         class="report-tab-card bg-white rounded-3xl p-5 glass-card hover:shadow-md transition-all flex flex-col justify-between group cursor-pointer border-2 border-transparent">
        <div class="card-icon w-10 h-10 rounded-2xl bg-gray-50 text-gray-500 group-hover:bg-[#eff1fe] group-hover:text-[#554fed] flex items-center justify-center text-lg transition-colors mb-3">
            <i class="bi bi-people"></i>
        </div>
        <div>
            <div class="flex items-center justify-between">
                <h4 class="text-xs font-bold text-[#1e293b]">Laporan Anggota</h4>
                <span class="active-badge hidden text-[10px] font-bold text-[#554fed] bg-[#eef2ff] px-2 py-0.5 rounded-full">Aktif</span>
            </div>
            <p class="text-[11px] text-[#64748b] mt-0.5">Keanggotaan & Status</p>
        </div>
    </div>

    <!-- 3. Laporan Peminjaman -->
    <div onclick="switchReportTab('peminjaman')" 
         data-tab="peminjaman"
         class="report-tab-card bg-white rounded-3xl p-5 glass-card hover:shadow-md transition-all flex flex-col justify-between group cursor-pointer border-2 border-transparent">
        <div class="card-icon w-10 h-10 rounded-2xl bg-gray-50 text-gray-500 group-hover:bg-[#eff1fe] group-hover:text-[#554fed] flex items-center justify-center text-lg transition-colors mb-3">
            <i class="bi bi-journal-text"></i>
        </div>
        <div>
            <div class="flex items-center justify-between">
                <h4 class="text-xs font-bold text-[#1e293b]">Laporan Peminjaman</h4>
                <span class="active-badge hidden text-[10px] font-bold text-[#554fed] bg-[#eef2ff] px-2 py-0.5 rounded-full">Aktif</span>
            </div>
            <p class="text-[11px] text-[#64748b] mt-0.5">Riwayat Sirkulasi & Jatuh Tempo</p>
        </div>
    </div>

    <!-- 4. Laporan Pengembalian -->
    <div onclick="switchReportTab('pengembalian')" 
         data-tab="pengembalian"
         class="report-tab-card bg-white rounded-3xl p-5 glass-card hover:shadow-md transition-all flex flex-col justify-between group cursor-pointer border-2 border-transparent">
        <div class="card-icon w-10 h-10 rounded-2xl bg-gray-50 text-gray-500 group-hover:bg-[#eff1fe] group-hover:text-[#554fed] flex items-center justify-center text-lg transition-colors mb-3">
            <i class="bi bi-box-arrow-in-down-left"></i>
        </div>
        <div>
            <div class="flex items-center justify-between">
                <h4 class="text-xs font-bold text-[#1e293b]">Laporan Pengembalian</h4>
                <span class="active-badge hidden text-[10px] font-bold text-[#554fed] bg-[#eef2ff] px-2 py-0.5 rounded-full">Aktif</span>
            </div>
            <p class="text-[11px] text-[#64748b] mt-0.5">Pengembalian & Kondisi</p>
        </div>
    </div>

    <!-- 5. Laporan Denda -->
    <div onclick="switchReportTab('denda')" 
         data-tab="denda"
         class="report-tab-card bg-white rounded-3xl p-5 glass-card hover:shadow-md transition-all flex flex-col justify-between group cursor-pointer border-2 border-transparent">
        <div class="card-icon w-10 h-10 rounded-2xl bg-gray-50 text-gray-500 group-hover:bg-[#eff1fe] group-hover:text-[#554fed] flex items-center justify-center text-lg transition-colors mb-3">
            <i class="bi bi-cash-coin"></i>
        </div>
        <div>
            <div class="flex items-center justify-between">
                <h4 class="text-xs font-bold text-[#1e293b]">Laporan Denda</h4>
                <span class="active-badge hidden text-[10px] font-bold text-[#554fed] bg-[#eef2ff] px-2 py-0.5 rounded-full">Aktif</span>
            </div>
            <p class="text-[11px] text-[#64748b] mt-0.5">Kas & Rekap Pembayaran</p>
        </div>
    </div>
</div>

<!-- FILTER & PARAMETER CARD -->
<div class="bg-white rounded-3xl p-6 glass-card mb-6">
    <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100">
        <div class="flex items-center gap-2">
            <i class="bi bi-sliders text-[#554fed] text-base"></i>
            <h3 class="text-sm font-bold text-[#1e293b]">Filter & Parameter Laporan</h3>
        </div>
        <span class="text-xs text-[#64748b]">Pilih rentang tanggal dan status transaksi</span>
    </div>

    <div class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-2">
                <label class="block text-[10px] text-gray-400 mb-1">Bulan</label>
                <div class="relative">
                    <select id="reportMonthFilter" onchange="onReportPeriodChange()" class="w-full appearance-none bg-[#f8fafc] border border-gray-100 text-xs rounded-full pl-9 pr-8 py-2.5 text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20 cursor-pointer">
                        <option value="all">Semua Bulan</option>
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
            </div>

            <div class="md:col-span-2">
                <label class="block text-[10px] text-gray-400 mb-1">Tahun</label>
                <div class="relative">
                    <select id="reportYearFilter" onchange="onReportPeriodChange()" class="w-full appearance-none bg-[#f8fafc] border border-gray-100 text-xs rounded-full pl-9 pr-8 py-2.5 text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20 cursor-pointer">
                        <option value="all">Semua Tahun</option>
                        <option value="2026" selected>2026</option>
                        <option value="2025">2025</option>
                    </select>
                    <i class="bi bi-calendar absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                    <i class="bi bi-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-gray-400 pointer-events-none"></i>
                </div>
            </div>

            <div class="md:col-span-3">
                <label class="block text-[10px] text-gray-400 mb-1" id="filterStatusLabel">Status Peminjaman</label>
                <select id="filterStatusSelect" onchange="applyReportFilter()" class="w-full bg-[#f8fafc] border border-gray-100 text-xs rounded-full px-4 py-2.5 text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20 cursor-pointer">
                    <option value="all">Semua Status</option>
                </select>
            </div>

            <div class="md:col-span-3">
                <label class="block text-[10px] text-gray-400 mb-1" id="filterKategoriLabel">Kategori Buku</label>
                <select id="filterKategoriSelect" onchange="applyReportFilter()" class="w-full bg-[#f8fafc] border border-gray-100 text-xs rounded-full px-4 py-2.5 text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#554fed]/20 cursor-pointer">
                    <option value="all">Semua Kategori</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <button onclick="applyReportFilter()" id="btnApplyFilter" class="w-full bg-[#554fed] hover:bg-[#4338ca] text-white text-xs font-bold py-2.5 px-4 rounded-full flex items-center justify-center gap-1.5 shadow-md shadow-indigo-500/20 transition-all">
                    <i class="bi bi-funnel"></i>
                    <span id="applyFilterText">Tampilkan Laporan</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- REPORT PREVIEW CARD -->
<div class="bg-white rounded-3xl p-6 glass-card">
    <div class="flex flex-wrap items-center justify-between gap-4 pb-4 mb-5 border-b border-gray-100">
        <div>
            <h3 class="text-base font-bold text-[#1e293b]" id="previewTitle">Pratinjau: Rekapitulasi Peminjaman Buku (Oktober 2026)</h3>
            <p class="text-xs text-[#64748b] mt-0.5" id="previewSubtitle">Menampilkan seluruh catatan riwayat transaksi aktif dan terselesaikan</p>
        </div>

        <div class="flex items-center gap-2">
            <button onclick="exportReportPDF()" class="bg-[#fef2f2] hover:bg-rose-100 border border-[#fee2e2] text-[#ef4444] text-xs font-bold px-4 py-2 rounded-full flex items-center gap-1.5 transition-colors">
                <i class="bi bi-file-earmark-pdf"></i>
                <span>Ekspor PDF</span>
            </button>
            <button onclick="exportReportExcel()" class="bg-[#ecfdf5] hover:bg-emerald-100 border border-[#d1fae5] text-[#10b981] text-xs font-bold px-4 py-2 rounded-full flex items-center gap-1.5 transition-colors">
                <i class="bi bi-file-earmark-excel"></i>
                <span>Ekspor Excel</span>
            </button>
        </div>
    </div>

    <!-- 4 SUMMARY STATS -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6" id="metricsContainer">
        <!-- Metric 1 -->
        <div class="bg-[#f8fafc] rounded-2xl p-4 flex items-center gap-3 border border-gray-100">
            <div id="metricIcon1" class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-lg">
                <i class="bi bi-journal-check"></i>
            </div>
            <div>
                <p class="text-[11px] text-[#64748b]" id="metricLabel1">Total Transaksi</p>
                <h4 class="text-xl font-extrabold text-[#1e293b]" id="metricVal1">214</h4>
            </div>
        </div>

        <!-- Metric 2 -->
        <div class="bg-[#f8fafc] rounded-2xl p-4 flex items-center gap-3 border border-gray-100">
            <div id="metricIcon2" class="w-10 h-10 rounded-xl bg-amber-100 text-[#f59e0b] flex items-center justify-center text-lg">
                <i class="bi bi-book"></i>
            </div>
            <div>
                <p class="text-[11px] text-[#64748b]" id="metricLabel2">Dipinjam</p>
                <h4 class="text-xl font-extrabold text-[#f59e0b]" id="metricVal2">87</h4>
            </div>
        </div>

        <!-- Metric 3 -->
        <div class="bg-[#f8fafc] rounded-2xl p-4 flex items-center gap-3 border border-gray-100">
            <div id="metricIcon3" class="w-10 h-10 rounded-xl bg-emerald-100 text-[#10b981] flex items-center justify-center text-lg">
                <i class="bi bi-check-circle"></i>
            </div>
            <div>
                <p class="text-[11px] text-[#64748b]" id="metricLabel3">Kembali Tepat Waktu</p>
                <h4 class="text-xl font-extrabold text-[#10b981]" id="metricVal3">115</h4>
            </div>
        </div>

        <!-- Metric 4 -->
        <div class="bg-[#f8fafc] rounded-2xl p-4 flex items-center gap-3 border border-gray-100">
            <div id="metricIcon4" class="w-10 h-10 rounded-xl bg-rose-100 text-[#ef4444] flex items-center justify-center text-lg">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <div>
                <p class="text-[11px] text-[#64748b]" id="metricLabel4">Terlambat</p>
                <h4 class="text-xl font-extrabold text-[#ef4444]" id="metricVal4">12</h4>
            </div>
        </div>
    </div>

    <!-- TABLE -->
    <div class="overflow-x-auto min-h-[300px]">
        <table class="w-full text-left text-xs" id="reportTable">
            <thead id="reportTableHead">
                <tr class="text-[#64748b] font-semibold border-b border-gray-100 uppercase text-[11px]">
                    <th class="pb-3.5 pl-2">Kode Aktivitas</th>
                    <th class="pb-3.5">Anggota</th>
                    <th class="pb-3.5">Buku Dipinjam</th>
                    <th class="pb-3.5">Tgl Pinjam</th>
                    <th class="pb-3.5">Tgl Kembali / Jatuh Tempo</th>
                    <th class="pb-3.5 text-center">Status Sirkulasi</th>
                    <th class="pb-3.5">Penjaga</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50" id="reportTableBody">
                <!-- Dynamically populated -->
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="flex items-center justify-between pt-4 mt-4 border-t border-gray-100 text-xs text-[#64748b]">
        <p id="paginationInfo">Menampilkan <span class="font-semibold text-[#1e293b]">0</span> dari <span class="font-semibold text-[#1e293b]">0</span> baris data</p>
        <div class="flex items-center gap-1.5" id="paginationButtons"></div>
    </div>
</div>

<!-- MODAL SIMULASI EKSPOR PDF -->
<div id="modalExportPDF" class="fixed inset-0 z-50 bg-black/40 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl relative animate-in fade-in zoom-in duration-200">
        <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-rose-100 text-[#ef4444] flex items-center justify-center text-lg">
                    <i class="bi bi-file-earmark-pdf"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-[#1e293b]">Pratinjau Cetak / Ekspor PDF</h3>
                    <p class="text-[11px] text-[#64748b]">Format dokumen laporan resmi perpustakaan</p>
                </div>
            </div>
            <button onclick="closeExportPDFModal()" class="w-8 h-8 rounded-full text-gray-400 hover:text-gray-600 hover:bg-gray-100 flex items-center justify-center">
                <i class="bi bi-x text-lg"></i>
            </button>
        </div>

        <div class="bg-[#f8fafc] border border-gray-200 rounded-2xl p-4 text-xs space-y-3 mb-5 font-mono">
            <div class="text-center pb-2 border-b border-gray-200">
                <h4 class="font-bold text-sm text-[#1e293b]">PERPUSTAKAAN DIGITAL TERPADU</h4>
                <p class="text-[10px] text-gray-500 font-sans">Jl. Pendidikan No. 45, Jakarta Pusat • Telp: (021) 7890123</p>
            </div>
            <div class="flex justify-between text-[11px] font-sans">
                <span class="text-gray-500">Jenis Dokumen:</span>
                <span class="font-bold text-[#1e293b]" id="pdfDocType">Rekapitulasi Peminjaman</span>
            </div>
            <div class="flex justify-between text-[11px] font-sans">
                <span class="text-gray-500">Rentang Waktu:</span>
                <span class="font-bold text-[#1e293b]" id="pdfDocPeriod">01 Okt 2026 – 31 Okt 2026</span>
            </div>
            <div class="flex justify-between text-[11px] font-sans">
                <span class="text-gray-500">Dicetak Oleh:</span>
                <span class="font-bold text-[#554fed]">Admin Perpustakaan</span>
            </div>
            <div class="flex justify-between text-[11px] font-sans">
                <span class="text-gray-500">Format Output:</span>
                <span class="font-bold text-[#10b981]">A4 Landscape (PDF Terenkripsi)</span>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2">
            <button onclick="closeExportPDFModal()" class="px-5 py-2.5 rounded-full border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50">
                Tutup
            </button>
            <button onclick="doPrintPDF()" class="bg-[#ef4444] hover:bg-rose-600 text-white text-xs font-bold px-6 py-2.5 rounded-full flex items-center gap-2 shadow-md shadow-rose-500/20">
                <i class="bi bi-printer"></i>
                <span>Unduh / Cetak Dokumen</span>
            </button>
        </div>
    </div>
</div>

<script>
// Master Data for the 5 Report Types (Live from Database)
const reportDatabase = @json($reportDatasets);

let currentTab = 'buku';
let currentReportPage = 1;
const reportPerPage = 10;
const reportMonthNames = {
    '01': 'Januari', '02': 'Februari', '03': 'Maret', '04': 'April',
    '05': 'Mei', '06': 'Juni', '07': 'Juli', '08': 'Agustus',
    '09': 'September', '10': 'Oktober', '11': 'November', '12': 'Desember'
};

// Initial render: default ke Laporan Buku agar berurutan dari kiri
document.addEventListener('DOMContentLoaded', () => {
    renderReportView('buku');
});

// Switch Report Tab
function switchReportTab(tabKey) {
    currentTab = tabKey;

    // Update active tab card UI
    document.querySelectorAll('.report-tab-card').forEach(card => {
        const isTarget = card.dataset.tab === tabKey;
        const icon = card.querySelector('.card-icon');
        const badge = card.querySelector('.active-badge');

        if (isTarget) {
            card.className = "report-tab-card bg-white rounded-3xl p-5 glass-card transition-all flex flex-col justify-between relative cursor-pointer border-2 border-[#554fed] shadow-md shadow-indigo-500/10";
            if (icon) {
                icon.className = "card-icon w-10 h-10 rounded-2xl bg-[#554fed] text-white flex items-center justify-center text-lg";
            }
            if (badge) badge.classList.remove('hidden');
        } else {
            card.className = "report-tab-card bg-white rounded-3xl p-5 glass-card hover:shadow-md transition-all flex flex-col justify-between group cursor-pointer border-2 border-transparent";
            if (icon) {
                icon.className = "card-icon w-10 h-10 rounded-2xl bg-gray-50 text-gray-500 group-hover:bg-[#eff1fe] group-hover:text-[#554fed] flex items-center justify-center text-lg transition-colors mb-3";
            }
            if (badge) badge.classList.add('hidden');
        }
    });

    renderReportView(tabKey);
    if (window.showToast) {
        window.showToast(`Laporan dialihkan ke ${tabKey.toUpperCase()}`, 'info');
    }
}

// Render report data into table and stats
function renderReportView(tabKey) {
    const data = reportDatabase[tabKey];
    if (!data) return;

    // Update Header
    document.getElementById('previewTitle').innerText = `${data.title} (${getPeriodString()})`;
    document.getElementById('previewSubtitle').innerText = data.subtitle;

    // Update Filter labels and dropdown options
    document.getElementById('filterStatusLabel').innerText = data.statusLabel;
    const statusSelect = document.getElementById('filterStatusSelect');
    statusSelect.innerHTML = data.statusOptions.map((opt, i) => `<option value="${i === 0 ? 'all' : opt}">${opt}</option>`).join('');

    document.getElementById('filterKategoriLabel').innerText = data.kategoriLabel;
    const kategoriSelect = document.getElementById('filterKategoriSelect');
    kategoriSelect.innerHTML = data.kategoriOptions.map((opt, i) => `<option value="${i === 0 ? 'all' : opt}">${opt}</option>`).join('');

    // Update Metrics
    data.metrics.forEach((m, idx) => {
        const i = idx + 1;
        document.getElementById(`metricLabel${i}`).innerText = m.label;
        document.getElementById(`metricVal${i}`).innerText = m.val;
        document.getElementById(`metricVal${i}`).className = `text-xl font-extrabold ${m.text.includes('blue') ? 'text-[#1e293b]' : m.text}`;
        
        const iconDiv = document.getElementById(`metricIcon${i}`);
        iconDiv.className = `w-10 h-10 rounded-xl ${m.bg} ${m.text} flex items-center justify-center text-lg`;
        iconDiv.innerHTML = `<i class="bi ${m.icon}"></i>`;
    });

    // Update Table Headers
    const thead = document.getElementById('reportTableHead');
    thead.innerHTML = `
        <tr class="text-[#64748b] font-semibold border-b border-gray-100 uppercase text-[11px]">
            ${data.headers.map((h, i) => `<th class="pb-3.5 ${i === 0 ? 'pl-2' : ''} ${i === data.headers.length - 2 ? 'text-center' : ''}">${h}</th>`).join('')}
        </tr>
    `;

    // Update Table Rows & Pagination
    currentReportPage = 1;
    renderFilteredReportPage(tabKey);
}

function getFilteredReportRows(tabKey) {
    const data = reportDatabase[tabKey];
    if (!data) return [];
    const month = document.getElementById('reportMonthFilter')?.value || 'all';
    const year = document.getElementById('reportYearFilter')?.value || 'all';
    const statusVal = (document.getElementById('filterStatusSelect')?.value || 'all').toLowerCase();
    const katVal = (document.getElementById('filterKategoriSelect')?.value || 'all').toLowerCase();

    return data.rows.filter(r => {
        const d = r.date_raw || '';
        const rYear = d ? d.slice(0, 4) : '';
        const rMonth = d ? d.slice(5, 7) : '';

        if (month !== 'all' && rMonth && rMonth !== month) return false;
        if (month !== 'all' && !rMonth) return false;
        if (year !== 'all' && rYear && rYear !== year) return false;
        if (year !== 'all' && !rYear) return false;

        if (statusVal !== 'all') {
            const rowStatus = (r.status || '').toLowerCase();
            if (!rowStatus.includes(statusVal)) return false;
        }
        if (katVal !== 'all') {
            const hay = `${r.col3 || ''} ${r.col4 || ''} ${r.col5 || ''} ${r.cat || ''}`.toLowerCase();
            if (!hay.includes(katVal)) return false;
        }
        return true;
    });
}

function renderFilteredReportPage(tabKey) {
    const filtered = getFilteredReportRows(tabKey);
    const total = filtered.length;
    const totalPages = Math.max(1, Math.ceil(total / reportPerPage));
    if (currentReportPage > totalPages) currentReportPage = totalPages;

    const start = (currentReportPage - 1) * reportPerPage;
    const end = Math.min(start + reportPerPage, total);
    const pageRows = filtered.slice(start, end);

    renderTableRows(pageRows, tabKey);

    const rangeText = total === 0 ? '0' : `${start + 1}–${end}`;
    document.getElementById('paginationInfo').innerHTML = `Menampilkan <span class="font-semibold text-[#1e293b]">${rangeText}</span> dari <span class="font-semibold text-[#1e293b]">${total}</span> baris data`;
    renderReportPaginationButtons(totalPages);
}

function renderReportPaginationButtons(totalPages) {
    const container = document.getElementById('paginationButtons');
    if (!container) return;
    container.innerHTML = '';

    const pages = [];
    if (totalPages <= 5) {
        for (let i = 1; i <= totalPages; i++) pages.push(i);
    } else {
        pages.push(1);
        if (currentReportPage > 3) pages.push('...');
        for (let i = Math.max(2, currentReportPage - 1); i <= Math.min(totalPages - 1, currentReportPage + 1); i++) {
            pages.push(i);
        }
        if (currentReportPage < totalPages - 2) pages.push('...');
        pages.push(totalPages);
    }

    const prevBtn = document.createElement('button');
    prevBtn.type = 'button';
    prevBtn.disabled = currentReportPage === 1;
    prevBtn.className = `w-8 h-8 rounded-full border border-gray-200 flex items-center justify-center transition-all ${currentReportPage === 1 ? 'text-gray-300 cursor-not-allowed' : 'text-gray-500 hover:bg-gray-50'}`;
    prevBtn.innerHTML = '<i class="bi bi-chevron-left text-[10px]"></i>';
    prevBtn.onclick = () => changePage(currentReportPage - 1);
    container.appendChild(prevBtn);

    pages.forEach(p => {
        if (p === '...') {
            const span = document.createElement('span');
            span.className = 'px-1 text-gray-400';
            span.textContent = '...';
            container.appendChild(span);
        } else {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = p;
            btn.className = p === currentReportPage
                ? 'page-num-btn w-8 h-8 rounded-full bg-[#554fed] text-white font-semibold flex items-center justify-center shadow-sm'
                : 'page-num-btn w-8 h-8 rounded-full border border-gray-200 flex items-center justify-center text-[#1e293b] hover:bg-gray-50 transition-all font-medium';
            btn.onclick = () => changePage(p);
            container.appendChild(btn);
        }
    });

    const nextBtn = document.createElement('button');
    nextBtn.type = 'button';
    nextBtn.disabled = currentReportPage === totalPages;
    nextBtn.className = `w-8 h-8 rounded-full border border-gray-200 flex items-center justify-center transition-all ${currentReportPage === totalPages ? 'text-gray-300 cursor-not-allowed' : 'text-gray-500 hover:bg-gray-50'}`;
    nextBtn.innerHTML = '<i class="bi bi-chevron-right text-[10px]"></i>';
    nextBtn.onclick = () => changePage(currentReportPage + 1);
    container.appendChild(nextBtn);
}

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[ch]);
}

function renderTableRows(rows, tabKey) {
    const tbody = document.getElementById('reportTableBody');
    tbody.innerHTML = '';

    if (tabKey === 'peminjaman') {
        rows.forEach(r => {
            const tr = document.createElement('tr');
            tr.className = "hover:bg-slate-50/70 transition-colors";
            tr.innerHTML = `
                <td class="py-4 pl-2 font-bold text-[#554fed] font-mono">${escapeHtml(r.kode)}</td>
                <td class="py-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 flex items-center justify-center font-bold text-[10px]">
                            ${escapeHtml(r.inisial)}
                        </div>
                        <div>
                            <p class="font-bold text-[#1e293b] leading-tight">${escapeHtml(r.anggota)}</p>
                            <p class="text-[10px] text-[#64748b] font-mono">${escapeHtml(r.no)}</p>
                        </div>
                    </div>
                </td>
                <td class="py-4">
                    <div class="flex items-center gap-2">
                        <i class="bi bi-book text-[#554fed]"></i>
                        <span class="font-medium text-[#1e293b]">${escapeHtml(r.buku)}</span>
                    </div>
                </td>
                <td class="py-4 text-[#64748b]">${escapeHtml(r.tgl_p)}</td>
                <td class="py-4">
                    <span class="${r.is_late ? 'text-[#ef4444] font-bold' : 'text-[#1e293b] font-medium'}">${escapeHtml(r.tgl_k)}</span>
                </td>
                <td class="py-4 text-center">
                    ${getStatusBadge(escapeHtml(r.status))}
                </td>
                <td class="py-4 text-[#64748b] font-medium">${escapeHtml(r.petugas)}</td>
            `;
            tbody.appendChild(tr);
        });
    } else {
        rows.forEach(r => {
            const tr = document.createElement('tr');
            tr.className = "hover:bg-slate-50/70 transition-colors";
            tr.innerHTML = `
                <td class="py-4 pl-2 font-bold text-[#554fed] font-mono">${escapeHtml(r.col1)}</td>
                <td class="py-4 font-bold text-[#1e293b]">${escapeHtml(r.col2)}</td>
                <td class="py-4 text-[#64748b] font-medium">${escapeHtml(r.col3)}</td>
                <td class="py-4 text-[#64748b]">${escapeHtml(r.col4)}</td>
                <td class="py-4 font-medium text-[#1e293b]">${escapeHtml(r.col5)}</td>
                <td class="py-4 text-center">${getStatusBadge(escapeHtml(r.status), escapeHtml(r.col6))}</td>
                <td class="py-4 text-[#64748b] font-medium">Penjaga Terdaftar</td>
            `;
            tbody.appendChild(tr);
        });
    }
}

function getStatusBadge(status, extraText) {
    if (status === 'Selesai' || status === 'Tersedia' || status === 'Aktif' || status === 'Baik' || status === 'Lunas') {
        return `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold text-[#10b981] bg-[#ecfdf5] border border-[#d1fae5]">
            <span class="w-1.5 h-1.5 rounded-full bg-[#10b981]"></span> ${extraText || status}
        </span>`;
    } else if (status === 'Dipinjam' || status === 'Rusak Ringan' || status === 'Perlu Perpanjangan') {
        return `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold text-[#f59e0b] bg-[#fffbeb] border border-[#fef3c7]">
            <span class="w-1.5 h-1.5 rounded-full bg-[#f59e0b]"></span> ${extraText || status}
        </span>`;
    } else {
        return `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold text-[#ef4444] bg-[#fef2f2] border border-[#fee2e2]">
            <span class="w-1.5 h-1.5 rounded-full bg-[#ef4444]"></span> ${extraText || status}
        </span>`;
    }
}

// Period handling
function onReportPeriodChange() {
    document.getElementById('previewTitle').innerText = `${reportDatabase[currentTab].title} (${getPeriodString()})`;
    currentReportPage = 1;
    renderFilteredReportPage(currentTab);
}

function getPeriodString() {
    const m = document.getElementById('reportMonthFilter')?.value || 'all';
    const y = document.getElementById('reportYearFilter')?.value || 'all';
    const mText = m === 'all' ? 'Semua Bulan' : (reportMonthNames[m] || m);
    const yText = y === 'all' ? 'Semua Tahun' : y;
    return `${mText} ${yText}`;
}

// Filter button
function applyReportFilter() {
    currentReportPage = 1;
    renderFilteredReportPage(currentTab);
    if (window.showToast) {
        window.showToast('Laporan berhasil disaring berdasarkan parameter pilihan.', 'success');
    }
}

// PDF Export Modal
function exportReportPDF() {
    document.getElementById('pdfDocType').innerText = reportDatabase[currentTab].title.replace('Pratinjau: ', '');
    document.getElementById('pdfDocPeriod').innerText = getPeriodString();
    const modal = document.getElementById('modalExportPDF');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeExportPDFModal() {
    const modal = document.getElementById('modalExportPDF');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function doPrintPDF() {
    closeExportPDFModal();
    if (window.showToast) {
        window.showToast('Menghasilkan berkas PDF & membuka jendela cetak...', 'info');
    }
    setTimeout(() => {
        window.print();
    }, 500);
}

// Excel Export (Real CSV Download simulation)
function exportReportExcel() {
    const data = reportDatabase[currentTab];
    let csv = data.headers.join(',') + '\n';
    
    if (currentTab === 'peminjaman') {
        data.rows.forEach(r => {
            csv += `"${r.kode}","${r.anggota}","${r.buku}","${r.tgl_p}","${r.tgl_k}","${r.status}","${r.petugas}"\n`;
        });
    } else {
        data.rows.forEach(r => {
            csv += `"${r.col1}","${r.col2}","${r.col3}","${r.col4}","${r.col5}","${r.status}","Petugas Terdaftar"\n`;
        });
    }

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.setAttribute('download', `Laporan_${currentTab}_${new Date().toISOString().slice(0, 10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    if (window.showToast) {
        window.showToast(`Laporan ${currentTab.toUpperCase()} berhasil diekspor ke Excel / CSV!`, 'success');
    }
}

// Interactive Pagination
function changePage(num) {
    if (num < 1) return;
    currentReportPage = num;
    renderFilteredReportPage(currentTab);
}
</script>
@endsection