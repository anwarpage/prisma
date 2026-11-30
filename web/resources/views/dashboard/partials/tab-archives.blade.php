<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Arsip Surat</h1>
      <p>{{ $user->isIntern() ? 'Surat pengajuan dari kampus/sekolah dan surat penerimaan dari BPS. Anda bisa mengunggah surat Anda sendiri; CV dikelola di Detail & Biodata.' : 'Surat pengajuan dan surat penerimaan magang. Peserta juga dapat mengunggah suratnya sendiri. Satu surat dapat mencakup beberapa peserta sekaligus.' }}</p>
    </div>
    @if ($user->isSuperAdmin() || (! $isLockedIntern && $user->internProfile?->institution_id))
      <button type="button" onclick="openModal('modalAddLetter')" class="db-btn db-btn--primary">
        <span>+ {{ $user->isIntern() ? 'Unggah Surat Saya' : 'Unggah Surat PDF' }}</span>
      </button>
    @endif
  </div>

  <div class="db-card">
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Dokumen Surat</th>
            <th>Jenis</th>
            <th>Institusi</th>
            <th>Tanggal Surat</th>
            <th>Peserta Terkait</th>
            <th style="text-align:right;">Berkas PDF</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($letters as $letter)
            @php
              $previewUrl = route('dashboard.archives.preview', ['type' => 'letter', 'id' => $letter->id]);
              $downloadUrl = route('dashboard.archives.download', ['type' => 'letter', 'id' => $letter->id]);
            @endphp
            <tr data-searchable-row="{{ $letter->letter_number }} {{ \App\Models\InternshipLetter::TYPES[$letter->type] ?? '' }} {{ $letter->interns->pluck('user.name')->implode(' ') }} {{ $letter->institution?->canonical_name }} {{ $letter->notes }}">
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <img class="ic ic-24" src="{{ asset('assets/icons/pdf.svg') }}" alt="PDF">
                  <div>
                    <div style="font-weight:500;font-family:var(--font-mono);font-size:12px;">{{ $letter->letter_number }}</div>
                    @if ($letter->notes)
                      <div style="font-size:12px;color:var(--u-muted);margin-top:2px;">{{ $letter->notes }}</div>
                    @endif
                  </div>
                </div>
              </td>
              <td><span class="ui-chip {{ $letter->type === 'PENERIMAAN' ? 'ui-chip--ok' : '' }}">{{ \App\Models\InternshipLetter::TYPES[$letter->type] ?? $letter->type }}</span></td>
              <td style="font-weight:500;">{{ $letter->institution?->canonical_name }}</td>
              <td style="font-variant-numeric:tabular-nums;color:var(--u-muted);">{{ $letter->letter_date?->format('d M Y') }}</td>
              <td>
                <div style="display:flex;flex-wrap:wrap;gap:4px;">
                  @forelse ($letter->interns as $int)
                    <span class="ui-chip">{{ $int->user->name }}</span>
                  @empty
                    <span style="font-size:12px;color:var(--u-muted);">-</span>
                  @endforelse
                </div>
              </td>
              <td style="text-align:right;white-space:nowrap;">
                <div style="display:inline-flex;gap:6px;">
                  <button
                    type="button"
                    onclick="openPdfPreview('{{ $previewUrl }}', 'Surat {{ addslashes($letter->letter_number) }}', '{{ $downloadUrl }}')"
                    class="db-btn db-btn--sm"
                  >
                    <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>Preview</span>
                  </button>
                  <a href="{{ $downloadUrl }}" class="db-btn db-btn--primary db-btn--sm">
                    <span>Unduh</span>
                  </a>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" style="text-align:center;padding:32px;color:var(--u-muted);">Belum ada berkas surat yang dapat diakses.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
