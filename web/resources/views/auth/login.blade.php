<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Masuk Portal Internal — PRISMA BPS Kabupaten Banjar</title>
    <meta name="description" content="Portal autentikasi internal PRISMA untuk Kepala BPS, Mentor Pembimbing, dan Peserta Magang di BPS Kabupaten Banjar.">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#0F172A] font-sans antialiased flex flex-col justify-between selection:bg-[#005596] selection:text-white">

    <!-- Top Navigation Bar -->
    <header class="w-full border-b border-[#E2E8F0] bg-white/90 backdrop-blur-xs">
        <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
            <a href="{{ route('landing') }}" class="flex items-center gap-3 group">
                <img src="{{ asset('assets/logos/logo-bps.svg') }}" alt="Logo Resmi BPS" class="h-8 w-auto">
                <div class="leading-tight">
                    <span class="font-bold text-base tracking-tight text-[#0F172A] group-hover:text-[#005596] transition-colors">PRISMA</span>
                    <span class="block text-[11px] font-medium text-[#475569]">BPS Kabupaten Banjar</span>
                </div>
            </a>
            <a href="{{ route('landing') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#475569] hover:text-[#005596] transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M10 12 6 8l4-4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Kembali ke Beranda
            </a>
        </div>
    </header>

    <!-- Main Content: Two-Column Clean Enterprise Card ("Be Confidency" + BPS Brand Guidelines) -->
    <main class="flex-1 flex items-center justify-center p-6">
        <div class="w-full max-w-4xl grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Left Column: Login Form Card (7 cols) -->
            <section class="lg:col-span-7 bg-white rounded-2xl border border-[#E2E8F0] p-7 sm:p-9 shadow-xs">
                <div class="mb-6">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-[#005596]/10 text-[#005596] mb-3">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#005596]"></span>
                        Sistem Manajemen Internal
                    </span>
                    <h1 class="text-2xl font-bold text-[#0F172A] tracking-tight">Masuk ke Portal PRISMA</h1>
                    <p class="text-sm text-[#475569] mt-1">Gunakan alamat email yang terdaftar pada surat pengajuan atau akun pegawai BPS.</p>
                </div>

                @if (session('status'))
                    <div class="mb-5 p-3.5 rounded-xl bg-[#16A34A]/10 border border-[#16A34A]/20 text-xs font-medium text-[#16A34A]">
                        {{ session('status') }}
                    </div>
                @endif

                <form action="{{ route('login.submit') }}" method="POST" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-[#475569] mb-2">Alamat Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            required
                            autocomplete="email"
                            value="{{ old('email', 'mentor.ipds@bps.go.id') }}"
                            placeholder="nama@bps.go.id atau mahasiswa@ulm.ac.id"
                            class="w-full h-11 px-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-sm text-[#0F172A] placeholder:text-[#475569]/60 focus:outline-none focus:border-[#005596] focus:bg-white transition-colors"
                        >
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-[#475569]">Kata Sandi</label>
                            <span class="text-xs text-[#475569]">Lupa sandi? Hubungi Admin IPDS</span>
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            value="password123"
                            class="w-full h-11 px-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] text-sm text-[#0F172A] focus:outline-none focus:border-[#005596] focus:bg-white transition-colors"
                        >
                    </div>

                    <!-- Quick Role Selector for Phase 1 UI Inspection -->
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-[#475569] mb-2">Simulasi Role Akses (Pratinjau UI)</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5" id="role-cards">
                            <label class="cursor-pointer">
                                <input type="radio" name="role" value="SUPER_ADMIN" class="peer sr-only" onchange="fillDemo('kepala.banjar@bps.go.id')">
                                <div class="p-3 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] peer-checked:border-[#005596] peer-checked:bg-[#005596]/5 transition-all">
                                    <div class="text-xs font-semibold text-[#0F172A]">Kepala BPS</div>
                                    <div class="text-[11px] text-[#475569] font-mono mt-0.5">SUPER_ADMIN</div>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="role" value="MENTOR" class="peer sr-only" checked onchange="fillDemo('mentor.ipds@bps.go.id')">
                                <div class="p-3 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] peer-checked:border-[#005596] peer-checked:bg-[#005596]/5 transition-all">
                                    <div class="text-xs font-semibold text-[#0F172A]">Mentor / Staf</div>
                                    <div class="text-[11px] text-[#6CBE45] font-mono mt-0.5">MENTOR</div>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="role" value="INTERN" class="peer sr-only" onchange="fillDemo('230104040212@mhs.ulm.ac.id')">
                                <div class="p-3 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] peer-checked:border-[#005596] peer-checked:bg-[#005596]/5 transition-all">
                                    <div class="text-xs font-semibold text-[#0F172A]">Anak Magang</div>
                                    <div class="text-[11px] text-[#F7941E] font-mono mt-0.5">INTERN</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            class="w-full h-11 rounded-full bg-[#005596] hover:bg-[#003366] text-white font-semibold text-sm shadow-xs transition-colors flex items-center justify-center gap-2 cursor-pointer"
                        >
                            <span>Masuk ke Portal PRISMA</span>
                            <svg class="w-4 h-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3.5 8h9M8.5 4l4 4-4 4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </div>
                </form>
            </section>

            <!-- Right Column: Summary & Access Information Card ("Be Confidency" right-rail pattern, 5 cols) -->
            <aside class="lg:col-span-5 bg-white rounded-2xl border border-[#E2E8F0] p-6 sm:p-7 space-y-6">
                <div>
                    <h2 class="text-base font-semibold text-[#0F172A]">Informasi Akses & Privasi</h2>
                    <p class="text-xs text-[#475569] mt-1">PRISMA menerapkan kontrol akses berbasis peran (Server-Side RBAC) di lingkungan BPS Kabupaten Banjar.</p>
                </div>

                <dl class="space-y-3.5 text-sm border-t border-b border-[#E2E8F0] py-4">
                    <div class="flex items-center justify-between">
                        <dt class="text-[#475569] text-xs">Metode Login</dt>
                        <dd class="font-medium text-xs text-[#0F172A] font-mono">Email &amp; Session Guard</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-[#475569] text-xs">Pendaftaran Akun</dt>
                        <dd class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-[#6CBE45]/15 text-[#16A34A]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A]"></span>
                            Dikelola Admin BPS
                        </dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-[#475569] text-xs">Sistem Evaluasi</dt>
                        <dd class="font-medium text-xs text-[#0F172A]">2-Way Blind Review</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-[#475569] text-xs">Jalur Magang</dt>
                        <dd class="font-medium text-xs text-[#F7941E]">Mandiri &amp; Maganghub</dd>
                    </div>
                </dl>

                <!-- Tip Box matching the reference screenshot -->
                <div class="p-4 rounded-xl bg-[#005596]/6 border border-[#005596]/15 flex gap-3 items-start">
                    <span class="w-5 h-5 rounded-full bg-[#005596] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">i</span>
                    <div class="text-xs text-[#475569] leading-relaxed">
                        <strong class="text-[#0F172A] block mb-0.5">Belum memiliki akun?</strong>
                        Akun peserta dibuat otomatis oleh Mentor/Staf BPS setelah surat pengantar kampus atau berkas seleksi Maganghub Kemnaker disetujui.
                    </div>
                </div>

                <div class="pt-1">
                    <a href="{{ url('/admin/login') }}" class="w-full h-10 rounded-full border border-[#E2E8F0] hover:border-[#005596] text-xs font-semibold text-[#0F172A] hover:text-[#005596] flex items-center justify-center transition-colors">
                        Buka Panel FilamentPHP (/admin/login)
                    </a>
                </div>
            </aside>

        </div>
    </main>

    <!-- Footer -->
    <footer class="w-full py-5 px-6 text-center text-xs text-[#475569]">
        &copy; 2026 Badan Pusat Statistik (BPS) Kabupaten Banjar &middot; Sistem PRISMA
    </footer>

    <script>
        function fillDemo(email) {
            document.getElementById('email').value = email;
        }
    </script>
</body>
</html>
