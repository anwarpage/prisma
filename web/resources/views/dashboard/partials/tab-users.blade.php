@php
  use App\Models\User;
  $canManageLeadership = $user->isSuperAdmin();
  $canManageOperational = $user->isOperationalManager();
  $canViewAudit = $user->isSuperAdmin() || $user->isKepalaBps();
  $usersView = $usersView ?? 'accounts';
  $userFilters = $userFilters ?? ['status' => 'active', 'role' => ''];
  $activeKepalaBpsCount = $activeKepalaBpsCount ?? 1;
  $allowedRoleFilters = $user->isAdmin()
      ? [User::ROLE_MENTOR, User::ROLE_INTERN]
      : User::ALL_ROLES;
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Manajemen Pengguna</h1>
      <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        @if ($user->isSuperAdmin())
          Tata kelola seluruh akun sistem, rotasi Kepala BPS &amp; Admin Administrasi, status Dual-Hat pembimbing, serta audit keamanan.
        @elseif ($user->isAdmin())
          Pengelolaan akun Pembimbing dan Peserta Magang, reset kata sandi, penonaktifan, dan penghapusan akun salah input.
        @else
          Direktori pengguna aktif, status akun, dan riwayat audit tata kelola PRISMA (mode pemantauan baca-saja).
        @endif
      </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      @if ($canViewAudit)
        <nav class="db-seg-nav" aria-label="Tampilan pengguna">
          <a href="{{ route('dashboard', ['tab' => 'users', 'view' => 'accounts']) }}" class="{{ $usersView === 'accounts' ? 'is-active' : '' }}">Daftar Akun</a>
          <a href="{{ route('dashboard', ['tab' => 'users', 'view' => 'audit']) }}" class="{{ $usersView === 'audit' ? 'is-active' : '' }}">Audit Tata Kelola</a>
        </nav>
      @endif

      @if ($canManageOperational)
        <button type="button" onclick="openModal('modalAddIntern')" class="db-btn">Daftarkan Peserta</button>
        <button type="button" onclick="openModal('modalAddMentor')" class="db-btn">Daftarkan Pembimbing</button>
      @endif
      @if ($canManageLeadership)
        <button type="button" onclick="openModal('modalAddStaffAccount')" class="db-btn db-btn--primary">Tambah Pejabat / Admin</button>
      @endif
    </div>
  </div>

  @if ($canManageLeadership && $activeKepalaBpsCount !== 1)
    <div class="db-banner db-banner--warn" role="status">
      @if ($activeKepalaBpsCount === 0)
        <span><strong>Belum Ada Kepala BPS Aktif:</strong> Tambahkan atau angkat akun Kepala BPS agar pemantauan eksekutif dan akses Blind Review berjalan.</span>
      @else
        <span><strong>Masa Transisi Kepala BPS ({{ $activeKepalaBpsCount }} akun aktif):</strong> Jika serah terima jabatan telah selesai, nonaktifkan akun Kepala BPS sebelumnya agar akses lama tertutup.</span>
      @endif
    </div>
  @endif

  <div class="db-metrics">
    @unless ($user->isAdmin())
      <div class="db-metric">
        <div class="db-metric__label">Pengelola Sistem &amp; Kepala BPS</div>
        <div class="db-metric__val">{{ ($accountStats['super_admin'] ?? 0) + ($accountStats['kepala_bps'] ?? 0) }} <small>{{ $accountStats['super_admin'] ?? 0 }} TI · {{ $accountStats['kepala_bps'] ?? 0 }} Pimpinan</small></div>
      </div>
      <div class="db-metric">
        <div class="db-metric__label">Admin Administrasi</div>
        <div class="db-metric__val">{{ $accountStats['admin'] ?? 0 }}</div>
      </div>
    @endunless
    <div class="db-metric">
      <div class="db-metric__label">Pembimbing Aktif</div>
      <div class="db-metric__val">{{ $accountStats['mentor'] ?? 0 }}</div>
    </div>
    <div class="db-metric">
      <div class="db-metric__label">Peserta Magang Aktif</div>
      <div class="db-metric__val">{{ $accountStats['intern'] ?? 0 }}</div>
    </div>
    <div class="db-metric">
      <div class="db-metric__label">Akun Nonaktif / Arsip</div>
      <div class="db-metric__val">{{ $accountStats['inactive'] ?? 0 }}</div>
    </div>
  </div>

  @if ($usersView === 'audit' && $canViewAudit)
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Audit Log Tata Kelola Akun &amp; Divisi</h2>
          <div class="db-card__sub">Catatan permanen pembuatan akun, rotasi peran Kepala BPS/Admin, reset sandi, penonaktifan, penghapusan akun kosong, dan perubahan divisi.</div>
        </div>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Aksi</th>
              <th>Pelaku</th>
              <th>Target</th>
              <th>Alasan / Keterangan</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($governanceLogs as $glog)
              <tr>
                <td style="font-size:12px;color:var(--u-muted);white-space:nowrap;font-variant-numeric:tabular-nums;">
                  {{ $glog->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}
                </td>
                <td><span class="ui-chip {{ $glog->action_tone }}">{{ $glog->action_label }}</span></td>
                <td>
                  <div style="font-weight:500;">{{ $glog->actor_name }}</div>
                  <div style="font-size:11.5px;color:var(--u-muted);">{{ $glog->actor_snapshot['role'] ?? 'CLI' }}</div>
                </td>
                <td>
                  <div style="font-weight:500;">{{ $glog->target_name }}</div>
                  @if (! empty($glog->target_snapshot['email']))
                    <div style="font-size:11.5px;color:var(--u-muted);">{{ $glog->target_snapshot['email'] }}</div>
                  @endif
                </td>
                <td style="font-size:12.5px;color:var(--u-muted);">
                  {{ $glog->reason ?? '—' }}
                  @if (! empty($glog->metadata['from_role']) && ! empty($glog->metadata['to_role']))
                    <div style="font-size:11.5px;margin-top:2px;">{{ $glog->metadata['from_role'] }} &rarr; {{ $glog->metadata['to_role'] }}</div>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" style="text-align:center;padding:32px;color:var(--u-muted);">Belum ada riwayat audit tata kelola yang tercatat.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($governanceLogs instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $governanceLogs->total() > 0)
        @include('dashboard.partials.pager', ['paginator' => $governanceLogs])
      @endif
    </div>
  @else
    <div class="db-toolbar">
      <div class="db-toolbar__group">
        <nav class="db-seg-nav" aria-label="Filter status akun">
          <a href="{{ route('dashboard', ['tab' => 'users', 'user_status' => 'active', 'user_role' => $userFilters['role']]) }}" class="{{ $userFilters['status'] === 'active' ? 'is-active' : '' }}">Aktif</a>
          <a href="{{ route('dashboard', ['tab' => 'users', 'user_status' => 'inactive', 'user_role' => $userFilters['role']]) }}" class="{{ $userFilters['status'] === 'inactive' ? 'is-active' : '' }}">Nonaktif / Arsip ({{ $accountStats['inactive'] ?? 0 }})</a>
          <a href="{{ route('dashboard', ['tab' => 'users', 'user_status' => 'all', 'user_role' => $userFilters['role']]) }}" class="{{ $userFilters['status'] === 'all' ? 'is-active' : '' }}">Semua</a>
        </nav>

        <select class="db-select" style="width:auto;min-width:170px;height:34px;" aria-label="Filter peran pengguna" onchange="window.location.href = this.value">
          <option value="{{ route('dashboard', ['tab' => 'users', 'user_status' => $userFilters['status']]) }}" @selected($userFilters['role'] === '')>Semua Peran</option>
          @foreach ($allowedRoleFilters as $rk)
            <option value="{{ route('dashboard', ['tab' => 'users', 'user_status' => $userFilters['status'], 'user_role' => $rk]) }}" @selected($userFilters['role'] === $rk)>{{ User::ROLE_LABELS[$rk] ?? $rk }}</option>
          @endforeach
        </select>
      </div>

      <label class="db-local-search" aria-label="Saring pengguna">
        <x-ui.icon name="search" size="16" />
        <input type="search" data-tab-search="users" placeholder="Saring nama, email, atau peran..." autocomplete="off">
      </label>
    </div>

    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Pengguna &amp; Hak Akses</h2>
          <div class="db-card__sub">Pegawai mutasi atau purna tugas dinonaktifkan agar arsip tetap utuh. Penghapusan permanen hanya tersedia untuk akun baru yang belum pernah digunakan.</div>
        </div>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Pengguna</th>
              <th>Peran</th>
              <th>Keterangan</th>
              <th>Status</th>
              @if ($canManageOperational)
                <th style="text-align:right;">Tindakan</th>
              @endif
            </tr>
          </thead>
          <tbody>
            @forelse ($accounts as $acc)
              @php
                $accPhoto = $acc->isIntern() ? $acc->internProfile?->photo_url : $acc->photo_url;
                $accInitials = collect(explode(' ', $acc->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                $canManageThis = $canManageOperational && ! $acc->is($user) && ($user->isSuperAdmin() || in_array($acc->role, [User::ROLE_MENTOR, User::ROLE_INTERN], true));
                $canToggleDualHat = $canManageLeadership && in_array($acc->role, [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true);
                $canHardDeleteAcc = $canManageThis && in_array($acc->id, $deletableUserIds ?? [], true);
                $roleTone = match ($acc->role) {
                    User::ROLE_SUPER_ADMIN => 'ui-chip--accent',
                    User::ROLE_KEPALA_BPS => 'ui-chip--orange',
                    User::ROLE_ADMIN => 'ui-chip--sky',
                    User::ROLE_MENTOR => 'ui-chip--green',
                    default => '',
                };
              @endphp
              <tr data-searchable-row="{{ $acc->name }} {{ $acc->email }} {{ $acc->roleLabel() }}">
                <td>
                  <div style="display:flex;align-items:center;gap:10px;">
                    @if ($accPhoto)
                      <img src="{{ $accPhoto }}" alt="{{ $acc->name }}" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="width:40px;height:40px;border-radius:10px;object-fit:cover;object-position:50% 18%;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
                    @else
                      <span class="ui-avatar" style="width:40px;height:40px;font-size:12px;border-radius:10px;flex-shrink:0;">{{ $accInitials }}</span>
                    @endif
                    <div style="min-width:0;">
                      <div style="font-weight:500;">{{ $acc->name }}@if ($acc->is($user)) <span style="color:var(--u-muted);font-weight:400;">(Anda)</span>@endif</div>
                      <div style="font-size:12px;color:var(--u-muted);">{{ $acc->email }}</div>
                    </div>
                  </div>
                </td>
                <td>
                  <div style="display:flex;flex-wrap:wrap;gap:4px;">
                    <span class="ui-chip {{ $roleTone }}">{{ $acc->shortRoleLabel() }}</span>
                    @if ($acc->isDualHatMentor())
                      <span class="ui-chip ui-chip--green" style="font-size:11px;">+ Pembimbing</span>
                    @endif
                  </div>
                </td>
                <td style="font-size:12px;color:var(--u-muted);">
                  @if (! $acc->is_active && $acc->deactivation_reason)
                    <div style="color:var(--p-danger, #dc2626);font-weight:500;">{{ $acc->deactivation_reason }}</div>
                    @if ($acc->deactivated_at)
                      <div>{{ $acc->deactivated_at->locale('id')->translatedFormat('d M Y') }}{{ $acc->deactivatedBy ? ' · oleh ' . $acc->deactivatedBy->name : '' }}</div>
                    @endif
                  @elseif ($acc->internProfile)
                    {{ $acc->internProfile->institution?->canonical_name ?? 'Belum melengkapi biodata' }}
                  @elseif ($acc->mentorProfile)
                    {{ $acc->mentorProfile->division_name }}@if ($acc->mentorProfile->nip) · NIP {{ $acc->mentorProfile->nip }}@endif
                  @else
                    —
                  @endif
                </td>
                <td>
                  @if ($acc->is_active)
                    <span class="ui-chip ui-chip--ok"><span class="ui-dot"></span>Aktif</span>
                  @else
                    <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Nonaktif</span>
                  @endif
                </td>
                @if ($canManageOperational)
                  <td style="text-align:right;white-space:nowrap;">
                    @if ($canManageThis || $canToggleDualHat)
                      <x-db.action-menu label="Aksi" :aria-label="'Aksi untuk ' . $acc->name" width="268px">
                        @if ($canManageLeadership && ! $acc->is($user) && ! $acc->isIntern())
                          <x-db.action-item
                            icon="shield-check"
                            label="Ubah Peran / Rotasi"
                            description="Pindah peran (Kepala BPS, Admin, TI, Pembimbing)"
                            onclick="openChangeRoleModal({{ Js::from(['id' => $acc->id, 'name' => $acc->name, 'role' => $acc->role, 'url' => route('dashboard.accounts.update', $acc)]) }})"
                          />
                        @endif

                        @if ($canToggleDualHat)
                          <form action="{{ route('dashboard.accounts.update', $acc) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <x-db.action-item
                              type="submit"
                              name="action"
                              value="toggle_mentor"
                              icon="users"
                              :label="$acc->is_mentor_active ? 'Nonaktifkan Rangkap Pembimbing' : 'Aktifkan Rangkap Pembimbing'"
                              :description="$acc->is_mentor_active ? 'Hentikan penugasan sebagai mentor baru' : 'Izinkan membimbing peserta (Dual-Hat)'"
                            />
                          </form>
                        @endif

                        @if ($canManageThis)
                          <form action="{{ route('dashboard.accounts.update', $acc) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <x-db.action-item
                              type="submit"
                              name="action"
                              value="reset_password"
                              icon="key"
                              label="Reset Sandi"
                              description="Kata sandi lama langsung tidak berlaku"
                              :data-confirm="'Reset kata sandi ' . $acc->name . '? Kata sandi lama langsung tidak berlaku.'"
                              onclick="return openConfirmModal(this, this.dataset.confirm, false)"
                            />
                          </form>
                          <x-db.action-divider />
                          @if ($acc->is_active)
                            <x-db.action-item
                              icon="ban"
                              label="Nonaktifkan / Offboard"
                              description="Untuk mutasi, purna tugas, atau sertijab"
                              :danger="true"
                              onclick="openDeactivateModal({{ Js::from(['id' => $acc->id, 'name' => $acc->name, 'url' => route('dashboard.accounts.update', $acc)]) }})"
                            />
                          @else
                            <form action="{{ route('dashboard.accounts.update', $acc) }}" method="POST">
                              @csrf
                              @method('PATCH')
                              <x-db.action-item
                                type="submit"
                                name="action"
                                value="activate"
                                icon="circle-check"
                                label="Aktifkan Kembali"
                                description="Buka kembali akses masuk pengguna"
                              />
                            </form>
                          @endif

                          @if ($canHardDeleteAcc)
                            <form action="{{ route('dashboard.accounts.update', $acc) }}" method="POST">
                              @csrf
                              @method('PATCH')
                              <x-db.action-item
                                type="submit"
                                name="action"
                                value="delete"
                                icon="trash-2"
                                label="Hapus Permanen (Salah Input)"
                                description="Akun belum pernah dipakai & 0 riwayat"
                                :danger="true"
                                :data-confirm="'Hapus permanen akun ' . $acc->name . '? Aksi ini tidak dapat dibatalkan.'"
                                onclick="return openConfirmModal(this, this.dataset.confirm, true)"
                              />
                            </form>
                          @endif
                        @endif
                      </x-db.action-menu>
                    @endif
                  </td>
                @endif
              </tr>
            @empty
              <tr>
                <td colspan="{{ $canManageOperational ? 5 : 4 }}" style="text-align:center;padding:32px;color:var(--u-muted);">Tidak ada pengguna pada filter yang dipilih.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @include('dashboard.partials.pager', ['paginator' => $accounts])
    </div>
  @endif
</div>
