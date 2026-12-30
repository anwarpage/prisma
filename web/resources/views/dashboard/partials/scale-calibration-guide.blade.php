{{-- Panduan Kalibrasi Skala 5 Tingkat (BARS Micro-Guide) --}}
@php
  use App\Support\EvaluationScale;
@endphp

<details class="db-scale-guide">
  <summary class="db-scale-guide__summary">
    <x-ui.icon name="info" size="14" />
    <span>Panduan kalibrasi predikat</span>
    <x-ui.icon name="chevron-down" size="14" class="db-scale-guide__chev" />
  </summary>
  <div class="db-scale-guide__body">
    @foreach (EvaluationScale::INPUT_ORDER as $gradeCode)
      <div class="db-scale-guide__item">
        <span class="ui-chip {{ EvaluationScale::toneOf($gradeCode) }}" style="font-size:11px;justify-self:start;">
          {{ EvaluationScale::labelOf($gradeCode) }}
        </span>
        <span>{{ EvaluationScale::guideOf($gradeCode) }}</span>
      </div>
    @endforeach
  </div>
</details>
