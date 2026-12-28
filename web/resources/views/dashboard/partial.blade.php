@php
  $roleLabels = \App\Models\User::ROLE_LABELS;
  $roleLabel = $user->roleLabel();
  $me = ($user->isIntern() && $user->internProfile) ? $user->internProfile : $user;
  $initials = collect(explode(' ', $user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
  $myPhoto = $me->photo_url;
@endphp
<div
  data-prisma-partial="1"
  data-tab="{{ $activeTab }}"
  data-group="{{ $activeMeta['group'] }}"
  data-title="{{ $activeMeta['title'] }}"
  data-breadcrumbs='@json($activeMeta['breadcrumbs'] ?? [])'
  data-page-title="{{ $activeMeta['title'] }} — PRISMA BPS Kabupaten Banjar"
  @if ($unreadActivityCount !== null)
    data-unread-activities="{{ $unreadActivityCount }}"
    data-urgent-todos="{{ $urgentTodoCount ?? 0 }}"
  @endif
>
  <div data-prisma-slot="main">
    @include('dashboard.partials.active-content')
  </div>
  <div data-prisma-slot="modals">
    @include('dashboard.partials.modals')
  </div>
</div>
