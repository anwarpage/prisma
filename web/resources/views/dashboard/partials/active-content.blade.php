@if ($isLockedIntern)
  <div class="db-banner db-banner--warn" role="status">
    <span><strong>Mode Arsip (Hanya Baca):</strong> Masa magang Anda telah selesai. Anda tetap dapat masuk untuk melihat dan mengunduh riwayat, surat, proyek, serta evaluasi, namun seluruh fitur perubahan telah dikunci.</span>
  </div>
@endif

@if ($mustChangePassword)
  <div class="db-banner db-banner--warn" role="alert">
    <span><strong>Ganti Kata Sandi Default:</strong> Demi keamanan akun, ubah kata sandi default Anda di bawah ini sebelum menggunakan fitur PRISMA lainnya.</span>
  </div>
@elseif ($needsOnboarding)
  <div class="db-banner db-banner--warn" role="alert">
    <span><strong>Wajib Lengkapi Data Diri:</strong> Isi dan simpan formulir data diri di bawah ini terlebih dahulu sebelum mengakses menu lainnya.</span>
  </div>
@endif

@if ($activeTab !== 'activities')
  @include('dashboard.partials.inbox-context-banner')
@endif

<!-- RENDER HANYA TAB AKTIF (menghindari payload HTML multi-MB dari tab tersembunyi) -->
@if ($activeTab === 'overview')
  <section data-tab-panel="overview">
    @if (! $isLockedIntern && ! $needsOnboarding && $profileIncomplete)
      <div class="db-banner db-banner--info" style="margin-bottom:20px;">
        <span>{{ $profileIncompleteText }}</span>
        <button type="button" class="db-btn db-btn--sm" onclick="switchTab('profile', 'Akun Saya')">Lengkapi Sekarang</button>
      </div>
    @endif
    @include('dashboard.partials.tab-overview')
  </section>
@elseif ($activeTab === 'activities')
  <section data-tab-panel="activities">
    @include('dashboard.partials.tab-activities')
  </section>
@elseif ($activeTab === 'interns' && $user->isStaff())
  <section data-tab-panel="interns">
    @include('dashboard.partials.tab-interns')
  </section>
@elseif ($activeTab === 'logbooks')
  <section data-tab-panel="logbooks">
    @include('dashboard.partials.tab-logbooks')
  </section>
@elseif ($activeTab === 'intern-detail' && isset($detailIntern))
  <section data-tab-panel="intern-detail">
    @include('dashboard.partials.tab-intern-detail')
  </section>
@elseif ($activeTab === 'mentor-detail' && isset($detailMentor))
  <section data-tab-panel="mentor-detail">
    @include('dashboard.partials.tab-mentor-detail')
  </section>
@elseif ($activeTab === 'mentors' && $user->canViewAllOfficeData())
  <section data-tab-panel="mentors">
    @include('dashboard.partials.tab-mentors')
  </section>
@elseif ($activeTab === 'archives')
  <section data-tab-panel="archives">
    @include('dashboard.partials.tab-archives')
  </section>
@elseif ($activeTab === 'projects')
  <section data-tab-panel="projects">
    @include('dashboard.partials.tab-projects')
  </section>
@elseif ($activeTab === 'project-detail' && isset($detailProject))
  <section data-tab-panel="project-detail">
    @include('dashboard.partials.tab-project-detail')
  </section>
@elseif (in_array($activeTab, ['project-create', 'project-edit'], true))
  <section data-tab-panel="{{ $activeTab }}">
    @include('dashboard.partials.tab-project-form')
  </section>
@elseif ($activeTab === 'reviews')
  <section data-tab-panel="reviews">
    @include('dashboard.partials.tab-reviews')
  </section>
@elseif ($activeTab === 'profile')
  <section data-tab-panel="profile">
    @include('dashboard.partials.tab-profile')
  </section>
@elseif ($activeTab === 'settings')
  <section data-tab-panel="settings">
    @include('dashboard.partials.tab-settings')
  </section>
@elseif ($activeTab === 'users' && $user->canViewAllOfficeData())
  <section data-tab-panel="users">
    @include('dashboard.partials.tab-users')
  </section>
@endif
