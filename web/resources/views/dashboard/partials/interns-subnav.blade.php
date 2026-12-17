@php
  $internSubTabs = \App\Support\DashboardNavigation::internsSubTabsFor($user->role);
@endphp

@if (count($internSubTabs) > 1)
  <nav aria-label="Bagian Data Peserta" class="db-seg-nav db-interns-subnav">
    @foreach ($internSubTabs as $subTab)
      <a
        href="{{ route('dashboard', ['tab' => $subTab['id']]) }}"
        class="{{ $activeTab === $subTab['id'] ? 'is-active' : '' }}"
        @if ($activeTab === $subTab['id']) aria-current="page" @endif
      >
        <x-ui.icon :name="$subTab['icon']" size="15" />
        <span>{{ $subTab['label'] }}</span>
      </a>
    @endforeach
  </nav>
@endif
