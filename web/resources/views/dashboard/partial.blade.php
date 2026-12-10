@php
  $activeMeta = $tabMeta[$activeTab] ?? ['group' => 'PRISMA', 'title' => 'Ringkasan'];
@endphp
<div
  data-prisma-partial="1"
  data-tab="{{ $activeTab }}"
  data-group="{{ $activeMeta['group'] }}"
  data-title="{{ $activeMeta['title'] }}"
  data-page-title="{{ $activeMeta['title'] }} — PRISMA BPS Kabupaten Banjar"
>
  <div data-prisma-slot="main">
    @include('dashboard.partials.active-content')
  </div>
  <div data-prisma-slot="modals">
    @unless ($isLockedIntern)
      @include('dashboard.partials.modals')
    @endunless
  </div>
</div>
