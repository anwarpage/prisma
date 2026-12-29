@php
  /** @var \App\Models\InternProject $proj */
  $proj = $detailProject;
  $members = $proj->resolvedMembers();
  $isTeam = $members->count() > 1;
  $mentorsList = $proj->relatedMentors();
  $links = $proj->resolvedLinks();
  $notes = $proj->milestones;

  $canEdit = $proj->canBeEditedBy($user);
  $canDelete = $proj->canBeDeletedBy($user);
  $canAddNotes = $proj->canManageMilestonesBy($user);

  $docPreviewUrl = $proj->document_path ? route('dashboard.archives.preview', ['type' => 'project', 'id' => $proj->id]) : null;
  $docDownloadUrl = $proj->document_path ? route('dashboard.archives.download', ['type' => 'project', 'id' => $proj->id]) : null;
  $attachmentCount = count($links) + ($docPreviewUrl ? 1 : 0);
  $returnScope = ($user->isDualHatMentor() && request()->query('scope') === 'mine') ? 'mine' : null;
  $backToProjectsUrl = route('dashboard', array_filter(['tab' => 'projects', 'scope' => $returnScope]));
  $editProjectUrl = route('dashboard.projects.edit', array_filter(['project' => $proj, 'scope' => $returnScope]));

  $initialsOf = static function (?string $name): string {
      $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
      $letters = collect($parts)->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('');

      return $letters !== '' ? $letters : 'P';
  };
@endphp

<div style="display:grid;gap:20px;">
  <!-- Top Return & Action Strip (Selaras dengan Detail Peserta & Detail Mentor) -->
  <x-db.detail-header
    :back-url="$backToProjectsUrl"
    back-label="Kembali ke Proyek Akhir"
  >
    @if ($canEdit)
      <a href="{{ $editProjectUrl }}" class="db-btn db-btn--primary db-btn--sm">
        <x-ui.icon name="pencil" size="14" />
        <span>Edit Proyek</span>
      </a>
    @endif

    @if ($canDelete)
      <x-db.action-menu :compact="true" aria-label="Opsi lanjutan proyek" width="236px">
        <x-db.action-item
          icon="trash-2"
          label="Hapus Proyek"
          description="Perlu verifikasi judul proyek"
          :danger="true"
          onclick="openDeleteProjectModal()"
        />
      </x-db.action-menu>
    @endif
  </x-db.detail-header>

  <!-- Project Hero Card (Bersih, tanpa informasi redundan) -->
  <section class="db-card db-detail-card" aria-label="Ringkasan proyek">
    <div class="db-detail-hero">
      <div class="db-detail-hero__who db-proj-detail-who">
        <div class="db-proj-detail-icon" aria-hidden="true">
          <x-ui.icon :name="$proj->category_icon" size="24" />
        </div>

        <div class="db-detail-identity">
          <div class="db-detail-identity__top">
            <h1 class="db-detail-identity__name">{{ $proj->title }}</h1>
          </div>

          <div class="db-detail-identity__org">
            {{ $proj->category_label }}
          </div>

          <dl class="db-detail-meta-grid db-proj-meta-grid">
            <div>
              <dt>Pembimbing</dt>
              <dd>
                @if ($mentorsList->isNotEmpty())
                  @foreach ($mentorsList as $mnt)
                    @php
                      $canOpenMentor = $user->canViewAllOfficeData()
                          || ($user->isMentor() && (int) $user->mentorProfile?->id === (int) $mnt->id)
                          || ($user->isIntern() && $user->internProfile?->wasMentoredBy($mnt->id));
                    @endphp
                    <div>
                      @if ($canOpenMentor)
                        <a href="{{ route('dashboard.mentors.show', $mnt) }}" style="color:var(--p-accent);text-decoration:none;font-weight:600;">{{ $mnt->user?->name ?? '-' }}</a>
                      @else
                        <span>{{ $mnt->user?->name ?? '-' }}</span>
                      @endif
                    </div>
                  @endforeach
                @else
                  <span style="color:var(--u-muted);font-weight:400;">Belum ditetapkan</span>
                @endif
              </dd>
            </div>
            <div>
              <dt>Dibuat</dt>
              <dd style="font-variant-numeric:tabular-nums;">{{ $proj->created_at?->locale('id')->translatedFormat('d M Y') ?? '-' }}</dd>
            </div>
            <div>
              <dt>Diperbarui</dt>
              <dd style="font-variant-numeric:tabular-nums;">{{ $proj->updated_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }} WITA</dd>
            </div>
          </dl>
        </div>
      </div>

      <div class="db-detail-hero__kpis" aria-label="Ringkasan metrik proyek">
        <div class="db-detail-kpi">
          <span>Anggota</span>
          <strong>{{ $members->count() }} <small>orang</small></strong>
        </div>
        <div class="db-detail-kpi">
          <span>Lampiran</span>
          <strong>{{ $attachmentCount }} <small>item</small></strong>
        </div>
        <div class="db-detail-kpi">
          <span>Catatan</span>
          <strong>{{ $notes->count() }} <small>entri</small></strong>
        </div>
      </div>
    </div>
  </section>

  <!-- Systematic 2-Column Workspace Layout -->
  <div class="db-proj-detail-grid">
    <!-- KOLOM KIRI: RINGKASAN, LAMPIRAN, CATATAN DISKUSI -->
    <div style="display:grid;gap:20px;align-content:start;min-width:0;">
      <!-- 1. Ringkasan Proyek -->
      <section class="db-card">
        <div class="db-card__head">
          <h2 class="db-card__title">Ringkasan Proyek</h2>
        </div>
        <div class="db-card__body" style="display:grid;gap:20px;">
          <div class="db-detail-bio-group">
            <div class="db-detail-bio-group__label">Deskripsi</div>
            <div class="db-proj-prose">{{ $proj->description }}</div>
          </div>

          @if (! empty($proj->tech_stack))
            <div class="db-detail-bio-group">
              <div class="db-detail-bio-group__label">Teknologi &amp; Tools</div>
              <div class="db-proj-card__stack">
                @foreach ($proj->tech_stack as $tag)
                  <span class="db-proj-stack-item">{{ $tag }}</span>
                @endforeach
              </div>
            </div>
          @endif
        </div>
      </section>

      <!-- 2. Tautan & Berkas Lampiran -->
      <section class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Tautan &amp; Berkas Lampiran</h2>
            <div class="db-card__sub">{{ count($links) }} tautan{{ $docPreviewUrl ? ' · 1 berkas PDF' : '' }}</div>
          </div>
        </div>

        <div class="db-card__body" style="display:grid;gap:10px;">
          @forelse ($links as $lnk)
            <a href="{{ $lnk['url'] }}" target="_blank" rel="noopener noreferrer" class="db-proj-link-row">
              <span class="db-proj-link-row__icon" aria-hidden="true">
                <x-ui.icon :name="$lnk['icon']" size="16" />
              </span>
              <div style="min-width:0;flex:1;">
                <div class="db-proj-link-row__label">{{ $lnk['label'] }}</div>
                <div class="db-proj-link-row__url">{{ $lnk['url'] }}</div>
              </div>
              <x-ui.icon name="external-link" size="14" style="color:var(--u-faint);flex-shrink:0;" />
            </a>
          @empty
            @if (! $docPreviewUrl)
              <div style="font-size:13px;color:var(--u-muted);">Belum ada tautan lampiran.</div>
            @endif
          @endforelse

          @if ($docPreviewUrl)
            <div class="db-proj-doc-row">
              <div style="display:flex;align-items:center;gap:12px;min-width:0;flex:1;">
                <span class="db-proj-link-row__icon db-proj-link-row__icon--pdf" aria-hidden="true">
                  <x-ui.icon name="file-pdf-box" size="18" />
                </span>
                <div style="min-width:0;">
                  <div class="db-proj-link-row__label">{{ $proj->document_display_name }}</div>
                  <div class="db-proj-link-row__url">Berkas PDF · User Guide / dokumentasi proyek</div>
                </div>
              </div>
              <div style="display:flex;flex-wrap:wrap;gap:6px;flex-shrink:0;">
                <button
                  type="button"
                  class="db-btn db-btn--sm"
                  onclick="openPdfPreview({{ Js::from($docPreviewUrl) }}, {{ Js::from($proj->document_display_name . ' — ' . $proj->title) }}, {{ Js::from($docDownloadUrl) }})"
                >Preview</button>
                <a href="{{ $docDownloadUrl }}" data-no-pjax class="db-btn db-btn--ghost db-btn--sm">Unduh</a>
              </div>
            </div>
          @endif
        </div>
      </section>

      <!-- 3. Catatan Diskusi & Progres -->
      <section class="db-card">
        <div class="db-card__head" style="flex-wrap:nowrap;gap:12px;">
          <div style="min-width:0;">
            <h2 class="db-card__title">Catatan Diskusi &amp; Progres</h2>
            <div class="db-card__sub">Ringkasan bimbingan dan perkembangan proyek (opsional)</div>
          </div>
          @if ($canAddNotes)
            <button type="button" class="db-btn db-btn--sm" style="flex-shrink:0;" onclick="toggleProjectNoteForm()">
              <x-ui.icon name="plus" size="14" />
              <span>Tulis Catatan</span>
            </button>
          @endif
        </div>

        <div class="db-card__body" style="display:grid;gap:16px;">
          @if ($canAddNotes)
            <form
              id="projectNoteAddForm"
              action="{{ route('dashboard.projects.milestones.store', $proj) }}"
              method="POST"
              class="db-proj-note-composer"
              style="display:none;"
            >
              @csrf
              <div class="db-proj-note-composer__row">
                <div class="db-field" style="flex:1;">
                  <label class="db-label" for="projNoteTitle">Topik Diskusi / Judul Catatan</label>
                  <input
                    id="projNoteTitle"
                    type="text"
                    name="title"
                    required
                    minlength="3"
                    maxlength="180"
                    placeholder="Mis. Bimbingan skema tabel kecamatan bersama pembimbing"
                    class="db-input"
                  >
                </div>
                <div class="db-field" style="width:165px;flex-shrink:0;">
                  <label class="db-label" for="projNoteDate">Tanggal</label>
                  <input id="projNoteDate" type="date" name="note_date" value="{{ today()->toDateString() }}" class="db-input">
                </div>
              </div>

              <div class="db-field">
                <label class="db-label" for="projNoteDesc">Isi Catatan (Opsional)</label>
                <textarea
                  id="projNoteDesc"
                  name="description"
                  rows="3"
                  maxlength="2000"
                  placeholder="Catat arahan pembimbing, keputusan fitur, atau langkah lanjut yang disepakati..."
                  class="db-textarea"
                ></textarea>
              </div>

              <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleProjectNoteForm(false)">Batal</button>
                <button type="submit" class="db-btn db-btn--primary db-btn--sm">Simpan Catatan</button>
              </div>
            </form>
          @endif

          @if ($notes->isNotEmpty())
            <ol class="db-proj-notes">
              @foreach ($notes as $note)
                @php $canEditThisNote = $note->canBeEditedBy($user, $proj); @endphp
                <li class="db-proj-note">
                  <div class="db-proj-note__rail" aria-hidden="true">
                    <span class="db-proj-note__dot {{ $note->isMentorNote() ? 'is-mentor' : '' }}"></span>
                  </div>

                  <div class="db-proj-note__content">
                    <div class="db-proj-note__top">
                      <div class="db-proj-note__meta">
                        <time datetime="{{ $note->effective_date?->toDateString() }}" class="db-proj-note__date">
                          {{ $note->effective_date?->locale('id')->translatedFormat('d M Y') ?? '-' }}
                        </time>
                        <span class="db-proj-summary__sep" aria-hidden="true">·</span>
                        <span class="db-proj-note__author">{{ $note->creator?->name ?? 'Peserta' }}</span>
                        <span class="db-proj-note__role {{ $note->isMentorNote() ? 'is-mentor' : '' }}">{{ $note->author_role_label }}</span>
                      </div>

                      @if ($canEditThisNote)
                        <div class="db-proj-note__actions">
                          <button
                            type="button"
                            class="db-btn db-btn--ghost db-btn--sm"
                            onclick="toggleEditProjectNote({{ $note->id }})"
                            aria-label="Edit catatan {{ $note->title }}"
                          >
                            <x-ui.icon name="pencil" size="13" />
                          </button>
                          <form
                            action="{{ route('dashboard.projects.milestones.destroy', [$proj, $note]) }}"
                            method="POST"
                            onsubmit="return openConfirmModal(this, {{ Js::from('Hapus catatan "' . $note->title . '"?') }}, true)"
                          >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="db-btn db-btn--ghost db-btn--sm" aria-label="Hapus catatan {{ $note->title }}">
                              <x-ui.icon name="trash-2" size="13" />
                            </button>
                          </form>
                        </div>
                      @endif
                    </div>

                    <div id="projectNoteView-{{ $note->id }}">
                      <h3 class="db-proj-note__title">{{ $note->title }}</h3>
                      @if ($note->description)
                        <p class="db-proj-note__body">{{ $note->description }}</p>
                      @endif
                    </div>

                    @if ($canEditThisNote)
                      <form
                        id="projectNoteEdit-{{ $note->id }}"
                        action="{{ route('dashboard.projects.milestones.update', [$proj, $note]) }}"
                        method="POST"
                        class="db-proj-note-composer"
                        style="display:none;margin-top:8px;"
                      >
                        @csrf
                        @method('PATCH')
                        <div class="db-proj-note-composer__row">
                          <div class="db-field" style="flex:1;">
                            <label class="db-label" for="editNoteTitle-{{ $note->id }}">Topik Catatan</label>
                            <input id="editNoteTitle-{{ $note->id }}" type="text" name="title" value="{{ $note->title }}" required minlength="3" maxlength="180" class="db-input">
                          </div>
                          <div class="db-field" style="width:165px;flex-shrink:0;">
                            <label class="db-label" for="editNoteDate-{{ $note->id }}">Tanggal</label>
                            <input id="editNoteDate-{{ $note->id }}" type="date" name="note_date" value="{{ $note->effective_date?->toDateString() }}" class="db-input">
                          </div>
                        </div>
                        <div class="db-field">
                          <label class="db-label" for="editNoteDesc-{{ $note->id }}">Isi Catatan</label>
                          <textarea id="editNoteDesc-{{ $note->id }}" name="description" rows="3" maxlength="2000" class="db-textarea">{{ $note->description }}</textarea>
                        </div>
                        <div style="display:flex;justify-content:flex-end;gap:8px;">
                          <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleEditProjectNote({{ $note->id }}, false)">Batal</button>
                          <button type="submit" class="db-btn db-btn--primary db-btn--sm">Simpan</button>
                        </div>
                      </form>
                    @endif
                  </div>
                </li>
              @endforeach
            </ol>
          @else
            <div style="font-size:13.5px;color:var(--u-muted);line-height:1.6;">
              Belum ada catatan diskusi. Bagian ini opsional — catat hasil bimbingan tatap muka atau progres penting kapan saja diperlukan.
            </div>
          @endif
        </div>
      </section>
    </div>

    <!-- KOLOM KANAN: SIDEBAR KONTEKS (TIM & PERAN + RIWAYAT AKTIVITAS) -->
    <aside class="db-proj-detail-side">
      <!-- 1. Tim & Peran (Bersih: hanya avatar, nama, dan peran) -->
      <section class="db-card">
        <div class="db-card__head">
          <h2 class="db-card__title">{{ $isTeam ? 'Tim & Peran' : 'Pembuat Proyek' }}</h2>
        </div>

        <div class="db-card__body" style="display:grid;gap:12px;">
          @foreach ($members as $entry)
            @php
              $mIntern = $entry['intern'];
              $mName = $mIntern->user?->name ?? 'Peserta';
              $mPhoto = $mIntern->photo_url;
              $canOpenMember = $user->canViewAllOfficeData()
                  || ($user->isMentor() && $mIntern->wasMentoredBy($user->mentorProfile?->id));
            @endphp
            <div class="db-proj-member-row">
              @if ($mPhoto)
                <img src="{{ $mPhoto }}" alt="{{ $mName }}" class="db-proj-member-row__avatar">
              @else
                <span class="db-proj-member-row__avatar" aria-hidden="true">{{ $initialsOf($mName) }}</span>
              @endif

              <div class="db-proj-member-row__text">
                <div class="db-proj-member-row__sentence">
                  @if ($canOpenMember)
                    <a href="{{ route('dashboard.interns.show', $mIntern) }}" class="db-proj-member-row__name">{{ $mName }}</a>
                  @else
                    <span class="db-proj-member-row__name">{{ $mName }}</span>
                  @endif
                  @if ($entry['role_name'])
                    <span class="db-proj-member-row__as">sebagai</span>
                    <span class="db-proj-member-row__role">{{ $entry['role_name'] }}</span>
                  @endif
                </div>
                @if ($isTeam && $entry['is_lead'])
                  <span class="db-proj-lead-tag">Koordinator</span>
                @endif
              </div>
            </div>
          @endforeach
        </div>
      </section>

      <!-- 2. Riwayat Aktivitas (Collapsible) -->
      @if ($proj->histories->isNotEmpty())
        <details class="db-card db-proj-history-details">
          <summary class="db-card__head" style="cursor:pointer;list-style:none;">
            <div>
              <h2 class="db-card__title">Riwayat ({{ $proj->histories->count() }})</h2>
              <div class="db-card__sub">Jejak pembaruan proyek &amp; catatan</div>
            </div>
            <x-ui.icon name="chevron-down" size="16" style="color:var(--u-muted);" />
          </summary>
          <div class="db-card__body" style="display:grid;gap:10px;max-height:300px;overflow-y:auto;">
            @foreach ($proj->histories as $h)
              <div style="padding-left:11px;border-left:2px solid var(--u-line-2);display:grid;gap:2px;">
                <div style="font-size:12.5px;font-weight:600;color:var(--p-heading);">{{ $h->title }}</div>
                @if ($h->note)
                  <div style="font-size:12px;color:var(--p-body);">{{ $h->note }}</div>
                @endif
                <div style="font-size:11px;color:var(--u-faint);">
                  {{ $h->actor?->name ?? 'Sistem' }} · {{ $h->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}
                </div>
              </div>
            @endforeach
          </div>
        </details>
      @endif
    </aside>
  </div>

  <!-- MODAL KONFIRMASI HAPUS PROYEK (Adaptasi PRISMA: tenang, terverifikasi judul persis) -->
  @if ($canDelete)
    <x-db.modal
      id="modalDeleteProject"
      title="Hapus Proyek"
      subtitle="Data proyek, lampiran, dan catatan diskusi di dalamnya akan dihapus permanen."
      size="sm"
      :dismissable="false"
      :form="true"
      form-id="deleteProjectForm"
      :form-action="route('dashboard.projects.destroy', $proj)"
      form-method="DELETE"
      form-onsubmit="return validateDeleteProjectSubmit()"
    >
      <div class="db-delete-confirm__meta">
        <span>{{ count($links) }} tautan</span>
        @if ($docPreviewUrl)
          <span aria-hidden="true">·</span>
          <span>1 berkas PDF</span>
        @endif
        <span aria-hidden="true">·</span>
        <span>{{ $notes->count() }} catatan diskusi</span>
      </div>

      <div class="db-field">
        <label class="db-label" for="deleteProjectConfirmInput">
          Ketik judul proyek di bawah ini untuk melanjutkan:
        </label>
        <div class="db-delete-confirm__target" id="deleteProjectExpectedTitle">{{ $proj->title }}</div>
        <input
          id="deleteProjectConfirmInput"
          type="text"
          name="confirm_title"
          required
          autocomplete="off"
          spellcheck="false"
          class="db-input"
          placeholder="Ketik judul proyek dengan persis..."
          oninput="syncDeleteProjectConfirm()"
        >
        <div id="deleteProjectConfirmHint" class="db-delete-confirm__hint">
          Tombol hapus aktif setelah judul cocok persis.
        </div>
      </div>

      <x-slot:footer>
        <div class="db-modal__foot-actions" style="width:100%;justify-content:flex-end;">
          <button type="button" class="db-btn" onclick="closeModal('modalDeleteProject')">Batal</button>
          <button type="submit" id="deleteProjectConfirmBtn" class="db-btn db-btn--danger" disabled>
            Hapus Permanen
          </button>
        </div>
      </x-slot:footer>
    </x-db.modal>
  @endif
</div>

<script>
  (function () {
    const EXPECTED_PROJECT_TITLE = @json(trim((string) $proj->title));

    window.toggleProjectNoteForm = function (force) {
      const form = document.getElementById('projectNoteAddForm');
      if (!form) return;
      const show = typeof force === 'boolean' ? force : form.style.display === 'none';
      form.style.display = show ? 'grid' : 'none';
      if (show) {
        const inp = document.getElementById('projNoteTitle');
        if (inp) inp.focus();
      }
    };

    window.toggleEditProjectNote = function (id, force) {
      const viewEl = document.getElementById('projectNoteView-' + id);
      const editEl = document.getElementById('projectNoteEdit-' + id);
      if (!viewEl || !editEl) return;
      const showEdit = typeof force === 'boolean' ? force : editEl.style.display === 'none';
      viewEl.style.display = showEdit ? 'none' : '';
      editEl.style.display = showEdit ? 'grid' : 'none';
      if (showEdit) {
        const inp = document.getElementById('editNoteTitle-' + id);
        if (inp) inp.focus();
      }
    };

    window.syncDeleteProjectConfirm = function () {
      const inp = document.getElementById('deleteProjectConfirmInput');
      const btn = document.getElementById('deleteProjectConfirmBtn');
      const hint = document.getElementById('deleteProjectConfirmHint');
      if (!inp || !btn) return false;

      const typed = inp.value.trim();
      const matched = typed !== '' && typed === EXPECTED_PROJECT_TITLE;
      btn.disabled = !matched;

      if (hint) {
        hint.classList.remove('is-match', 'is-mismatch');
        if (typed === '') {
          hint.textContent = 'Tombol hapus aktif setelah judul cocok persis.';
        } else if (matched) {
          hint.textContent = 'Judul cocok. Anda dapat melanjutkan penghapusan.';
          hint.classList.add('is-match');
        } else {
          hint.textContent = 'Judul belum cocok persis (perhatikan huruf besar/kecil dan spasi).';
          hint.classList.add('is-mismatch');
        }
      }

      return matched;
    };

    window.openDeleteProjectModal = function () {
      const inp = document.getElementById('deleteProjectConfirmInput');
      if (inp) inp.value = '';
      syncDeleteProjectConfirm();
      if (typeof openModal === 'function') {
        openModal('modalDeleteProject');
      }
      setTimeout(function () {
        if (inp) inp.focus();
      }, 40);
    };

    window.validateDeleteProjectSubmit = function () {
      const ok = syncDeleteProjectConfirm();
      if (!ok) {
        const inp = document.getElementById('deleteProjectConfirmInput');
        if (inp) inp.focus();
      }
      return ok;
    };
  })();
</script>
