<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <h1>Manajemen Pengguna</h1>
    <div style="display:flex;flex-wrap:wrap;gap:8px;">
      <button type="button" onclick="openModal('modalAddIntern')" class="db-btn">Daftarkan Peserta Magang</button>
      <button type="button" onclick="openModal('modalAddMentor')" class="db-btn db-btn--primary">Daftarkan Pembimbing</button>
    </div>
  </div>

  <div class="db-metrics">
    <div class="db-metric">
      <div class="db-metric__label">Super Admin</div>
      <div class="db-metric__val">{{ $accountStats['super_admin'] }}</div>
    </div>
    <div class="db-metric">
      <div class="db-metric__label">Pembimbing</div>
      <div class="db-metric__val">{{ $accountStats['mentor'] }}</div>
    </div>
    <div class="db-metric">
      <div class="db-metric__label">Peserta Magang</div>
      <div class="db-metric__val">{{ $accountStats['intern'] }}</div>
    </div>
    <div class="db-metric">
      <div class="db-metric__label">Akun Nonaktif</div>
      <div class="db-metric__val">{{ $accountStats['inactive'] }}</div>
    </div>
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Pengguna & Hak Akses</h2>
        <div class="db-card__sub">Akun baru mendapat kata sandi sementara acak yang hanya tampil sekali di layar. Pemilik akun bisa menggantinya di Akun Saya.</div>
      </div>
      <label class="db-local-search" aria-label="Saring pengguna">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="search" data-tab-search="users" placeholder="Saring nama, email, atau peran..." autocomplete="off">
      </label>
    </div>
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Pengguna</th>
            <th>Peran</th>
            <th>Keterangan</th>
            <th>Status</th>
            <th style="text-align:right;">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($accounts as $acc)
            @php
              $accPhoto = $acc->isIntern() ? $acc->internProfile?->photo_url : $acc->photo_url;
              $accInitials = collect(explode(' ', $acc->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
            @endphp
            <tr data-searchable-row="{{ $acc->name }} {{ $acc->email }} {{ $roleLabels[$acc->role] ?? $acc->role }}">
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  @if ($accPhoto)
                    <img src="{{ $accPhoto }}" alt="{{ $acc->name }}" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="width:40px;height:40px;border-radius:10px;object-fit:cover;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
                  @else
                    <span class="ui-avatar" style="width:40px;height:40px;font-size:12px;border-radius:10px;flex-shrink:0;">{{ $accInitials }}</span>
                  @endif
                  <div style="min-width:0;">
                    <div style="font-weight:500;">{{ $acc->name }}@if ($acc->is($user)) <span style="color:var(--u-muted);font-weight:400;">(Anda)</span>@endif</div>
                    <div style="font-size:12px;color:var(--u-muted);">{{ $acc->email }}</div>
                  </div>
                </div>
              </td>
              <td><span class="ui-chip">{{ $roleLabels[$acc->role] ?? $acc->role }}</span></td>
              <td style="font-size:12px;color:var(--u-muted);">
                @if ($acc->internProfile)
                  {{ $acc->internProfile->institution?->canonical_name }}
                @elseif ($acc->mentorProfile)
                  NIP {{ $acc->mentorProfile->nip }} · Fungsi {{ $acc->mentorProfile->bps_division }}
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
              <td style="text-align:right;white-space:nowrap;">
                @unless ($acc->is($user))
                  <x-db.action-menu label="Aksi" :aria-label="'Aksi untuk ' . $acc->name" width="256px">
                    <form action="{{ route('dashboard.accounts.update', $acc) }}" method="POST">
                      @csrf
                      @method('PATCH')
                      @if ($acc->mentorProfile && $acc->isMentor())
                        <x-db.action-item
                          type="submit"
                          name="action"
                          value="promote"
                          icon="shield-check"
                          label="Jadikan Super Admin"
                          description="Berikan akses penuh kelola sistem"
                          :data-confirm="'Jadikan ' . $acc->name . ' Super Admin? Ia akan mendapat akses penuh ke seluruh data dan pengaturan.'"
                          onclick="return openConfirmModal(this, this.dataset.confirm, false)"
                        />
                      @elseif ($acc->mentorProfile && $acc->isSuperAdmin())
                        <x-db.action-item
                          type="submit"
                          name="action"
                          value="demote"
                          icon="user"
                          label="Jadikan Pembimbing"
                          description="Kembalikan peran menjadi pembimbing BPS"
                          :data-confirm="'Kembalikan ' . $acc->name . ' menjadi Pembimbing?'"
                          onclick="return openConfirmModal(this, this.dataset.confirm, false)"
                        />
                      @endif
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
                      <x-db.action-divider />
                      @if ($acc->is_active)
                        <x-db.action-item
                          type="submit"
                          name="action"
                          value="deactivate"
                          icon="no-symbol"
                          label="Nonaktifkan Akun"
                          description="Kunci akses masuk sampai diaktifkan lagi"
                          :danger="true"
                          :data-confirm="'Nonaktifkan akun ' . $acc->name . '? Ia tidak akan bisa masuk sampai diaktifkan kembali.'"
                          onclick="return openConfirmModal(this, this.dataset.confirm, true)"
                        />
                      @else
                        <x-db.action-item
                          type="submit"
                          name="action"
                          value="activate"
                          icon="check-circle"
                          label="Aktifkan Akun"
                          description="Buka kembali akses masuk pengguna"
                        />
                      @endif
                    </form>
                  </x-db.action-menu>
                @endunless
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @include('dashboard.partials.pager', ['paginator' => $accounts])
  </div>
</div>
