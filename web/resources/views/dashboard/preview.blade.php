<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Dashboard Internal ({{ $role }}) — PRISMA BPS Kabupaten Banjar</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#E2E8F0]/55 text-[#0F172A] font-sans antialiased p-0 sm:p-3 md:p-5 selection:bg-[#005596] selection:text-white">

    <!-- App Shell Container ("Be Confidency" rounded outer frame) -->
    <div class="max-w-[1400px] mx-auto min-h-[calc(100vh-2.5rem)] bg-[#F8FAFC] sm:rounded-[24px] border border-[#E2E8F0] shadow-xs overflow-hidden flex flex-col">

        <!-- Top Header Bar -->
        <header class="h-16 bg-white border-b border-[#E2E8F0] px-5 lg:px-7 flex items-center justify-between gap-4 shrink-0">
            <!-- Left: Brand + Breadcrumb -->
            <div class="flex items-center gap-6">
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5 shrink-0 lg:w-52">
                    <img src="{{ asset('assets/logos/logo-bps.svg') }}" alt="Logo BPS" class="h-7 w-auto">
                    <div class="flex items-baseline gap-1.5">
                        <span class="font-bold text-base tracking-tight text-[#0F172A]">PRISMA</span>
                        <span class="text-[11px] font-mono font-medium text-[#475569]">v1.0</span>
                    </div>
                </a>

                <nav aria-label="Breadcrumb" class="hidden md:flex items-center gap-2 text-xs font-medium text-[#475569]">
                    <span>Peserta &amp; Pengajuan</span>
                    <svg class="w-3.5 h-3.5 text-[#94A3B8]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><path d="m6 4 4 4-4 4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span class="text-[#0F172A] font-semibold">Registrasi Peserta Baru</span>
                </nav>
            </div>

            <!-- Right: Search + Role Switcher Pill + Notification + User Profile -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-2.5 h-9 px-3.5 rounded-full bg-[#F1F5F9] border border-transparent focus-within:border-[#005596] focus-within:bg-white transition-all w-56 lg:w-64">
                    <svg class="w-4 h-4 text-[#475569]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3" stroke-linecap="round"/></svg>
                    <input type="search" placeholder="Cari NIM, nama, kampus..." class="bg-transparent text-xs text-[#0F172A] placeholder:text-[#475569] focus:outline-none w-full">
                </div>

                <!-- Role Switcher Pill -->
                <div class="flex items-center gap-1 p-1 rounded-full bg-[#F1F5F9] border border-[#E2E8F0] text-xs">
                    <a href="{{ route('dashboard', ['role' => 'SUPER_ADMIN']) }}" class="px-2.5 py-1 rounded-full font-medium transition-colors {{ $role === 'SUPER_ADMIN' ? 'bg-[#005596] text-white' : 'text-[#475569] hover:text-[#0F172A]' }}">Admin</a>
                    <a href="{{ route('dashboard', ['role' => 'MENTOR']) }}" class="px-2.5 py-1 rounded-full font-medium transition-colors {{ $role === 'MENTOR' ? 'bg-[#6CBE45] text-white' : 'text-[#475569] hover:text-[#0F172A]' }}">Mentor</a>
                    <a href="{{ route('dashboard', ['role' => 'INTERN']) }}" class="px-2.5 py-1 rounded-full font-medium transition-colors {{ $role === 'INTERN' ? 'bg-[#F7941E] text-white' : 'text-[#475569] hover:text-[#0F172A]' }}">Intern</a>
                </div>

                <button type="button" aria-label="Notifikasi" class="w-9 h-9 rounded-full bg-[#F1F5F9] hover:bg-[#E2E8F0]/60 flex items-center justify-center text-[#0F172A] transition-colors cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M8 2.5a4 4 0 0 0-4 4v2.3L2.8 10.5a.5.5 0 0 0 .4.8h9.6a.5.5 0 0 0 .4-.8L12 8.8V6.5a4 4 0 0 0-4-4Z"/><path d="M6.5 12.5a1.5 1.5 0 0 0 3 0" stroke-linecap="round"/></svg>
                </button>

                <div class="flex items-center gap-2.5 pl-1">
                    <div class="w-8 h-8 rounded-full bg-[#005596] text-white text-xs font-bold flex items-center justify-center">
                        {{ $role === 'SUPER_ADMIN' ? 'KB' : ($role === 'INTERN' ? 'AM' : 'MT') }}
                    </div>
                    <div class="hidden md:block leading-tight">
                        <div class="text-xs font-semibold text-[#0F172A]">
                            {{ $role === 'SUPER_ADMIN' ? 'Kepala BPS Banjar' : ($role === 'INTERN' ? 'Nadia Putri (ULM)' : 'Ketua Tim IPDS') }}
                        </div>
                        <div class="text-[11px] font-mono text-[#475569]">{{ $role }}</div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Body: Left Sidebar + Main Workspace -->
        <div class="flex-1 flex flex-col lg:flex-row">

            <!-- Left Sidebar ("Be Confidency" clean white navigation) -->
            <aside class="w-full lg:w-60 bg-white border-b lg:border-b-0 lg:border-r border-[#E2E8F0] p-4 flex flex-col justify-between shrink-0">
                <nav aria-label="Menu Utama" class="space-y-1">
                    <a href="{{ route('dashboard', ['role' => $role]) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-medium text-[#475569] hover:bg-[#F8FAFC] hover:text-[#0F172A] transition-colors">
                        <svg class="w-4 h-4 text-[#475569]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2" y="2" width="5" height="5" rx="1"/><rect x="9" y="2" width="5" height="5" rx="1"/><rect x="2" y="9" width="5" height="5" rx="1"/><rect x="9" y="9" width="5" height="5" rx="1"/></svg>
                        Ringkasan Eksekutif
                    </a>
                    <a href="{{ route('dashboard', ['role' => $role]) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold bg-[#F1F5F9] text-[#0F172A] transition-colors">
                        <span class="w-5 h-5 rounded-md bg-[#005596] text-white flex items-center justify-center">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M4 2.5h8A1.5 1.5 0 0 1 13.5 4v8a1.5 1.5 0 0 1-1.5 1.5H4A1.5 1.5 0 0 1 2.5 12V4A1.5 1.5 0 0 1 4 2.5Z"/><path d="M5.5 6h5M5.5 8.5h5M5.5 11h3" stroke-linecap="round"/></svg>
                        </span>
                        Peserta &amp; Pengajuan
                    </a>
                    <a href="{{ route('dashboard', ['role' => $role]) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-medium text-[#475569] hover:bg-[#F8FAFC] hover:text-[#0F172A] transition-colors">
                        <svg class="w-4 h-4 text-[#475569]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="8" cy="5.5" r="2.5"/><path d="M3.5 13c.6-2.2 2.3-3.5 4.5-3.5s3.9 1.3 4.5 3.5" stroke-linecap="round"/></svg>
                        Mentor Pembimbing
                    </a>
                    <a href="{{ route('dashboard', ['role' => $role]) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-medium text-[#475569] hover:bg-[#F8FAFC] hover:text-[#0F172A] transition-colors">
                        <svg class="w-4 h-4 text-[#475569]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M2.5 6.5 8 3l5.5 3.5L8 10 2.5 6.5Z"/><path d="M4.5 8v3.5c0 1 1.6 2 3.5 2s3.5-1 3.5-2V8" stroke-linecap="round"/></svg>
                        Kampus &amp; Jurusan
                    </a>
                    <a href="{{ route('dashboard', ['role' => $role]) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-medium text-[#475569] hover:bg-[#F8FAFC] hover:text-[#0F172A] transition-colors">
                        <svg class="w-4 h-4 text-[#475569]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 2h5.5L13 5.5V13a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V3a1 1 0 0 1 1-1Z"/><path d="M9 2v4h4"/></svg>
                        Brankas Surat PDF
                    </a>
                    <a href="{{ route('dashboard', ['role' => $role]) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-medium text-[#475569] hover:bg-[#F8FAFC] hover:text-[#0F172A] transition-colors">
                        <svg class="w-4 h-4 text-[#475569]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4.5h10v6H6l-3 2.5v-8.5Z" stroke-linejoin="round"/></svg>
                        Blind Review 2 Arah
                    </a>
                    <a href="{{ route('dashboard', ['role' => $role]) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-medium text-[#475569] hover:bg-[#F8FAFC] hover:text-[#0F172A] transition-colors">
                        <svg class="w-4 h-4 text-[#475569]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M8 2v12M4.5 5.5h5a2 2 0 0 1 0 4h-3a2 2 0 0 0 0 4h5" stroke-linecap="round"/></svg>
                        Alokasi Tim Kerja
                    </a>
                </nav>

                <div class="pt-6 border-t border-[#E2E8F0] space-y-1 mt-6">
                    <a href="{{ url('/admin/login') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-medium text-[#005596] hover:bg-[#005596]/8 transition-colors">
                        <svg class="w-4 h-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="8" cy="8" r="2.2"/><path d="M8 2v1.5M8 12.5V14M2 8h1.5M12.5 8H14M3.8 3.8l1 1M11.2 11.2l1 1M12.2 3.8l-1 1M4.8 11.2l-1 1" stroke-linecap="round"/></svg>
                        Panel Filament (/admin)
                    </a>
                    <a href="{{ route('login') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-medium text-[#475569] hover:bg-[#F8FAFC] hover:text-[#DC2626] transition-colors">
                        <svg class="w-4 h-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 2.5H3.5A1 1 0 0 0 2.5 3.5v9a1 1 0 0 0 1 1H6M10.5 11l3-3-3-3M6.5 8h7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Keluar Sesi
                    </a>
                </div>
            </aside>

            <!-- Main Content Workspace ("Be Confidency" 2-column form + right summary card) -->
            <main class="flex-1 p-5 sm:p-7 lg:p-8 overflow-y-auto">
                <!-- Page Heading -->
                <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-[#0F172A] tracking-tight">Registrasi Peserta &amp; Penempatan Magang</h1>
                        <p class="text-xs sm:text-sm text-[#475569] mt-0.5">Isi rincian berkas peserta di bawah ini untuk membuat akun otomatis dan mengarsipkan surat PDF.</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-[#005596]/10 text-[#005596] self-start">
                        <span class="w-2 h-2 rounded-full bg-[#005596]"></span>
                        Mode Pratinjau UI ({{ $role }})
                    </span>
                </div>

                <!-- 12-Column Grid matching the reference image -->
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

                    <!-- Left Column (8 cols): Form Information + Templates + Document Fields -->
                    <div class="xl:col-span-8 space-y-5">

                        <!-- Card 1: Form Information -->
                        <section class="bg-white rounded-2xl border border-[#E2E8F0] p-6 space-y-4">
                            <h2 class="text-sm font-bold text-[#0F172A]">Informasi Pengajuan Magang</h2>

                            <div>
                                <label for="batch-name" class="block text-xs font-medium text-[#475569] mb-1.5">Judul Gelombang / Nama Peserta</label>
                                <input
                                    id="batch-name"
                                    type="text"
                                    value="Gelombang Gasal 2026 — FMIPA Universitas Lambung Mangkurat"
                                    oninput="document.getElementById('summary-name').textContent = this.value || '-'"
                                    class="w-full h-10 px-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs sm:text-sm text-[#0F172A] focus:outline-none focus:border-[#005596] focus:bg-white transition-colors"
                                >
                            </div>

                            <div>
                                <label for="batch-desc" class="block text-xs font-medium text-[#475569] mb-1.5">Catatan Penugasan &amp; Kompetensi</label>
                                <textarea
                                    id="batch-desc"
                                    rows="3"
                                    placeholder="Tuliskan kompetensi mahasiswa (Python, R, QGIS, atau pengolahan survei rumah tangga)..."
                                    class="w-full p-3.5 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs sm:text-sm text-[#0F172A] placeholder:text-[#94A3B8] focus:outline-none focus:border-[#005596] focus:bg-white transition-colors"
                                >Penempatan 3 mahasiswa Statistika &amp; Ilmu Komputer pada Tim IPDS untuk otomasi publikasi Kabupaten Banjar Dalam Angka.</textarea>
                            </div>

                            <div>
                                <span class="block text-xs font-medium text-[#475569] mb-2">Status Berkas</span>
                                <div class="flex items-center gap-5 text-xs">
                                    <label class="inline-flex items-center gap-2 cursor-pointer font-medium text-[#0F172A]">
                                        <input type="radio" name="status" checked class="accent-[#005596]">
                                        Aktif (Diverifikasi)
                                    </label>
                                    <label class="inline-flex items-center gap-2 cursor-pointer font-medium text-[#475569]">
                                        <input type="radio" name="status" class="accent-[#005596]">
                                        Draf Pengajuan
                                    </label>
                                </div>
                            </div>
                        </section>

                        <!-- Card 2: Start With a Template (Jalur Penerimaan & Tim Kerja) -->
                        <section class="bg-white rounded-2xl border border-[#E2E8F0] p-6 space-y-4">
                            <h2 class="text-sm font-bold text-[#0F172A]">Pilih Skema &amp; Jalur Penerimaan</h2>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5" id="track-templates">
                                <button type="button" onclick="selectTrack(this, 'Jalur Mandiri (Kampus)', '4 Dokumen')" class="track-card text-left p-4 rounded-xl border-2 border-[#005596] bg-[#005596]/4 transition-all cursor-pointer">
                                    <div class="flex items-center gap-2.5 font-semibold text-xs sm:text-sm text-[#0F172A]">
                                        <svg class="w-4 h-4 text-[#005596]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M4 2.5h8A1.5 1.5 0 0 1 13.5 4v8a1.5 1.5 0 0 1-1.5 1.5H4A1.5 1.5 0 0 1 2.5 12V4A1.5 1.5 0 0 1 4 2.5Z"/><path d="M5.5 6h5M5.5 9h3" stroke-linecap="round"/></svg>
                                        Jalur Mandiri (Kampus/SMK)
                                    </div>
                                    <p class="text-xs text-[#475569] mt-1.5">Surat pengantar resmi universitas &amp; proposal</p>
                                </button>

                                <button type="button" onclick="selectTrack(this, 'Maganghub Kemnaker', '3 Dokumen')" class="track-card text-left p-4 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] hover:border-[#005596]/50 transition-all cursor-pointer">
                                    <div class="flex items-center gap-2.5 font-semibold text-xs sm:text-sm text-[#0F172A]">
                                        <svg class="w-4 h-4 text-[#F7941E]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 3.5h10v9H3z"/><path d="M6 6.5h4M6 9.5h2.5" stroke-linecap="round"/></svg>
                                        Jalur Maganghub Kemnaker
                                    </div>
                                    <p class="text-xs text-[#475569] mt-1.5">Sinkronisasi peserta program nasional</p>
                                </button>

                                <button type="button" onclick="selectTrack(this, 'Riset & Tugas Akhir', '5 Dokumen')" class="track-card text-left p-4 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] hover:border-[#005596]/50 transition-all cursor-pointer">
                                    <div class="flex items-center gap-2.5 font-semibold text-xs sm:text-sm text-[#0F172A]">
                                        <svg class="w-4 h-4 text-[#6CBE45]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M2.5 6.5 8 3l5.5 3.5L8 10 2.5 6.5Z"/><path d="M4.5 8.5v3c0 1 1.6 1.8 3.5 1.8s3.5-.8 3.5-1.8v-3" stroke-linecap="round"/></svg>
                                        Skripsi &amp; Riset Terapan
                                    </div>
                                    <p class="text-xs text-[#475569] mt-1.5">8 atribut metadata &amp; akses mikrodata</p>
                                </button>

                                <button type="button" onclick="selectTrack(this, 'Kolektif Jurusan / Prodi', '6 Dokumen')" class="track-card text-left p-4 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] hover:border-[#005596]/50 transition-all cursor-pointer">
                                    <div class="flex items-center gap-2.5 font-semibold text-xs sm:text-sm text-[#0F172A]">
                                        <svg class="w-4 h-4 text-[#0093DD]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="2.5" y="3.5" width="11" height="9" rx="1.5"/><path d="M5.5 3.5V2.5h5v1"/></svg>
                                        MoU Kolektif Perguruan Tinggi
                                    </div>
                                    <p class="text-xs text-[#475569] mt-1.5">Penempatan kelompok lintas tim kerja BPS</p>
                                </button>
                            </div>
                        </section>

                        <!-- Card 3: Add Form Fields / Kelengkapan Atribut & Berkas PDF -->
                        <section class="bg-white rounded-2xl border border-[#E2E8F0] p-6 space-y-4">
                            <h2 class="text-sm font-bold text-[#0F172A]">Atribut Peserta &amp; Berkas PDF Terlampir</h2>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs font-semibold text-[#0F172A]">
                                    <span class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 text-[#005596]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 2h5.5L13 5.5V13a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V3a1 1 0 0 1 1-1Z"/></svg>
                                        Surat Pengantar Kampus (PDF)
                                    </span>
                                    <span class="font-mono text-[11px] text-[#16A34A]">Wajib</span>
                                </div>

                                <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs font-semibold text-[#0F172A]">
                                    <span class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 text-[#005596]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2.5" y="3" width="11" height="10" rx="1.5"/><path d="M5.5 6.5h5M5.5 9.5h3" stroke-linecap="round"/></svg>
                                        Alokasi Tim Kerja (IPDS / Sosial)
                                    </span>
                                    <span class="font-mono text-[11px] text-[#005596]">Kuota: 3/4</span>
                                </div>

                                <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs font-semibold text-[#0F172A]">
                                    <span class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 text-[#6CBE45]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2" y="3.5" width="12" height="9" rx="1.5"/><path d="m2.5 4.5 5.5 4 5.5-4"/></svg>
                                        Email Akun Peserta (Otomatis)
                                    </span>
                                    <span class="font-mono text-[11px] text-[#475569]">RBAC: INTERN</span>
                                </div>

                                <div class="flex items-center justify-between px-4 py-3 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-xs font-semibold text-[#0F172A]">
                                    <span class="flex items-center gap-2.5">
                                        <svg class="w-4 h-4 text-[#F7941E]" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3.5 3h2.5l1 3-1.5 1.5a8.5 8.5 0 0 0 3.5 3.5L10.5 9.5l3 1v2.5a1 1 0 0 1-1 1C6.5 14 2 9.5 2 3.5a1 1 0 0 1 1.5-.5Z"/></svg>
                                        Kontak WhatsApp &amp; Pembimbing
                                    </span>
                                    <span class="font-mono text-[11px] text-[#475569]">Terverifikasi</span>
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- Right Column (4 cols): Form Summary & Publish Settings ("Be Confidency" right rail) -->
                    <aside class="xl:col-span-4 bg-white rounded-2xl border border-[#E2E8F0] p-6 space-y-6">
                        <div>
                            <h2 class="text-sm font-bold text-[#0F172A]">Ringkasan Penempatan</h2>

                            <dl class="mt-4 space-y-3.5 text-xs">
                                <div class="flex items-start justify-between gap-4">
                                    <dt class="text-[#475569] flex items-center gap-2 shrink-0">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="8" cy="5.5" r="2.5"/><path d="M3.5 13c.6-2 2.3-3.2 4.5-3.2s3.9 1.2 4.5 3.2" stroke-linecap="round"/></svg>
                                        Gelombang
                                    </dt>
                                    <dd id="summary-name" class="font-semibold text-[#0F172A] text-right">Gelombang Gasal 2026 — FMIPA Universitas Lambung Mangkurat</dd>
                                </div>

                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-[#475569] flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="2.5" width="10" height="11" rx="1.5"/><path d="M5.5 6h5M5.5 9h3" stroke-linecap="round"/></svg>
                                        Skema Jalur
                                    </dt>
                                    <dd id="summary-track" class="font-semibold text-[#0F172A]">Jalur Mandiri (Kampus)</dd>
                                </div>

                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-[#475569] flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M2.5 8h11M2.5 4.5h11M2.5 11.5h7" stroke-linecap="round"/></svg>
                                        Total Berkas PDF
                                    </dt>
                                    <dd id="summary-docs" class="font-mono font-bold text-[#0F172A]">4 Dokumen</dd>
                                </div>

                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-[#475569] flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m4.5 8 2.5 2.5 4.5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        Tim Kerja Tujuan
                                    </dt>
                                    <dd class="font-mono font-semibold text-[#005596]">IPDS (Sisa 1 Kuota)</dd>
                                </div>

                                <div class="flex items-center justify-between gap-4">
                                    <dt class="text-[#475569] flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="8" cy="8" r="5.5"/></svg>
                                        Status
                                    </dt>
                                    <dd class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#6CBE45]/15 text-[#16A34A]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span>
                                        Siap Terbit
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <!-- Publish Settings -->
                        <div class="pt-5 border-t border-[#E2E8F0] space-y-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#475569]">Pengaturan Otomasi</h3>

                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" checked class="mt-0.5 accent-[#005596] rounded">
                                <div>
                                    <div class="text-xs font-semibold text-[#0F172A]">Kirim Akun via Email</div>
                                    <div class="text-[11px] text-[#475569]">Kirim kredensial login ke mahasiswa setelah disetujui</div>
                                </div>
                            </label>

                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" checked class="mt-0.5 accent-[#005596] rounded">
                                <div>
                                    <div class="text-xs font-semibold text-[#0F172A]">Generate Draf Surat Balasan</div>
                                    <div class="text-[11px] text-[#475569]">Siapkan PDF surat penerimaan resmi BPS Kab. Banjar</div>
                                </div>
                            </label>

                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input type="checkbox" checked class="mt-0.5 accent-[#005596] rounded">
                                <div>
                                    <div class="text-xs font-semibold text-[#0F172A]">Proteksi Blind Review</div>
                                    <div class="text-[11px] text-[#475569]">Kunci evaluasi 2 arah hingga masa magang berakhir</div>
                                </div>
                            </label>
                        </div>

                        <!-- Tip Box matching "Be Confidency" right rail -->
                        <div class="p-4 rounded-xl bg-[#005596]/8 border border-[#005596]/15 flex gap-3 items-start">
                            <span class="w-5 h-5 rounded-full bg-[#005596] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">i</span>
                            <div class="text-xs text-[#475569] leading-relaxed">
                                <strong class="text-[#0F172A] block mb-0.5">Tip: Brankas Digital PDF</strong>
                                Setelah diterbitkan, berkas surat pengantar dan SK magang tersimpan otomatis per gelombang dan tahun akademik.
                            </div>
                        </div>

                        <!-- Primary & Secondary Pill Buttons -->
                        <div class="space-y-2.5 pt-1">
                            <button
                                type="button"
                                onclick="alert('Pratinjau UI Fase 1: Data akan disimpan ke PostgreSQL/MySQL pada fase backend berikutnya.')"
                                class="w-full h-10 rounded-full bg-linear-to-b from-[#0066B3] to-[#005596] hover:from-[#005596] hover:to-[#003366] text-white text-xs font-semibold shadow-xs transition-all cursor-pointer"
                            >
                                Terbitkan &amp; Aktifkan Akun Peserta
                            </button>
                            <a
                                href="{{ route('landing') }}"
                                class="w-full h-10 rounded-full bg-white hover:bg-[#F8FAFC] border border-[#E2E8F0] text-[#0F172A] text-xs font-semibold flex items-center justify-center transition-colors"
                            >
                                Kembali ke Landing Page
                            </a>
                        </div>
                    </aside>

                </div>
            </main>

        </div>
    </div>

    <script>
        function selectTrack(btn, trackName, docCount) {
            document.querySelectorAll('.track-card').forEach(el => {
                el.className = 'track-card text-left p-4 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] hover:border-[#005596]/50 transition-all cursor-pointer';
            });
            btn.className = 'track-card text-left p-4 rounded-xl border-2 border-[#005596] bg-[#005596]/4 transition-all cursor-pointer';
            document.getElementById('summary-track').textContent = trackName;
            document.getElementById('summary-docs').textContent = docCount;
        }
    </script>
</body>
</html>
