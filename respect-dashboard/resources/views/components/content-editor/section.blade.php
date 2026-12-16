{{-- One titled group of fields in the content editor. --}}
@props(['title', 'icon' => null, 'hint' => null])

<section {{ $attributes->merge(['class' => 'ce-section']) }}>
  <header class="ce-section-head">
    @if ($icon)
      <span class="ce-section-icon"><i class="{{ $icon }}"></i></span>
    @endif
    <div>
      <h6 class="mb-0">{{ $title }}</h6>
      @if ($hint)
        <small class="text-body-secondary">{{ $hint }}</small>
      @endif
    </div>
  </header>
  <div class="ce-section-body">
    {{ $slot }}
  </div>
</section>
