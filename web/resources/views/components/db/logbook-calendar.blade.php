@props([
    'month',
    'monthLabel',
    'datesMap' => [],
    'intern' => null,
    'canWrite' => false,
    'prevUrl' => null,
    'todayUrl' => null,
    'nextUrl' => null,
    'window' => null,
    'title' => null,
])

@php
  [$cy, $cm] = array_map('intval', explode('-', $month));
  $firstDay = \Carbon\Carbon::create($cy, $cm, 1)->startOfDay();
  $daysInMonth = $firstDay->daysInMonth;
  $leadingBlanks = $firstDay->dayOfWeekIso - 1; // 0 = Senin
  $totalCells = (int) (ceil(($leadingBlanks + $daysInMonth) / 7) * 7);
  $trailingDays = $totalCells - ($leadingBlanks + $daysInMonth);
  $prevMonthEnd = $firstDay->copy()->subDay();

  $todayObj = today()->startOfDay();
  $todayStr = $todayObj->toDateString();
  $startStr = $intern?->start_date?->toDateString();
  $endStr = $intern?->end_date?->toDateString();

  // Hitung ringkasan kepatuhan bulan terpilih
  $workdaysElapsed = 0;
  $filledCount = 0;
  $missedCount = 0;
  $revisionCount = 0;
  $lateCount = 0;

  $cells = [];
  for ($i = $leadingBlanks; $i > 0; $i--) {
      $d = $firstDay->copy()->subDays($i);
      $cells[] = ['outside' => true, 'day' => $d->day, 'date' => $d->toDateString(), 'weekend' => $d->isWeekend()];
  }

  for ($day = 1; $day <= $daysInMonth; $day++) {
      $dObj = \Carbon\Carbon::create($cy, $cm, $day)->startOfDay();
      $dStr = $dObj->toDateString();
      $entryData = $datesMap[$dStr] ?? null;
      $isWeekend = $dObj->isWeekend();
      $isToday = $dStr === $todayStr;
      $isPast = $dStr < $todayStr;
      $isFuture = $dStr > $todayStr;
      $inPeriod = (! $startStr || $dStr >= $startStr) && (! $endStr || $dStr <= $endStr);
      $isMissedWorkday = ! $entryData && ! $isWeekend && $inPeriod && $isPast;
      $canCreateDate = $canWrite && ! $entryData && ! $isFuture && $inPeriod;

      if ($inPeriod && ! $isWeekend && ! $isFuture) {
          $workdaysElapsed++;
      }
      if ($entryData) {
          $filledCount++;
          if (($entryData['approval_status'] ?? '') === 'REVISION') {
              $revisionCount++;
          }
          if (! empty($entryData['is_late_submission'])) {
              $lateCount++;
          }
      } elseif ($isMissedWorkday) {
          $missedCount++;
      }

      $cells[] = [
          'outside' => false,
          'day' => $day,
          'date' => $dStr,
          'weekend' => $isWeekend,
          'today' => $isToday,
          'past' => $isPast,
          'future' => $isFuture,
          'in_period' => $inPeriod,
          'missed' => $isMissedWorkday,
          'can_create' => $canCreateDate,
          'entry' => $entryData,
      ];
  }

  for ($t = 1; $t <= $trailingDays; $t++) {
      $d = $firstDay->copy()->addMonth()->startOfMonth()->addDays($t - 1);
      $cells[] = ['outside' => true, 'day' => $d->day, 'date' => $d->toDateString(), 'weekend' => $d->isWeekend()];
  }

  $isCurrentMonth = $month === now()->format('Y-m');
  $compliancePct = $workdaysElapsed > 0 ? min(100, (int) round(($filledCount / $workdaysElapsed) * 100)) : ($filledCount > 0 ? 100 : 0);
  $graceDays = (int) ($window['grace_days'] ?? \App\Models\AppSetting::DEFAULT_LOGBOOK_GRACE_DAYS);
  $attShort = [
      'HADIR' => ['Hadir', 'hadir'],
      'DINAS_LUAR' => ['DL / WFH', 'dl'],
      'IZIN' => ['Izin', 'izin'],
      'SAKIT' => ['Sakit', 'sakit'],
  ];
@endphp

<div class="db-card db-lcal">
  <div class="db-lcal__head">
    <div class="db-lcal__head-left">
      <div style="display:flex;flex-wrap:wrap;align-items:baseline;gap:8px 12px;">
        <h2 class="db-lcal__title">{{ $title ?: ('Kalender Logbook · ' . $monthLabel) }}</h2>
        @if ($intern && ! $canWrite)
          <span class="db-lcal__who">{{ $intern->user?->name }}</span>
        @endif
      </div>
      <div class="db-lcal__summary">
        @if ($workdaysElapsed > 0)
          <span><strong>{{ $filledCount }}/{{ $workdaysElapsed }}</strong> hari kerja terisi ({{ $compliancePct }}%)</span>
        @else
          <span><strong>{{ $filledCount }}</strong> catatan tercatat</span>
        @endif
        @if ($missedCount > 0)
          <span class="db-lcal__sep">·</span>
          <span class="db-lcal__stat-warn">{{ $missedCount }} terlewat</span>
        @endif
        @if ($revisionCount > 0)
          <span class="db-lcal__sep">·</span>
          <span class="db-lcal__stat-danger">{{ $revisionCount }} revisi</span>
        @endif
        @if ($lateCount > 0)
          <span class="db-lcal__sep">·</span>
          <span>{{ $lateCount }} susulan</span>
        @endif
      </div>
    </div>

    @if ($prevUrl || $todayUrl || $nextUrl)
      <div class="db-lcal__controls">
        <div class="db-lcal__stepper" role="group" aria-label="Navigasi bulan kalender">
          @if ($prevUrl)
            <a href="{{ $prevUrl }}" class="db-lcal__nav-btn" aria-label="Bulan sebelumnya" title="Bulan sebelumnya">
              <x-ui.icon name="chevron-left" size="15" />
            </a>
          @endif
          @if ($todayUrl)
            <a href="{{ $todayUrl }}" class="db-lcal__today-btn {{ $isCurrentMonth ? 'is-current' : '' }}">Hari Ini</a>
          @endif
          @if ($nextUrl)
            <a href="{{ $nextUrl }}" class="db-lcal__nav-btn" aria-label="Bulan berikutnya" title="Bulan berikutnya">
              <x-ui.icon name="chevron-right" size="15" />
            </a>
          @endif
        </div>
      </div>
    @endif
  </div>

  <div class="db-lcal__matrix" role="grid" aria-label="Kalender logbook bulan {{ $monthLabel }}">
    <div class="db-lcal__dows" role="row">
      @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $idx => $dow)
        <div class="db-lcal__dow {{ $idx >= 5 ? 'is-weekend' : '' }}" role="columnheader">{{ $dow }}</div>
      @endforeach
    </div>

    <div class="db-lcal__days">
      @foreach ($cells as $cell)
        @if ($cell['outside'])
          <div class="db-lcal__cell is-outside {{ $cell['weekend'] ? 'is-weekend' : '' }}" aria-hidden="true">
            <div class="db-lcal__top">
              <span class="db-lcal__num">{{ $cell['day'] }}</span>
            </div>
          </div>
        @else
          @php
            $entry = $cell['entry'];
            $attKey = $entry['attendance_status'] ?? null;
            [$attText, $attSlug] = $attShort[$attKey] ?? ['', ''];
            $appStatus = $entry['approval_status'] ?? null;
            $isLate = ! empty($entry['is_late_submission']);
            $needsManual = ! empty($entry['requires_manual_review']);

            $cellClasses = ['db-lcal__cell'];
            if ($cell['weekend']) $cellClasses[] = 'is-weekend';
            if ($cell['today']) $cellClasses[] = 'is-today';
            if (! $cell['in_period']) $cellClasses[] = 'is-out-period';
            if ($cell['future'] && $cell['in_period']) $cellClasses[] = 'is-future';
            if ($cell['missed']) $cellClasses[] = 'is-missed';
            if ($entry) {
                $cellClasses[] = 'has-entry';
                $cellClasses[] = 'is-att-' . $attSlug;
                if ($appStatus === 'REVISION') $cellClasses[] = 'is-revision';
            }
            $isClickable = $entry !== null || $cell['can_create'];
            if ($isClickable) $cellClasses[] = 'is-clickable';
          @endphp
          <button
            type="button"
            class="{{ implode(' ', $cellClasses) }}"
            @if ($entry)
              onclick="openLogbookDetailModal({{ Js::from($entry) }})"
              aria-label="{{ $cell['date'] }}: {{ $attText }} — {{ $entry['activity_title'] }} ({{ $entry['approval_label'] }})"
            @elseif ($cell['can_create'])
              onclick="openLogbookFormModalForDate({{ Js::from($cell['date']) }})"
              aria-label="Isi logbook tanggal {{ $cell['date'] }}"
            @else
              disabled
              aria-label="{{ $cell['date'] }}"
            @endif
          >
            <div class="db-lcal__top">
              <span class="db-lcal__num">{{ $cell['day'] }}</span>

              @if ($entry)
                @if ($appStatus === 'APPROVED')
                  <span class="db-lcal__verify is-approved" title="Disetujui pembimbing">
                    <x-ui.icon name="check" size="11" />
                  </span>
                @elseif ($appStatus === 'REVISION')
                  <span class="db-lcal__verify is-revision" title="Perlu revisi">!</span>
                @elseif ($needsManual)
                  <span class="db-lcal__verify is-manual" title="Susulan lewat batas · wajib tinjau manual">
                    <x-ui.icon name="clock" size="11" />
                  </span>
                @else
                  <span class="db-lcal__verify is-pending" title="Menunggu verifikasi"></span>
                @endif
              @elseif ($cell['missed'])
                <span class="db-lcal__missed-dot" title="Hari kerja terlewat (belum diisi)"></span>
              @endif
            </div>

            @if ($entry)
              <div class="db-lcal__entry-title">{{ $entry['activity_title'] }}</div>
              <div class="db-lcal__foot">
                <span class="db-lcal__pill db-lcal__pill--{{ $attSlug }}">{{ $attText }}</span>
                @if ($isLate)
                  <span class="db-lcal__late-tag" title="{{ $entry['late_label'] }}">Susulan</span>
                @endif
              </div>
              <div class="db-lcal__mobile-dots" aria-hidden="true">
                <i class="db-lcal__mdot db-lcal__mdot--{{ $attSlug }}"></i>
                @if ($appStatus === 'REVISION')
                  <i class="db-lcal__mdot db-lcal__mdot--danger"></i>
                @endif
              </div>
            @elseif ($cell['missed'])
              <div class="db-lcal__state-label is-missed">
                {{ $cell['can_create'] ? '+ Susulan' : 'Terlewat' }}
              </div>
            @elseif ($cell['today'] && $cell['can_create'])
              <div class="db-lcal__state-label is-today">+ Isi Hari Ini</div>
            @elseif (! $cell['in_period'])
              <div class="db-lcal__state-label is-muted">Di luar periode</div>
            @endif
          </button>
        @endif
      @endforeach
    </div>
  </div>

  <div class="db-lcal__legend">
    <div class="db-lcal__legend-group">
      <span class="db-lcal__legend-item"><i class="db-lcal__swatch is-hadir"></i>Hadir</span>
      <span class="db-lcal__legend-item"><i class="db-lcal__swatch is-dl"></i>DL / WFH</span>
      <span class="db-lcal__legend-item"><i class="db-lcal__swatch is-izin"></i>Izin</span>
      <span class="db-lcal__legend-item"><i class="db-lcal__swatch is-sakit"></i>Sakit</span>
      <span class="db-lcal__legend-item"><i class="db-lcal__swatch is-missed"></i>Terlewat</span>
    </div>
    <div class="db-lcal__legend-group">
      <span class="db-lcal__legend-item"><span class="db-lcal__verify is-approved" style="width:14px;height:14px;"><x-ui.icon name="check" size="9" /></span>Disetujui</span>
      <span class="db-lcal__legend-item"><span class="db-lcal__verify is-pending"></span>Menunggu</span>
      <span class="db-lcal__legend-item"><span class="db-lcal__verify is-revision" style="width:14px;height:14px;">!</span>Revisi</span>
      @if ($canWrite)
        <span class="db-lcal__hint">Toleransi susulan H+{{ $graceDays }} hari</span>
      @endif
    </div>
  </div>
</div>
