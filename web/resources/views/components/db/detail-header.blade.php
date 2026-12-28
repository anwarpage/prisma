@props([
    'backUrl',
    'backLabel' => 'Kembali',
    'contactName' => '',
    'whatsappUrl' => null,
    'phone' => null,
    'email' => null,
])

<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
  <a href="{{ $backUrl }}" class="db-btn db-btn--sm">
    <x-ui.icon name="chevron-left" size="14" />
    <span>{{ $backLabel }}</span>
  </a>

  <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
    @if ($whatsappUrl || $email)
      <x-db.action-menu label="Hubungi" :aria-label="'Hubungi ' . $contactName" width="244px">
        @if ($whatsappUrl)
          <x-db.action-item
            :href="$whatsappUrl"
            :external="true"
            icon="message-circle"
            label="Chat WhatsApp"
            :description="$phone"
          />
        @endif
        @if ($email)
          <x-db.action-item
            :href="'mailto:' . $email"
            icon="mail"
            label="Kirim Email"
            :description="$email"
          />
        @endif
      </x-db.action-menu>
    @endif

    {{ $slot }}
  </div>
</div>
