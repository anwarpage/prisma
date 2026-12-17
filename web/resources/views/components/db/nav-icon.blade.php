@props([
    'name',
    'size' => 18,
])

<span class="db-nav-icon" aria-hidden="true">
  <x-ui.icon :name="$name" :size="$size" class="db-nav-icon__glyph" />
</span>
