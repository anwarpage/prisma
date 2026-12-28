@props([
    'id',
    'title',
    'subtitle' => null,
    'titleId' => null,
    'subtitleId' => null,
    'size' => 'md',
    'dismissable' => false,
    'form' => false,
    'formId' => null,
    'formAction' => null,
    'formMethod' => 'POST',
    'formEnctype' => null,
    'formOnsubmit' => null,
])

@php
  $resolvedTitleId = $titleId ?: ($id . 'Title');
  $panelSizeClass = match ($size) {
      'sm' => 'db-modal__panel--sm',
      'lg' => 'db-modal__panel--lg',
      'xl' => 'db-modal__panel--xl',
      default => 'db-modal__panel--md',
  };
  $isStatic = ! $dismissable;
  $httpMethod = strtoupper((string) $formMethod);
  $htmlFormMethod = in_array($httpMethod, ['GET', 'POST'], true) ? $httpMethod : 'POST';
@endphp

<div
  id="{{ $id }}"
  {{ $attributes->merge(['class' => 'db-modal']) }}
  role="dialog"
  aria-modal="true"
  aria-labelledby="{{ $resolvedTitleId }}"
  data-static-modal="{{ $isStatic ? 'true' : 'false' }}"
  onclick="handleModalBackdropClick(event, {{ Js::from($id) }})"
>
  <div class="db-modal__panel db-modal__panel--structured {{ $panelSizeClass }}">
    <div class="db-modal__head">
      <div class="db-modal__head-text">
        <h3 class="db-modal__title" id="{{ $resolvedTitleId }}">{{ $title }}</h3>
        @if ($subtitle !== null || $subtitleId !== null)
          <p class="db-modal__sub" @if ($subtitleId) id="{{ $subtitleId }}" @endif>{{ $subtitle }}</p>
        @endif
      </div>
      <button
        type="button"
        class="db-modal__close"
        onclick="closeModal({{ Js::from($id) }})"
        aria-label="Tutup"
        title="Tutup"
      >
        <x-ui.icon name="x" size="18" />
      </button>
    </div>

    @if ($form)
      <form
        @if ($formId) id="{{ $formId }}" @endif
        @if ($formAction) action="{{ $formAction }}" @endif
        method="{{ $htmlFormMethod }}"
        @if ($formEnctype) enctype="{{ $formEnctype }}" @endif
        @if ($formOnsubmit) onsubmit="{{ $formOnsubmit }}" @endif
        class="db-modal__form"
      >
        @if ($htmlFormMethod === 'POST')
          @csrf
        @endif
        @if (! in_array($httpMethod, ['GET', 'POST'], true))
          @method($httpMethod)
        @endif

        <div class="db-modal__body">
          {{ $slot }}
        </div>

        @isset($footer)
          <div class="db-modal__foot">
            {{ $footer }}
          </div>
        @endisset
      </form>
    @else
      <div class="db-modal__body">
        {{ $slot }}
      </div>

      @isset($footer)
        <div class="db-modal__foot">
          {{ $footer }}
        </div>
      @endisset
    @endif
  </div>
</div>
