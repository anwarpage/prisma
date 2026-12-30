{{-- Kuesioner Evaluasi Bulanan (Skala 5 Tingkat Verbal-Only: Aspek Standar + Capaian Kurikulum + Komentar Mentor) --}}
@php
  use App\Support\EvaluationScale;

  $eval = $slot['evaluation'];
  $isAlumniLocked = $intern->is_locked && $eval !== null;
  $isEditable = $canSubmit && $slot['can_submit'] && ! $isAlumniLocked;
  $forceEdit = $forceEdit ?? false;
  $showForm = $isEditable && ($eval === null || $forceEdit || $errors->any());
  $inputOrder = EvaluationScale::INPUT_ORDER;
  $fromQueue = request()->query('from') === 'queue';

  $statusBadge = match ($slot['status']) {
      'COMPLETED' => ['Sudah Dinilai', 'ui-chip--ok'],
      'OVERDUE' => ['Terlambat Diisi', 'ui-chip--danger'],
      'OPEN' => ['Belum Diisi', 'ui-chip--warn'],
      default => ['Mendatang', ''],
  };

  $existingGrades = $eval
      ? $eval->scores->filter(fn ($s) => $s->aspect_id !== null)->pluck('grade', 'aspect_id')->all()
      : [];
  $totalFormAspects = $globalAspects->count() + $curriculumAspects->count();
@endphp

<div class="db-card">
  <div class="db-card__head">
    <div style="display:flex;align-items:center;gap:10px;min-width:0;">
      <span style="width:36px;height:36px;border-radius:9px;display:inline-flex;align-items:center;justify-content:center;background:color-mix(in oklab, var(--bps-blue) 12%, var(--p-surface));color:var(--p-accent);flex-shrink:0;">
        <x-ui.icon name="clipboard-check" size="16" />
      </span>
      <div style="min-width:0;">
        <h2 class="db-card__title">Evaluasi Bulanan — {{ $slot['label'] }}</h2>
        <div class="db-card__sub" style="font-variant-numeric:tabular-nums;">
          Periode {{ $slot['period_start']->locale('id')->translatedFormat('d M Y') }} – {{ $slot['period_end']->locale('id')->translatedFormat('d M Y') }}
        </div>
      </div>
    </div>

    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
      @if ($eval)
        @php
          $evalLowCount = EvaluationScale::attentionCount($eval->scores->pluck('grade'), $eval->grade_summary);
        @endphp
        <span class="ui-chip {{ EvaluationScale::toneOf($eval->grade_summary) }}">
          {{ EvaluationScale::labelOf($eval->grade_summary) }}
        </span>
        @if ($evalLowCount > 0)
          <span class="ui-chip ui-chip--orange" style="font-size:11px;" title="Terdapat aspek dengan predikat Kurang atau Sangat Kurang">
            {{ $evalLowCount }} aspek perlu perhatian
          </span>
        @endif
      @endif
      <span class="ui-chip {{ $statusBadge[1] }}"><span class="ui-dot"></span>{{ $statusBadge[0] }}</span>
    </div>
  </div>

  <div class="db-card__body" style="display:grid;gap:16px;">
    @if ($slot['status'] === 'UPCOMING')
      <div style="padding:20px;border-radius:10px;background:var(--u-fill);border:1px dashed var(--u-line-2);text-align:center;color:var(--u-muted);font-size:13px;line-height:1.6;">
        Penilaian untuk <strong>{{ $slot['label'] }}</strong> belum dibuka.<br>
        Form kuesioner otomatis terbuka mulai <strong>{{ $slot['opens_at']->locale('id')->translatedFormat('d F Y') }}</strong>.
      </div>
    @elseif ($showForm)
      @php
        $formId = 'evalForm_' . $intern->id . '_' . $slot['period_number'];
      @endphp
      <form
        id="{{ $formId }}"
        action="{{ route('dashboard.evaluations.monthly.store', ['intern' => $intern, 'period' => $slot['period_number']]) }}"
        method="POST"
        style="display:grid;gap:16px;"
        data-eval-form
      >
        @csrf
        @if ($fromQueue)
          <input type="hidden" name="redirect_to" value="queue">
        @endif

        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;font-size:12.5px;color:var(--u-muted);">
          <span>
            <strong style="color:var(--p-heading);font-variant-numeric:tabular-nums;" data-eval-filled>0</strong>
            dari <strong style="color:var(--p-heading);font-variant-numeric:tabular-nums;">{{ $totalFormAspects }}</strong> aspek telah dipilih.
          </span>
          @if ($eval)
            <span style="font-size:12px;">Mode pembaruan penilaian tersimpan</span>
          @endif
        </div>

        @include('dashboard.partials.scale-calibration-guide')

        <!-- 1. Aspek Penilaian Standar (diatur Super Admin / Admin) -->
        <div class="db-rating-section">
          <div class="db-rating-section__head">
            <span>Aspek Penilaian Standar</span>
            <span style="font-weight:400;color:var(--u-muted);">Pilih predikat per aspek</span>
          </div>
          @foreach ($globalAspects as $idx => $aspect)
            @php
              $picked = old('grades.' . $aspect->id, $existingGrades[$aspect->id] ?? null);
            @endphp
            <div class="db-rating-row">
              <div class="db-rating-row__label">{{ $idx + 1 }}. {{ $aspect->name }}</div>
              <div class="db-rating-pills" role="radiogroup" aria-label="{{ $aspect->name }}">
                @foreach ($inputOrder as $g)
                  <label class="db-rating-pill" data-grade="{{ $g }}">
                    <input
                      type="radio"
                      name="grades[{{ $aspect->id }}]"
                      value="{{ $g }}"
                      @checked($picked === $g)
                      required
                      data-eval-input
                    >
                    <span>{{ EvaluationScale::labelOf($g) }}</span>
                  </label>
                @endforeach
              </div>
            </div>
          @endforeach
        </div>

        <!-- 2. Capaian Kurikulum (diatur masing-masing Pembimbing, maks 5 aktif) -->
        <div class="db-rating-section db-rating-section--curriculum">
          <div class="db-rating-section__head">
            <span>Capaian Kurikulum</span>
            <span style="font-weight:400;color:var(--u-muted);">Kompetensi khusus pembimbing</span>
          </div>
          @forelse ($curriculumAspects as $aspect)
            @php
              $picked = old('grades.' . $aspect->id, $existingGrades[$aspect->id] ?? null);
            @endphp
            <div class="db-rating-row">
              <div class="db-rating-row__label">{{ $aspect->name }}</div>
              <div class="db-rating-pills" role="radiogroup" aria-label="{{ $aspect->name }}">
                @foreach ($inputOrder as $g)
                  <label class="db-rating-pill" data-grade="{{ $g }}">
                    <input
                      type="radio"
                      name="grades[{{ $aspect->id }}]"
                      value="{{ $g }}"
                      @checked($picked === $g)
                      required
                      data-eval-input
                    >
                    <span>{{ EvaluationScale::labelOf($g) }}</span>
                  </label>
                @endforeach
              </div>
            </div>
          @empty
            <div style="padding:14px;color:var(--u-muted);font-size:12.5px;">
              Anda belum menambahkan aspek Capaian Kurikulum.
              <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'curriculum']) }}" style="color:var(--p-accent);font-weight:500;display:inline-flex;align-items:center;gap:3px;"><span>Atur Kurikulum</span><x-ui.icon name="chevron-right" size="14" class="db-link-chev" /></a>
            </div>
          @endforelse
        </div>

        <!-- 3. Komentar Mentor -->
        <div class="db-eval-comment-box">
          <label class="db-label" for="{{ $formId }}_comment" style="color:var(--p-heading);">Komentar Pembimbing</label>
          <textarea
            id="{{ $formId }}_comment"
            name="comment_text"
            rows="4"
            required
            minlength="10"
            maxlength="2000"
            placeholder="Tuliskan catatan perkembangan, pencapaian, serta saran perbaikan untuk peserta pada periode ini (minimal 10 karakter)..."
            class="db-textarea"
            style="background:var(--p-surface);"
          >{{ old('comment_text', $eval?->comment_text ?? '') }}</textarea>
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
          <div style="font-size:12px;color:var(--u-muted);">
            Waktu Server · {{ now()->locale('id')->translatedFormat('d M Y, H:i') }} WITA
          </div>
          <div style="display:flex;gap:8px;">
            @if ($eval)
              <a href="{{ route('dashboard.interns.show', ['intern' => $intern, 'section' => 'evaluations', 'period' => $slot['period_number']]) }}" class="db-btn">Batal</a>
            @elseif ($fromQueue)
              <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'queue']) }}" class="db-btn">Kembali ke Antrean</a>
            @endif
            <button type="submit" class="db-btn db-btn--primary">
              {{ $eval ? 'Perbarui Penilaian' : ($fromQueue ? 'Simpan & Kembali ke Antrean' : 'Simpan Penilaian') }}
            </button>
          </div>
        </div>
      </form>
    @elseif ($eval)
      <!-- Mode Baca (Snapshot Historis Immutable) -->
      @php
        $globalScores = $eval->scores->where('aspect_scope_snapshot', \App\Models\EvaluationAspect::SCOPE_GLOBAL)->values();
        $curriculumScores = $eval->scores->where('aspect_scope_snapshot', \App\Models\EvaluationAspect::SCOPE_CURRICULUM)->values();
      @endphp

      <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;font-size:12.5px;color:var(--u-muted);">
        <span>
          Dinilai oleh <strong style="color:var(--p-heading);">{{ $eval->mentor?->user?->name ?? 'Pembimbing BPS' }}</strong>
          · {{ $eval->submitted_at->locale('id')->translatedFormat('d M Y, H:i') }} WITA
        </span>
        @if ($isEditable)
          <a href="{{ route('dashboard.interns.show', ['intern' => $intern, 'section' => 'evaluations', 'period' => $slot['period_number'], 'edit' => 1]) }}" class="db-btn db-btn--sm">
            Ubah Penilaian
          </a>
        @elseif ($isAlumniLocked && $canSubmit)
          <span class="ui-chip" style="font-size:11px;">Terkunci (Alumni)</span>
        @endif
      </div>

      <div class="db-eval-table-wrap">
        <table class="db-eval-table">
          <thead>
            <tr>
              <th>Aspek Penilaian</th>
              <th style="width:160px;text-align:right;">Predikat</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($globalScores as $idx => $sc)
              <tr>
                <td>{{ $idx + 1 }}. {{ $sc->aspect_name_snapshot }}</td>
                <td style="text-align:right;">
                  <span class="ui-chip {{ EvaluationScale::toneOf($sc->grade) }}">
                    {{ EvaluationScale::labelOf($sc->grade) }}
                  </span>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      @if ($curriculumScores->isNotEmpty())
        <div class="db-eval-table-wrap db-eval-table-wrap--curriculum">
          <table class="db-eval-table db-eval-table--curriculum">
            <thead>
              <tr>
                <th>Capaian Kurikulum</th>
                <th style="width:160px;text-align:right;">Predikat</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($curriculumScores as $sc)
                <tr>
                  <td>{{ $sc->aspect_name_snapshot }}</td>
                  <td style="text-align:right;">
                    <span class="ui-chip {{ EvaluationScale::toneOf($sc->grade) }}">
                      {{ EvaluationScale::labelOf($sc->grade) }}
                    </span>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif

      <div class="db-eval-comment-box">
        <div style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--u-muted);">Komentar Pembimbing</div>
        <p style="margin:0;font-size:13.5px;line-height:1.6;color:var(--u-ink);white-space:pre-line;">{{ $eval->comment_text }}</p>
      </div>
    @else
      <div style="padding:20px;border-radius:10px;background:var(--u-fill);border:1px dashed var(--u-line-2);text-align:center;color:var(--u-muted);font-size:13px;">
        Pembimbing belum mengisi penilaian untuk <strong>{{ $slot['label'] }}</strong>.
      </div>
    @endif
  </div>
</div>

@if ($showForm)
<script>
  (function () {
    const form = document.getElementById(@json($formId));
    if (!form) return;
    const counter = form.querySelector('[data-eval-filled]');
    const updateCount = () => {
      const checkedNames = new Set();
      form.querySelectorAll('input[data-eval-input]:checked').forEach((el) => checkedNames.add(el.name));
      if (counter) counter.textContent = String(checkedNames.size);
    };
    form.addEventListener('change', updateCount);
    updateCount();
  })();
</script>
@endif
