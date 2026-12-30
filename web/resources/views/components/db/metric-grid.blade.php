@props([
    'label' => 'Ringkasan angka utama',
])

<section {{ $attributes->merge(['class' => 'db-metrics', 'aria-label' => $label]) }}>
  {{ $slot }}
</section>
