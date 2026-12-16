@props([
    'name',
    'size' => 16,
])

<span class="db-nav-icon" aria-hidden="true">
  <x-ui.icon :name="$name" variant="outline" :size="$size" class="db-nav-icon__glyph db-nav-icon__outline" />
  <x-ui.icon :name="$name" variant="solid" :size="$size" class="db-nav-icon__glyph db-nav-icon__solid" />
</span>
